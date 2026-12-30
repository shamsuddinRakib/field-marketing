<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookRequestResource;
use App\Http\Resources\ExpenseResource;
use App\Http\Resources\FundRequestResource;
use App\Http\Resources\SpotSaleResource;
use App\Models\backend\AssignSpecimen;
use App\Models\backend\BookRequest;
use App\Models\backend\CurrentFund;
use App\Models\backend\DailyVisit;
use App\Models\backend\Expense;
use App\Models\backend\FundRequest;
use App\Models\backend\SaleDeposit;
use App\Models\backend\SpotSale;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date'],
            'from_date' => [
                'nullable',
                'date',
                'required_with:to_date',
            ],
            'to_date' => [
                'nullable',
                'date',
                'required_with:from_date',
                'after_or_equal:from_date',
            ],
        ]);

        $today = now()->toDateString();
        $user = auth('sanctum')->user() ?: auth()->user();
        $userId = $user->id;

        // Apply the selected date or date-range filter.
        $applyDateFilter = function ($query, $column) use (
            $request,
            $today
        ) {
            if ($request->filled('date')) {
                $query->whereDate($column, $request->date);
            } elseif (
                $request->filled('from_date') &&
                $request->filled('to_date')
            ) {
                $query->whereDate(
                    $column,
                    '>=',
                    $request->from_date
                )->whereDate(
                    $column,
                    '<=',
                    $request->to_date
                );
            } else {
                $query->whereDate($column, $today);
            }

            return $query;
        };

        // 1. Total visits (counted from assign_specimens with fallback to daily_visits)
        // $specimenVisitQuery = AssignSpecimen::where('user_id', $userId);
        // if ($request->filled('date')) {
        //     $specimenVisitQuery->whereRaw('COALESCE(visit_date, DATE(created_at)) = ?', [$request->date]);
        // } elseif ($request->filled('from_date') && $request->filled('to_date')) {
        //     $specimenVisitQuery->whereRaw('COALESCE(visit_date, DATE(created_at)) BETWEEN ? AND ?', [$request->from_date, $request->to_date]);
        // } else {
        //     $specimenVisitQuery->whereRaw('COALESCE(visit_date, DATE(created_at)) = ?', [$today]);
        // }
        // $specimenVisitCount = $specimenVisitQuery->count();

        // if ($specimenVisitCount > 0) {
        //     $totalVisit = $specimenVisitCount;
        // } else {
        //     $visitQuery = DailyVisit::where('user_id', $userId);
        //     $totalVisit = $applyDateFilter(
        //         $visitQuery,
        //         'visit_date'
        //     )->count();
        // }


// 1. Total visits (quarter-based unique Teacher + Library count from AssignSpecimen)
$specimenVisitQuery = AssignSpecimen::where('user_id', $userId);

if ($request->filled('date')) {
    $specimenVisitQuery->whereRaw(
        'COALESCE(visit_date, DATE(created_at)) = ?',
        [$request->date]
    );
} elseif ($request->filled('from_date') && $request->filled('to_date')) {
    $specimenVisitQuery->whereRaw(
        'COALESCE(visit_date, DATE(created_at)) BETWEEN ? AND ?',
        [$request->from_date, $request->to_date]
    );
} else {
    $specimenVisitQuery->whereRaw(
        'COALESCE(visit_date, DATE(created_at)) = ?',
        [$today]
    );
}

