<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\CurrentFund;
use App\Models\backend\Expense;
use App\Models\backend\ExpenseCategory;
use App\Models\backend\FundDistribution;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExpenseReportController extends Controller
{
    /**
     * Display the Expense & Fund Report index page.
     */
    public function index()
    {
        $mrs = DB::table('marketing_representatives as mr')
            ->join('users as u', 'u.id', '=', 'mr.user_id')
            ->whereNull('mr.deleted_at')
            ->select('u.id', 'u.name', 'mr.employee_id')
            ->orderBy('u.name')
            ->get();

        $categories = Schema::hasTable('expense_categories')
            ? ExpenseCategory::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('backend.modules.reports.expenses.index', compact('mrs', 'categories'));
    }

    /**
     * AJAX DataTable/summary data provider for Expense & Fund Report.
     */
    public function listAjax(Request $request)
    {
        $filters = $this->resolveReportFilters($request);

        // 1. Expense aggregation per MR user_id
        $expQuery = DB::table('expenses as e')
            ->whereNotNull('e.user_id');

        if (!empty($filters['user_id'])) {
            $expQuery->where('e.user_id', $filters['user_id']);
        }

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $expQuery->whereBetween(
                DB::raw('COALESCE(e.expense_date, DATE(e.created_at))'),
                [$filters['start_date'], $filters['end_date']]
            );
        }

        if ($filters['status'] !== 'all') {
            $expQuery->where('e.status', $filters['status']);
        }

        if (!empty($filters['category_id'])) {
            $expRows = (clone $expQuery)
                ->join('expense_items as ei', 'ei.expense_id', '=', 'e.id')
                ->where('ei.expense_category_id', $filters['category_id'])
                ->selectRaw("
                    e.user_id,
                    COUNT(DISTINCT e.id) as total_entries,
                    COUNT(DISTINCT CASE WHEN e.status = 'posted' THEN e.id END) as posted_count,
                    COUNT(DISTINCT CASE WHEN e.status = 'draft' THEN e.id END) as draft_count,
                    COUNT(DISTINCT CASE WHEN e.status = 'cancelled' THEN e.id END) as cancelled_count,
                    COALESCE(SUM(CASE WHEN e.status = 'posted' THEN ei.amount ELSE 0 END), 0) as posted_amount,
                    COALESCE(SUM(CASE WHEN e.status = 'draft' THEN ei.amount ELSE 0 END), 0) as draft_amount,
                    COALESCE(SUM(CASE WHEN e.status = 'cancelled' THEN ei.amount ELSE 0 END), 0) as cancelled_amount
                ")
                ->groupBy('e.user_id')
                ->get()
                ->keyBy('user_id');
        } else {
            $expRows = (clone $expQuery)
                ->selectRaw("
                    e.user_id,
                    COUNT(*) as total_entries,
                    SUM(CASE WHEN e.status = 'posted' THEN 1 ELSE 0 END) as posted_count,
                    SUM(CASE WHEN e.status = 'draft' THEN 1 ELSE 0 END) as draft_count,
                    SUM(CASE WHEN e.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                    COALESCE(SUM(CASE WHEN e.status = 'posted' THEN e.total_amount ELSE 0 END), 0) as posted_amount,
                    COALESCE(SUM(CASE WHEN e.status = 'draft' THEN e.total_amount ELSE 0 END), 0) as draft_amount,
                    COALESCE(SUM(CASE WHEN e.status = 'cancelled' THEN e.total_amount ELSE 0 END), 0) as cancelled_amount
                ")
                ->groupBy('e.user_id')
                ->get()
                ->keyBy('user_id');
        }

        // 2. Fund Received aggregation (delivered fund distributions within date range)
        $fundDistQuery = DB::table('fund_distributions as fd')
            ->where('fd.status', 'delivered')
            ->whereNotNull('fd.user_id');

        if (!empty($filters['user_id'])) {
            $fundDistQuery->where('fd.user_id', $filters['user_id']);
        }

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $fundDistQuery->whereBetween(
                DB::raw('COALESCE(DATE(fd.received_at), DATE(fd.created_at))'),
                [$filters['start_date'], $filters['end_date']]
            );
        }

        $fundDistRows = $fundDistQuery->selectRaw("
            fd.user_id,
            COUNT(*) as fund_count,
            COALESCE(SUM(COALESCE(fd.received_amount, fd.amount)), 0) as fund_received
        ")->groupBy('fd.user_id')->get()->keyBy('user_id');

        // 3. Live Current Fund Balances
        $currentFundRows = DB::table('current_funds')
            ->when(!empty($filters['user_id']), fn($q) => $q->where('user_id', $filters['user_id']))
            ->select('user_id', 'balance')
            ->get()
            ->keyBy('user_id');

        // 4. Determine relevant MR user IDs
        // When filtering strictly by category or specific status, list only MRs with matching expenses.
        if (!empty($filters['category_id']) || $filters['status'] !== 'all') {
            $userIds = $expRows->keys()->map(fn($id) => (int) $id)->unique()->values();
        } else {
            $userIds = $expRows->keys()
                ->merge($fundDistRows->keys())
                ->merge($currentFundRows->filter(fn($cf) => (float) $cf->balance != 0.0)->keys())
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values();
        }

        if ($userIds->isEmpty()) {
            return response()->json([
                'ok'      => true,
                'filters' => $filters,
                'summary' => [
                    'total_mrs'            => 0,
                    'total_entries'        => 0,
                    'posted_count'         => 0,
                    'draft_count'          => 0,
                    'total_posted_amount'  => 0.0,
                    'total_draft_amount'   => 0.0,
                    'total_fund_received'  => 0.0,
                    'total_fund_balance'   => 0.0,
                ],
                'rows' => [],
            ]);
        }

        $users = DB::table('users')
            ->whereIn('id', $userIds->all())
            ->select('id', 'name', 'phone')
            ->get()
            ->keyBy('id');

        $mrSub = DB::table('marketing_representatives as mr1')
            ->join(
                DB::raw('(SELECT user_id, MAX(id) AS latest_id FROM marketing_representatives WHERE deleted_at IS NULL GROUP BY user_id) as mr2'),
                'mr1.id',
                '=',
                'mr2.latest_id'
            )
            ->whereIn('mr1.user_id', $userIds->all())
            ->select('mr1.user_id', 'mr1.employee_id')
            ->get()
            ->keyBy('user_id');

        $filterQuery = [
            'from_date'   => $filters['from_date'],
            'to_date'     => $filters['to_date'],
            'status'      => $filters['status'],
            'category_id' => $filters['category_id'],
        ];

        $rows    = [];
        $summary = [
            'total_mrs'            => 0,
            'total_entries'        => 0,
            'posted_count'         => 0,
            'draft_count'          => 0,
            'total_posted_amount'  => 0.0,
            'total_draft_amount'   => 0.0,
            'total_fund_received'  => 0.0,
            'total_fund_balance'   => 0.0,
        ];

        foreach ($userIds as $uid) {
            $u   = $users->get($uid);
            $mr  = $mrSub->get($uid);
            $exp = $expRows->get($uid);
            $fd  = $fundDistRows->get($uid);
            $cf  = $currentFundRows->get($uid);

            $totalEntries  = (int) ($exp->total_entries ?? 0);
            $postedCount   = (int) ($exp->posted_count ?? 0);
            $draftCount    = (int) ($exp->draft_count ?? 0);
            $cancelledCnt  = (int) ($exp->cancelled_count ?? 0);
            $postedAmt     = round((float) ($exp->posted_amount ?? 0), 2);
            $draftAmt      = round((float) ($exp->draft_amount ?? 0), 2);
            $cancelledAmt  = round((float) ($exp->cancelled_amount ?? 0), 2);
            $fundReceived  = round((float) ($fd->fund_received ?? 0), 2);
            $fundCount     = (int) ($fd->fund_count ?? 0);
            $fundBalance   = round((float) ($cf->balance ?? 0), 2);

            $summary['total_mrs']++;
            $summary['total_entries']       += $totalEntries;
            $summary['posted_count']        += $postedCount;
            $summary['draft_count']         += $draftCount;
            $summary['total_posted_amount'] += $postedAmt;
            $summary['total_draft_amount']  += $draftAmt;
            $summary['total_fund_received'] += $fundReceived;
            $summary['total_fund_balance']  += $fundBalance;

            $rows[] = [
                'user_id'              => $uid,
                'mr_name'              => $u?->name ?? ('User #' . $uid),
                'mr_phone'             => $u?->phone ?? '—',
                'employee_id'          => $mr?->employee_id ?? '—',
                'total_entries'        => $totalEntries,
                'posted_count'         => $postedCount,
                'draft_count'          => $draftCount,
                'cancelled_count'      => $cancelledCnt,
                'posted_amount'        => $postedAmt,
                'draft_amount'         => $draftAmt,
                'cancelled_amount'     => $cancelledAmt,
                'fund_received'        => $fundReceived,
                'fund_count'           => $fundCount,
                'current_fund_balance' => $fundBalance,
                'details_url'          => route('report.expenses.details', ['user' => $uid]) . '?' . http_build_query($filterQuery),
            ];
        }

        usort($rows, function ($a, $b) {
            $cmp = ($b['posted_amount'] <=> $a['posted_amount']);
            if ($cmp !== 0) return $cmp;
            $cmp = ($b['draft_amount'] <=> $a['draft_amount']);
            if ($cmp !== 0) return $cmp;
            return strcmp((string) $a['mr_name'], (string) $b['mr_name']);
        });

        return response()->json([
            'ok'      => true,
            'filters' => $filters,
            'summary' => $summary,
            'rows'    => $rows,
        ]);
    }

    /**
     * Show drill-down expense & fund breakdown modal for a single representative.
     */
    public function detailsModal(Request $request, int $user)
    {
        $filters = $this->resolveReportFilters($request);
        $userId  = $user;

        $userRecord = DB::table('users')
            ->select('id', 'name', 'phone')
            ->where('id', $userId)
            ->first() ?? (object) [
                'id'    => $userId,
                'name'  => 'User #' . $userId,
                'phone' => null,
            ];

        $mr = DB::table('marketing_representatives')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first();

        // 1. Expenses List
        $expensesQuery = Expense::with(['items.category:id,name,requires_location'])
            ->where('user_id', $userId);

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $expensesQuery->whereBetween(
                DB::raw('COALESCE(expense_date, DATE(created_at))'),
                [$filters['start_date'], $filters['end_date']]
            );
        }

        if ($filters['status'] !== 'all') {
            $expensesQuery->where('status', $filters['status']);
        }

        if (!empty($filters['category_id'])) {
            $expensesQuery->whereHas('items', fn($q) => $q->where('expense_category_id', $filters['category_id']));
        }

        $expenses = $expensesQuery
            ->orderByDesc(DB::raw('COALESCE(expense_date, DATE(created_at))'))
            ->orderByDesc('id')
            ->get();

        // 2. Category Breakdown
        $catQuery = DB::table('expense_items as ei')
            ->join('expenses as e', 'e.id', '=', 'ei.expense_id')
            ->leftJoin('expense_categories as ec', 'ec.id', '=', 'ei.expense_category_id')
            ->where('e.user_id', $userId);

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $catQuery->whereBetween(
                DB::raw('COALESCE(e.expense_date, DATE(e.created_at))'),
                [$filters['start_date'], $filters['end_date']]
            );
        }

        if ($filters['status'] !== 'all') {
            $catQuery->where('e.status', $filters['status']);
        } else {
            $catQuery->where('e.status', '!=', 'cancelled');
        }

        if (!empty($filters['category_id'])) {
            $catQuery->where('ei.expense_category_id', $filters['category_id']);
        }

        $categoryBreakdown = $catQuery->selectRaw("
            ei.expense_category_id as category_id,
            COALESCE(ec.name, 'Uncategorized') as category_name,
            COUNT(ei.id) as item_count,
            COALESCE(SUM(CASE WHEN e.status = 'posted' THEN ei.amount ELSE 0 END), 0) as posted_amount,
            COALESCE(SUM(CASE WHEN e.status = 'draft' THEN ei.amount ELSE 0 END), 0) as draft_amount,
            COALESCE(SUM(ei.amount), 0) as total_amount
        ")
            ->groupBy('ei.expense_category_id', 'ec.name')
            ->orderByDesc('total_amount')
            ->get();

        // 3. Delivered Fund Distributions
        $fundDistQuery = FundDistribution::with([
            'library:id,library_name',
            'fundRequest:id,amount,received_amount,collection_type,library_id,collection_source',
        ])
            ->where('user_id', $userId)
            ->where('status', 'delivered');

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $fundDistQuery->whereBetween(
                DB::raw('COALESCE(DATE(received_at), DATE(created_at))'),
                [$filters['start_date'], $filters['end_date']]
            );
        }

        $fundDistributions = $fundDistQuery
            ->orderByDesc(DB::raw('COALESCE(received_at, created_at)'))
            ->orderByDesc('id')
            ->get();

        $postedExpenses    = $expenses->where('status', 'posted');
        $draftExpenses     = $expenses->where('status', 'draft');
        $cancelledExpenses = $expenses->where('status', 'cancelled');

        $currentFundRecord  = CurrentFund::where('user_id', $userId)->first();
        $currentFundBalance = $currentFundRecord ? (float) $currentFundRecord->balance : 0.0;

        $fundReceivedTotal = (float) $fundDistributions->sum(fn($d) => $d->effectiveReceivedAmount());

        $totals = [
            'entries_count'        => $expenses->count(),
            'posted_count'         => $postedExpenses->count(),
            'draft_count'          => $draftExpenses->count(),
            'cancelled_count'      => $cancelledExpenses->count(),
            'posted_amount'        => (float) $postedExpenses->sum('total_amount'),
            'draft_amount'         => (float) $draftExpenses->sum('total_amount'),
            'cancelled_amount'     => (float) $cancelledExpenses->sum('total_amount'),
            'fund_received'        => $fundReceivedTotal,
            'fund_count'           => $fundDistributions->count(),
            'current_fund_balance' => $currentFundBalance,
        ];

        return view('backend.modules.reports.expenses.details_modal', [
            'user'              => $userRecord,
            'mr'                => $mr,
            'filters'           => $filters,
            'expenses'          => $expenses,
            'categoryBreakdown' => $categoryBreakdown,
            'fundDistributions' => $fundDistributions,
            'totals'            => $totals,
        ]);
    }

    /**
     * Resolve and validate filter inputs.
     */
    public function resolveReportFilters(Request $request): array
    {
        $fromInput = trim((string) ($request->input('from_date') ?? $request->input('from') ?? $request->input('start_date') ?? ''));
        $toInput   = trim((string) ($request->input('to_date') ?? $request->input('to') ?? $request->input('end_date') ?? ''));

        $start       = null;
        $end         = null;
        $periodLabel = 'All Time';

        if ($fromInput !== '' && $toInput !== '') {
            $parsedStart = Carbon::parse($fromInput)->startOfDay();
            $parsedEnd   = Carbon::parse($toInput)->endOfDay();
            if ($parsedStart->gt($parsedEnd)) {
                [$parsedStart, $parsedEnd] = [$parsedEnd->copy()->startOfDay(), $parsedStart->copy()->endOfDay()];
            }
            $start       = $parsedStart;
            $end         = $parsedEnd;
            $periodLabel = $start->format('d M Y') . ' – ' . $end->format('d M Y');
        } elseif ($fromInput !== '' && $toInput === '') {
            $start       = Carbon::parse($fromInput)->startOfDay();
            $end         = Carbon::parse($fromInput)->endOfDay();
            $periodLabel = $start->format('d M Y');
        } elseif ($fromInput === '' && $toInput !== '') {
            $start       = Carbon::parse($toInput)->startOfDay();
            $end         = Carbon::parse($toInput)->endOfDay();
            $periodLabel = $end->format('d M Y');
        }

        $userId = (int) $request->input('user_id', 0);
        $userId = $userId > 0 ? $userId : null;

        $status = in_array($request->input('status'), ['all', 'posted', 'draft', 'cancelled'], true)
            ? $request->input('status')
            : 'all';

        $categoryId = (int) $request->input('category_id', 0);
        $categoryId = $categoryId > 0 ? $categoryId : null;

        $categoryName = null;
        if ($categoryId && Schema::hasTable('expense_categories')) {
            $categoryName = ExpenseCategory::where('id', $categoryId)->value('name');
        }

        return [
            'from_date'     => $start?->toDateString(),
            'to_date'       => $end?->toDateString(),
            'start_date'    => $start?->toDateString(),
            'end_date'      => $end?->toDateString(),
            'start_at'      => $start?->toDateTimeString(),
            'end_at'        => $end?->toDateTimeString(),
            'period_label'  => $periodLabel,
            'user_id'       => $userId,
            'status'        => $status,
            'category_id'   => $categoryId,
            'category_name' => $categoryName,
        ];
    }
}
