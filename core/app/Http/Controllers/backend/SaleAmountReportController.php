<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\CurrentFund;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\Product;
use App\Models\backend\SpotSale;
use App\Models\backend\SpotSaleCustomer;
use App\Models\backend\SpotSaleItem;
use App\Models\backend\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaleAmountReportController extends Controller
{
    /**
     * Display the Sale Amount Report index page.
     */
    public function index()
    {
        // Fetch all active Marketing Representatives for the filter dropdown
        $mrs = DB::table('marketing_representatives as mr')
            ->join('users as u', 'u.id', '=', 'mr.user_id')
            ->whereNull('mr.deleted_at')
            ->select('u.id', 'u.name', 'mr.employee_id')
            ->orderBy('u.name')
            ->get();

        return view('backend.modules.reports.sale_amounts.index', compact('mrs'));
    }

    /**
     * AJAX DataTable data provider for Sale Amount Report.
     */
    public function listAjax(Request $request)
    {
        $filters = $this->resolveReportFilters($request);

        // 1. Subquery: sum of quantities for each spot_sale
        $itemSums = DB::table('spot_sale_items')
            ->select('spot_sale_id', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('spot_sale_id');

        // 2. Base Spot Sale Query
        $saleQuery = DB::table('spot_sales as ss')
            ->leftJoin('spot_sale_customers as ssc', 'ssc.id', '=', 'ss.customer_id')
            ->leftJoinSub($itemSums, 'ssi_sum', 'ssi_sum.spot_sale_id', '=', 'ss.id')
            ->where('ss.status', 'approved');

        if (!empty($filters['start_at']) && !empty($filters['end_at'])) {
            $saleQuery->whereBetween('ss.created_at', [$filters['start_at'], $filters['end_at']]);
        }

        if (!empty($filters['user_id'])) {
            $saleQuery->where('ss.user_id', $filters['user_id']);
        }

        if ($filters['type'] === 'teacher') {
            $saleQuery->where(function ($q) {
                $q->where('ssc.customer_type', 'teacher')
                  ->orWhereNotNull('ss.teacher_id');
            });
        } elseif ($filters['type'] === 'library') {
            $saleQuery->where(function ($q) {
                $q->where('ssc.customer_type', 'library')
                  ->orWhereNotNull('ss.library_id');
            });
        } elseif ($filters['type'] === 'student') {
            $saleQuery->where(function ($q) {
                $q->where('ssc.customer_type', 'student')
                  ->orWhereNotNull('ss.student_id');
            });
        }

        // Aggregate per MR user_id
        $mrSalesAgg = $saleQuery->selectRaw("
            ss.user_id,
            COUNT(DISTINCT ss.id) as total_sales_count,
            COALESCE(SUM(ss.total), 0) as total_spot_sale,
            COALESCE(SUM(ss.subtotal), 0) as gross_sale_amount,
            COALESCE(SUM(ss.discount), 0) as total_discount,
            COALESCE(SUM(ssi_sum.total_qty), 0) as total_books_sold,
            COALESCE(SUM(CASE WHEN ssc.customer_type = 'teacher' OR ss.teacher_id IS NOT NULL THEN ss.total ELSE 0 END), 0) as teacher_sales_amt,
            COALESCE(SUM(CASE WHEN ssc.customer_type = 'library' OR ss.library_id IS NOT NULL THEN ss.total ELSE 0 END), 0) as library_sales_amt,
            COALESCE(SUM(CASE WHEN ssc.customer_type = 'student' OR ss.student_id IS NOT NULL THEN ss.total ELSE 0 END), 0) as student_sales_amt
        ")->groupBy('ss.user_id');

        // Subquery for Marketing Representatives details
        $mrSub = DB::table('marketing_representatives as mr1')
            ->join(
                DB::raw('(SELECT user_id, MAX(id) AS latest_id FROM marketing_representatives WHERE deleted_at IS NULL GROUP BY user_id) as mr2'),
                'mr1.id',
                '=',
                'mr2.latest_id'
            )
            ->select('mr1.user_id', 'mr1.employee_id');

        // Current Fund balance subquery
        $fundSub = DB::table('current_funds')
            ->select('user_id', 'balance');

        // Approved Sale Deposits subquery
        $depositSub = Schema::hasTable('sale_amount_deposits')
            ? DB::table('sale_amount_deposits')
                ->where('status', 'approved')
                ->select('user_id', DB::raw('COALESCE(SUM(amount), 0) as total_deposited'))
                ->groupBy('user_id')
            : DB::table('current_funds')->whereRaw('1=0')->select('user_id', DB::raw('0 as total_deposited'));

        // Outer Join to fetch MR name, phone, employee_id, and live balance
        $records = DB::query()
            ->fromSub($mrSalesAgg, 's')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->leftJoinSub($mrSub, 'mr', 'mr.user_id', '=', 's.user_id')
            ->leftJoinSub($fundSub, 'cf', 'cf.user_id', '=', 's.user_id')
            ->leftJoinSub($depositSub, 'dep', 'dep.user_id', '=', 's.user_id')
            ->selectRaw("
                s.user_id,
                COALESCE(u.name, CONCAT('User #', s.user_id)) AS mr_name,
                u.phone AS mr_phone,
                mr.employee_id,
                s.total_sales_count,
                s.total_spot_sale,
                s.gross_sale_amount,
                s.total_discount,
                s.total_books_sold,
                s.teacher_sales_amt,
                s.library_sales_amt,
                s.student_sales_amt,
                COALESCE(cf.balance, 0) AS current_spot_sale_amount,
                COALESCE(dep.total_deposited, 0) AS total_deposited
            ")
            ->orderByDesc('s.total_spot_sale')
            ->orderBy('mr_name')
            ->get();

        $filterQuery = [
            'from_date' => $filters['from_date'],
            'to_date'   => $filters['to_date'],
            'type'      => $filters['type'],
        ];

        $rows = [];
        $summary = [
            'total_mrs'                => $records->count(),
            'total_sales_count'        => 0,
            'total_books_sold'         => 0,
            'total_spot_sale'          => 0.0,
            'sale_amt_transfer'        => 0.0,
            'current_spot_sale_amount' => 0.0,
            'total_discount'           => 0.0,
        ];

        foreach ($records as $r) {
            $totalSale     = (float) $r->total_spot_sale;
            $transferred   = (float) ($r->total_deposited ?? 0);
            // Spot Sale Cash remaining in MR hand = Total Spot Sale minus Approved Deposits to Admin
            $currentAmount = max(0.0, round($totalSale - $transferred, 2));
            $booksSold     = (int) $r->total_books_sold;
            $salesCount    = (int) $r->total_sales_count;
            $discount      = (float) $r->total_discount;

            $summary['total_sales_count']        += $salesCount;
            $summary['total_books_sold']         += $booksSold;
            $summary['total_spot_sale']          += $totalSale;
            $summary['sale_amt_transfer']        += $transferred;
            $summary['current_spot_sale_amount'] += $currentAmount;
            $summary['total_discount']           += $discount;

            $rows[] = [
                'user_id'                  => (int) $r->user_id,
                'mr_name'                  => $r->mr_name,
                'mr_phone'                 => $r->mr_phone ?? '—',
                'employee_id'              => $r->employee_id ?? '—',
                'total_sales_count'        => $salesCount,
                'total_books_sold'         => $booksSold,
                'total_spot_sale'          => $totalSale,
                'sale_amt_transfer'        => $transferred,
                'current_spot_sale_amount' => $currentAmount,
                'expense_fund_balance'     => (float) $r->current_spot_sale_amount, // pure company expense fund in current_funds
                'teacher_sales_amt'        => (float) $r->teacher_sales_amt,
                'library_sales_amt'        => (float) $r->library_sales_amt,
                'student_sales_amt'        => (float) $r->student_sales_amt,
                'details_url'              => route('report.sale-amounts.details', ['user' => (int) $r->user_id]) . '?' . http_build_query($filterQuery),
            ];
        }

        return response()->json([
            'ok'      => true,
            'filters' => $filters,
            'summary' => $summary,
            'rows'    => $rows,
        ]);
    }

    /**
     * Show drill-down details modal for a single representative.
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

        // 1. Fetch individual Spot Sales of this MR within the period
        $salesQuery = SpotSale::with([
            'items.product:id,name,price',
            'customer.institution:id,institution_name',
            'customer.courseClass:id,name',
            'teacher:id,teacher_name',
            'library:id,library_name,owner_name',
            'student.courseClass:id,name',
            'student.institution:id,institution_name',
        ])
            ->where('user_id', $userId)
            ->where('status', 'approved');

        if (!empty($filters['start_at']) && !empty($filters['end_at'])) {
            $salesQuery->whereBetween('created_at', [$filters['start_at'], $filters['end_at']]);
        }

        if ($filters['type'] === 'teacher') {
            $salesQuery->where(function ($q) {
                $q->whereHas('customer', fn($c) => $c->where('customer_type', 'teacher'))
                  ->orWhereNotNull('teacher_id');
            });
        } elseif ($filters['type'] === 'library') {
            $salesQuery->where(function ($q) {
                $q->whereHas('customer', fn($c) => $c->where('customer_type', 'library'))
                  ->orWhereNotNull('library_id');
            });
        } elseif ($filters['type'] === 'student') {
            $salesQuery->where(function ($q) {
                $q->whereHas('customer', fn($c) => $c->where('customer_type', 'student'))
                  ->orWhereNotNull('student_id');
            });
        }

        $sales = $salesQuery->latest('id')->get();

        // 2. Product-wise sales breakdown
        $productQuery = DB::table('spot_sale_items as ssi')
            ->join('spot_sales as ss', 'ss.id', '=', 'ssi.spot_sale_id')
            ->join('products as p', 'p.id', '=', 'ssi.product_id')
            ->where('ss.user_id', $userId)
            ->where('ss.status', 'approved');

        if (!empty($filters['start_at']) && !empty($filters['end_at'])) {
            $productQuery->whereBetween('ss.created_at', [$filters['start_at'], $filters['end_at']]);
        }

        $productBreakdown = $productQuery->select(
            'p.id as product_id',
            'p.name as product_name',
            DB::raw('SUM(ssi.quantity) as total_quantity'),
            DB::raw('AVG(ssi.price) as avg_price'),
            DB::raw('SUM(ssi.total) as total_amount')
        )
            ->groupBy('p.id', 'p.name')
            ->orderByDesc('total_amount')
            ->get();

        // 3. Customer-wise totals
        $teacherSales = $sales->filter(fn($s) => $s->customerType() === 'teacher');
        $librarySales = $sales->filter(fn($s) => $s->customerType() === 'library');
        $studentSales = $sales->filter(fn($s) => $s->customerType() === 'student');

        $totalSpotSale = (float) $sales->sum('total');
        $totalBooks    = (int) $sales->sum(fn($s) => $s->items->sum('quantity'));

        // Spot Sale Deposits handed over to Admin
        $saleAmtTransfer = Schema::hasTable('sale_amount_deposits')
            ? (float) DB::table('sale_amount_deposits')->where('user_id', $userId)->where('status', 'approved')->sum('amount')
            : 0.0;
        // Remaining spot sale cash in MR hand
        $currentSpotCash = max(0.0, round($totalSpotSale - $saleAmtTransfer, 2));

        // Company Expense Fund in hand
        $currentFundRecord  = CurrentFund::where('user_id', $userId)->first();
        $expenseFundBalance = $currentFundRecord ? (float) $currentFundRecord->balance : 0.0;

        $totals = [
            'total_spot_sale'          => $totalSpotSale,
            'sale_amt_transfer'        => $saleAmtTransfer,
            'current_spot_sale_amount' => $currentSpotCash,
            'expense_fund_balance'     => $expenseFundBalance,
            'total_books_sold'         => $totalBooks,
            'sales_count'              => $sales->count(),
            'teacher_count'            => $teacherSales->count(),
            'teacher_amount'           => (float) $teacherSales->sum('total'),
            'library_count'            => $librarySales->count(),
            'library_amount'           => (float) $librarySales->sum('total'),
            'student_count'            => $studentSales->count(),
            'student_amount'           => (float) $studentSales->sum('total'),
        ];

        return view('backend.modules.reports.sale_amounts.details_modal', [
            'user'             => $userRecord,
            'mr'               => $mr,
            'filters'          => $filters,
            'sales'            => $sales,
            'productBreakdown' => $productBreakdown,
            'totals'           => $totals,
        ]);
    }

    /**
     * Resolve and validate all filter inputs (From Date and To Date support).
     */
    public function resolveReportFilters(Request $request): array
    {
        $fromInput = trim((string) ($request->input('from_date') ?? $request->input('from') ?? $request->input('start_date') ?? ''));
        $toInput   = trim((string) ($request->input('to_date') ?? $request->input('to') ?? $request->input('end_date') ?? ''));

        $start = null;
        $end   = null;
        $periodLabel = 'All Time';

        if ($fromInput !== '' && $toInput !== '') {
            $parsedStart = Carbon::parse($fromInput)->startOfDay();
            $parsedEnd   = Carbon::parse($toInput)->endOfDay();
            if ($parsedStart->gt($parsedEnd)) {
                [$parsedStart, $parsedEnd] = [$parsedEnd->copy()->startOfDay(), $parsedStart->copy()->endOfDay()];
            }
            $start = $parsedStart;
            $end   = $parsedEnd;
            $periodLabel = $start->format('d M Y') . ' – ' . $end->format('d M Y');
        } elseif ($fromInput !== '' && $toInput === '') {
            // User provided only FROM: filter for that single day
            $start = Carbon::parse($fromInput)->startOfDay();
            $end   = Carbon::parse($fromInput)->endOfDay();
            $periodLabel = $start->format('d M Y');
        } elseif ($fromInput === '' && $toInput !== '') {
            // User provided only TO: filter for that single day
            $start = Carbon::parse($toInput)->startOfDay();
            $end   = Carbon::parse($toInput)->endOfDay();
            $periodLabel = $end->format('d M Y');
        }

        $userId = (int) $request->input('user_id', 0);
        $userId = $userId > 0 ? $userId : null;

        $type = in_array($request->input('type'), ['teacher', 'library', 'student'], true) ? $request->input('type') : 'all';

        return [
            'from_date'    => $start?->toDateString(),
            'to_date'      => $end?->toDateString(),
            'start_date'   => $start?->toDateString(),
            'end_date'     => $end?->toDateString(),
            'start_at'     => $start?->toDateTimeString(),
            'end_at'       => $end?->toDateTimeString(),
            'period_label' => $periodLabel,
            'user_id'      => $userId,
            'type'         => $type,
        ];
    }
}
