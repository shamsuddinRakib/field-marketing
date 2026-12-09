<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\backend\CurrentFund;
use App\Models\backend\Expense;
use App\Models\backend\ExpenseCategory;
use App\Models\backend\FundDistribution;
use App\Models\backend\MarketingRepresentative;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExpenseReportController extends Controller
{
    /**
     * Get Expense & Fund Report for the authenticated MR.
     */
    public function report(Request $request)
    {
        $request->validate([
            /** Start date filter (YYYY-MM-DD). */
            'from_date'   => ['nullable', 'date'],
            /** End date filter (YYYY-MM-DD). */
            'to_date'     => ['nullable', 'date'],
            /** Filter by expense status. */
            'status'      => ['nullable', 'string', 'in:all,posted,draft,cancelled'],
            /** Filter by expense category ID. */
            'category_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $userId = auth('sanctum')->id() ?: auth()->id();
        $mr     = MarketingRepresentative::where('user_id', $userId)->first();

        $filters = $this->resolveFilters($request);

        // 1. Expense entries for the authenticated MR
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

        // 2. Category-wise breakdown (excluding cancelled unless explicitly requested)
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
            ->get()
            ->map(fn($c) => [
                'category_id'   => $c->category_id ? (int) $c->category_id : null,
                'category_name' => $c->category_name,
                'item_count'    => (int) $c->item_count,
                'posted_amount' => round((float) $c->posted_amount, 2),
                'draft_amount'  => round((float) $c->draft_amount, 2),
                'total_amount'  => round((float) $c->total_amount, 2),
            ])->values();

        // 3. Delivered Fund Distributions in period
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

        // 4. Summary Metrics
        if (!empty($filters['category_id'])) {
            $postedAmount = round((float) $categoryBreakdown->sum('posted_amount'), 2);
            $draftAmount  = round((float) $categoryBreakdown->sum('draft_amount'), 2);
            $cancelledAmount = round((float) $expenses->where('status', 'cancelled')->sum(function ($e) use ($filters) {
                return $e->items->where('expense_category_id', $filters['category_id'])->sum('amount');
            }), 2);
        } else {
            $postedAmount    = round((float) $expenses->where('status', 'posted')->sum('total_amount'), 2);
            $draftAmount     = round((float) $expenses->where('status', 'draft')->sum('total_amount'), 2);
            $cancelledAmount = round((float) $expenses->where('status', 'cancelled')->sum('total_amount'), 2);
        }

        $currentFundRecord  = CurrentFund::where('user_id', $userId)->first();
        $currentFundBalance = $currentFundRecord ? round((float) $currentFundRecord->balance, 2) : 0.0;
        $fundReceivedTotal  = round((float) $fundDistributions->sum(fn($d) => $d->effectiveReceivedAmount()), 2);

        $formattedExpenses = $expenses->map(function ($exp) {
            return [
                'id'            => (int) $exp->id,
                'invoice_no'    => $exp->invoice_no,
                'reference'     => $exp->reference,
                'name'          => $exp->name,
                'expense_date'  => $exp->expense_date,
                'status'        => $exp->status,
                'total_amount'  => round((float) $exp->total_amount, 2),
                'from_location' => $exp->from_location,
                'to_location'   => $exp->to_location,
                'description'   => $exp->description,
                'posted_at'     => $exp->posted_at,
                'items'         => $exp->items->map(fn($it) => [
                    'id'                  => (int) $it->id,
                    'expense_category_id' => $it->expense_category_id ? (int) $it->expense_category_id : null,
                    'category_name'       => $it->category?->name ?? 'Uncategorized',
                    'from_location'       => $it->from_location,
                    'to_location'         => $it->to_location,
                    'description'         => $it->description,
                    'amount'              => round((float) $it->amount, 2),
                ])->values(),
            ];
        })->values();

        $formattedFunds = $fundDistributions->map(function ($fd) {
            return [
                'id'               => (int) $fd->id,
                'fund_request_id'  => $fd->fund_request_id ? (int) $fd->fund_request_id : null,
                'assigned_amount'  => round((float) $fd->amount, 2),
                'received_amount'  => round($fd->effectiveReceivedAmount(), 2),
                'source_display'   => $fd->resolvedSourceDisplay() ?: 'Direct / Admin',
                'collection_type'  => $fd->collection_type,
                'note'             => $fd->note,
                'received_at'      => ($fd->received_at ?? $fd->created_at)?->toDateTimeString(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Expense report fetched successfully.',
            'data'    => [
                'summary' => [
                    'total_entries'        => $expenses->count(),
                    'posted_count'         => $expenses->where('status', 'posted')->count(),
                    'draft_count'          => $expenses->where('status', 'draft')->count(),
                    'cancelled_count'      => $expenses->where('status', 'cancelled')->count(),
                    'posted_amount'        => $postedAmount,
                    'draft_amount'         => $draftAmount,
                    'cancelled_amount'     => $cancelledAmount,
                    'fund_received'        => $fundReceivedTotal,
                    'fund_count'           => $fundDistributions->count(),
                    'current_fund_balance' => $currentFundBalance,
                ],
                'filters'            => $filters,
                'mr'                 => [
                    'id'          => (int) $userId,
                    'name'        => auth()->user()?->name ?? ('MR #' . $userId),
                    'employee_id' => $mr?->employee_id,
                    'phone'       => auth()->user()?->phone,
                ],
                'category_breakdown' => $categoryBreakdown,
                'expenses'           => $formattedExpenses,
                'fund_distributions' => $formattedFunds,
            ],
        ], 200);
    }

    private function resolveFilters(Request $request): array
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
            'period_label'  => $periodLabel,
            'status'        => $status,
            'category_id'   => $categoryId,
            'category_name' => $categoryName,
        ];
    }
}