$visitQuarterAgg = (clone $specimenVisitQuery)
    ->selectRaw('
        YEAR(COALESCE(visit_date, DATE(created_at))) AS visit_year,
        QUARTER(COALESCE(visit_date, DATE(created_at))) AS visit_quarter,
        COUNT(DISTINCT teacher_id) AS unique_teacher_q,
        COUNT(DISTINCT library_id) AS unique_library_q,
        SUM(CASE WHEN teacher_id IS NOT NULL THEN 1 ELSE 0 END) AS raw_teacher_q
    ')
    ->groupBy(
        DB::raw('YEAR(COALESCE(visit_date, DATE(created_at)))'),
        DB::raw('QUARTER(COALESCE(visit_date, DATE(created_at)))')
    );

$visitRollup = DB::query()
    ->fromSub($visitQuarterAgg, 'vq')
    ->selectRaw('
        COALESCE(SUM(vq.unique_teacher_q + vq.unique_library_q), 0) AS total_unique_visits,
        COALESCE(SUM(vq.unique_teacher_q), 0) AS unique_teacher_visits,
        COALESCE(SUM(vq.raw_teacher_q), 0) AS raw_teacher_visits
    ')
    ->first();

$totalVisit = (int) ($visitRollup?->total_unique_visits ?? 0);
$uniqueTeacher = (int) ($visitRollup?->unique_teacher_visits ?? 0);
$rawTeacher = (int) ($visitRollup?->raw_teacher_visits ?? 0);


        // 2. Expenses (summary counts, amounts & grouped lists matching ExpenseController scope)
        $expenseBaseQuery = Expense::with(['items.category', 'branch'])
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->orWhere('created_by', $userId);
            });

        $applyDateFilter(
            $expenseBaseQuery,
            'expense_date'
        );

        $totalExpenses = (clone $expenseBaseQuery)->count();
        $draftExpenseCount = (clone $expenseBaseQuery)->where('status', 'draft')->count();
        $postedExpenseCount = (clone $expenseBaseQuery)->where('status', 'posted')->count();

        $draftExpenseAmount = (float) (clone $expenseBaseQuery)->where('status', 'draft')->sum('total_amount');
        $totalExpense = (float) (clone $expenseBaseQuery)->where('status', 'posted')->sum('total_amount');

        // CPV & CPD: use explicit date filter if provided, otherwise default to this_month
        $hasExplicitDateFilter = $request->filled('date')
            || ($request->filled('from_date') && $request->filled('to_date'));

        if (!$hasExplicitDateFilter) {
            $monthStart = now()->startOfMonth()->toDateString();
            $monthEnd = now()->endOfMonth()->toDateString();

            $monthTeacherStats = AssignSpecimen::where('user_id', $userId)
                ->whereRaw('COALESCE(visit_date, DATE(created_at)) BETWEEN ? AND ?', [$monthStart, $monthEnd])
                ->selectRaw('
                    COUNT(DISTINCT teacher_id) AS unique_teacher_m,
                    SUM(CASE WHEN teacher_id IS NOT NULL THEN 1 ELSE 0 END) AS raw_teacher_m
                ')
                ->first();

            $uniqueTeacher = (int) ($monthTeacherStats?->unique_teacher_m ?? 0);
            $rawTeacher = (int) ($monthTeacherStats?->raw_teacher_m ?? 0);

            $instStart = $monthStart;
            $instEnd   = $monthEnd;

            $cpvExpense = (float) Expense::where(function ($q) use ($userId) {
                    $q->where('user_id', $userId)
                      ->orWhere('created_by', $userId);
                })
                ->where('status', 'posted')
                ->whereDate('expense_date', '>=', $monthStart)
                ->whereDate('expense_date', '<=', $monthEnd)
                ->sum('total_amount');
        } else {
            $instStart = $request->filled('date') ? $request->date : $request->from_date;
            $instEnd   = $request->filled('date') ? $request->date : $request->to_date;
            $cpvExpense = $totalExpense;
        }

        $instQuarterAgg = DB::table('assign_specimens as asp')
            ->leftJoin('teachers as t', 't.id', '=', 'asp.teacher_id')
            ->where('asp.user_id', $userId)
            ->whereNotNull('asp.teacher_id')
            ->whereBetween(DB::raw('COALESCE(asp.visit_date, DATE(asp.created_at))'), [$instStart, $instEnd])
            ->selectRaw("
                YEAR(COALESCE(asp.visit_date, DATE(asp.created_at))) AS visit_year,
                QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at))) AS visit_quarter,
                COUNT(DISTINCT COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id))) AS unique_institution_q
            ")
            ->groupBy(
                DB::raw('YEAR(COALESCE(asp.visit_date, DATE(asp.created_at)))'),
                DB::raw('QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at)))')
            );

        $uniqueInstitution = (int) (DB::query()
            ->fromSub($instQuarterAgg, 'iq')
            ->selectRaw('COALESCE(SUM(iq.unique_institution_q), 0) AS total_inst')
            ->value('total_inst') ?? 0);

        // CPV & CPD (excluding library; CPV uses unique institution, CPD uses unique teacher; previous formulas kept commented)
        // $cpv = $uniqueTeacher > 0 ? round($cpvExpense / $uniqueTeacher, 2) : 0.0;
        $cpv = $uniqueInstitution > 0 ? round($cpvExpense / $uniqueInstitution, 2) : 0.0;
        // $cpd = $rawTeacher > 0 ? round($cpvExpense / $rawTeacher, 2) : 0.0;
        $cpd = $uniqueTeacher > 0 ? round($cpvExpense / $uniqueTeacher, 2) : 0.0;

        $draftExpenses = (clone $expenseBaseQuery)
            ->where('status', 'draft')
            ->latest('id')
            ->get();

        $postedExpenses = (clone $expenseBaseQuery)
            ->where('status', 'posted')
            ->latest('id')
            ->get();

        // 3. Book requests belonging to the authenticated MR (with line items)
        $marketingRepresentativeId =
            $user->marketingRepresentative?->id;

        $bookRequestQuery = BookRequest::with('items.product')
            ->where(
                'marketing_representative_id',
                $marketingRepresentativeId ?? 0
            );

        $applyDateFilter(
            $bookRequestQuery,
            'request_date'
        );

        $totalBookRequests = (clone $bookRequestQuery)
            ->where('status', 'received')
            ->count();

        $pendingBookRequestCount = (clone $bookRequestQuery)
            ->where('status', 'pending')
            ->count();

        $approvedBookRequestCount = (clone $bookRequestQuery)
            ->where('status', 'approved')
            ->count();

        $receivedBookRequestCount = (clone $bookRequestQuery)
            ->where('status', 'received')
            ->count();

        $rejectedBookRequestCount = (clone $bookRequestQuery)
            ->where('status', 'rejected')
            ->count();

        $pendingBookRequests = (clone $bookRequestQuery)
            ->where('status', 'pending')
            ->latest()
            ->get();

        $approvedBookRequests = (clone $bookRequestQuery)
            ->where('status', 'approved')
            ->latest()
            ->get();

        $receivedBookRequests = (clone $bookRequestQuery)
            ->where('status', 'received')
            ->latest()
            ->get();

        $rejectedBookRequests = (clone $bookRequestQuery)
            ->where('status', 'rejected')
            ->latest()
            ->get();

        $totalBookRequestQuantity = (int) (clone $bookRequestQuery)
            ->where('status', 'received')
            ->withSum('items', 'quantity')
            ->get()
            ->sum('items_sum_quantity');

        // 4. Spot sales belonging to the authenticated user
        $spotSaleQuery = SpotSale::with([
            'items.product',
            'customer.institution',
            'customer.courseClass',
            'teacher',
            'library',
            'student.courseClass',
            'student.institution',
        ])->where('user_id', $userId)
           ->where('is_gift', 0);

        $applyDateFilter($spotSaleQuery, 'created_at');

        $totalSpotSales = (clone $spotSaleQuery)->count();

        $pendingSpotSaleCount = (clone $spotSaleQuery)
            ->where('status', 'pending')
            ->count();

        $approvedSpotSaleCount = (clone $spotSaleQuery)
            ->where('status', 'approved')
            ->count();

        $pendingSpotSaleAmount = (float) (clone $spotSaleQuery)
            ->where('status', 'pending')
            ->sum('total');

        $approvedSpotSaleAmount = (float) (clone $spotSaleQuery)
            ->where('status', 'approved')
            ->sum('total');

        $pendingSpotSales = (clone $spotSaleQuery)
            ->where('status', 'pending')
            ->latest()
            ->get();

        $approvedSpotSales = (clone $spotSaleQuery)
            ->where('status', 'approved')
            ->latest()
            ->get();

        // 5. Fund Requests (date-filtered) & Current Fund / Spot Sale Balances (all-time)
        $fundRequestQuery = FundRequest::with([
                'fundDistribution.library:id,library_name',
                'library:id,library_name',
            ])
            ->where('user_id', $userId);

        $applyDateFilter($fundRequestQuery, 'created_at');

        $totalFundRequests = (clone $fundRequestQuery)
            ->where('status', 'received')
            ->count();
        $pendingFundRequestCount = (clone $fundRequestQuery)->where('status', 'pending')->count();
        $approvedFundRequestCount = (clone $fundRequestQuery)->where('status', 'approved')->count();
        $reportedFundRequestCount = (clone $fundRequestQuery)
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNotNull('received_amount')
                  ->orWhereNotNull('received_at');
            })
            ->count();
        $receivedFundRequestCount = (clone $fundRequestQuery)->where('status', 'received')->count();
        $rejectedFundRequestCount = (clone $fundRequestQuery)->where('status', 'rejected')->count();

        $totalFundRequestedAmount = (float) (clone $fundRequestQuery)
            ->where('status', 'received')
            ->sum('amount');
        $totalFundReceivedAmount = (float) (clone $fundRequestQuery)
            ->where('status', 'received')
            ->sum(DB::raw('COALESCE(received_amount, amount)'));

        $pendingFundRequests = (clone $fundRequestQuery)->where('status', 'pending')->latest('id')->get();
        $approvedFundRequests = (clone $fundRequestQuery)->where('status', 'approved')->latest('id')->get();
        $receivedFundRequests = (clone $fundRequestQuery)->where('status', 'received')->latest('id')->get();
        $rejectedFundRequests = (clone $fundRequestQuery)->where('status', 'rejected')->latest('id')->get();

        $currentFundBalance = (float) (CurrentFund::where('user_id', $userId)->value('balance') ?? 0.0);
        $totalSpotSaleAmount = (float) SpotSale::where('user_id', $userId)->where('status', 'approved')->sum('total');
        $totalSpotSaleDeposited = Schema::hasTable('sale_amount_deposits')
            ? (float) DB::table('sale_amount_deposits')->where('user_id', $userId)->where('status', 'approved')->sum('amount')
            : 0.0;
        $currentSpotSaleCash = max(0.0, round($totalSpotSaleAmount - $totalSpotSaleDeposited, 2));

        // 6. Response
        return response()->json([
            'success' => true,
            'message' => 'Dashboard data fetched successfully.',

            'data' => [
                'date' => $request->date ?? (
                    $request->filled('from_date')
                    ? null
                    : $today
                ),

                'from_date' => $request->from_date,
                'to_date' => $request->to_date,

                'total_visit' => $totalVisit,
                'raw_teacher' => $rawTeacher,
                'unique_teacher' => $uniqueTeacher,
                'cpv' => $cpv,
                'cpd' => $cpd,
                'total_expense' => (float) $totalExpense,
                'total_expense_count' => $totalExpenses,
                'draft_expenses' => $draftExpenseCount,
                'posted_expenses' => $postedExpenseCount,
                'draft_expense_amount' => $draftExpenseAmount,

                'current_fund_balance'      => $currentFundBalance,
                'total_fund_requests'       => $totalFundRequests,
                'pending_fund_requests'     => $pendingFundRequestCount,
                'approved_fund_requests'    => $approvedFundRequestCount,
                'reported_fund_requests'    => $reportedFundRequestCount,
                'received_fund_requests'    => $receivedFundRequestCount,
                'rejected_fund_requests'    => $rejectedFundRequestCount,
                'total_fund_requested_amount' => $totalFundRequestedAmount,
                'total_fund_received_amount'  => $totalFundReceivedAmount,

                'total_spot_sale_amount'    => $totalSpotSaleAmount,
                'total_spot_sale_deposited' => $totalSpotSaleDeposited,
                'current_spot_sale_amount'  => $currentSpotSaleCash,
                'pending_spot_sale_amount'  => $pendingSpotSaleAmount,
                'approved_spot_sale_amount' => $approvedSpotSaleAmount,

                'total_book_requests' => $totalBookRequests,
                'pending_book_requests' => $pendingBookRequestCount,
                'approved_book_requests' => $approvedBookRequestCount,
                'received_book_requests' => $receivedBookRequestCount,
                'rejected_book_requests' => $rejectedBookRequestCount,
                'total_book_request_quantity' => $totalBookRequestQuantity,

                'total_spot_sales' => $totalSpotSales,
                'pending_spot_sales' => $pendingSpotSaleCount,
                'approved_spot_sales' => $approvedSpotSaleCount,

                'inventory_summary' => InventoryController::buildSummaryForUser((int) $userId),
                'unread_notification_count' => NotificationService::unreadCountForMr((int) $userId),
                'location_distance_meters' => mr_location_distance(),

                'expenses' => [
                    'draft' => ExpenseResource::collection($draftExpenses),
                    'posted' => ExpenseResource::collection($postedExpenses),
                ],

                'fund_requests' => [
                    'pending' => FundRequestResource::collection($pendingFundRequests),
                    'approved' => FundRequestResource::collection($approvedFundRequests),
                    'received' => FundRequestResource::collection($receivedFundRequests),
                    'rejected' => FundRequestResource::collection($rejectedFundRequests),
                ],

                'book_requests' => [
                    'pending' => BookRequestResource::collection(
                        $pendingBookRequests
                    ),
                    'approved' => BookRequestResource::collection(
                        $approvedBookRequests
                    ),
                    'received' => BookRequestResource::collection(
                        $receivedBookRequests
                    ),
                    'rejected' => BookRequestResource::collection(
                        $rejectedBookRequests
                    ),
                ],

                'spot_sales' => [
                    'pending' => SpotSaleResource::collection(
                        $pendingSpotSales
                    ),
                    'approved' => SpotSaleResource::collection(
                        $approvedSpotSales
                    ),
                ],
            ],
        ]);
    }
}
