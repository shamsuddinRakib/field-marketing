<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SaleAmountReportResource;
use App\Models\backend\CurrentFund;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\Product;
use App\Models\backend\SpotSale;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaleAmountReportController extends Controller
{
    /**
     * Get Sale Amount Report for the authenticated MR.
     */
    public function report(Request $request)
    {
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date'   => ['nullable', 'date'],
            'type'      => ['nullable', 'string', 'in:all,teacher,library,student'],
        ]);

        $userId = auth('sanctum')->id() ?: auth()->id();
        $mr = MarketingRepresentative::where('user_id', $userId)->first();

        $filters = $this->resolveFilters($request);

        // Spot sales query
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
            ->where('is_gift', 0)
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

        // Product-wise breakdown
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
            DB::raw('SUM(ssi.quantity) as quantity'),
            DB::raw('AVG(ssi.price) as unit_price'),
            DB::raw('SUM(ssi.total) as total_amount')
        )
            ->groupBy('p.id', 'p.name')
            ->orderByDesc('total_amount')
            ->get();

        // Customer breakdown
        $teacherSales = $sales->filter(fn($s) => $s->customerType() === 'teacher');
        $librarySales = $sales->filter(fn($s) => $s->customerType() === 'library');
        $studentSales = $sales->filter(fn($s) => $s->customerType() === 'student');

        $totalSpotSale = (float) $sales->sum('total');
        $totalDiscount = (float) $sales->sum('discount');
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

        $reportData = [
            'summary' => [
                'total_spot_sale'          => $totalSpotSale,
                'sale_amt_transfer'        => $saleAmtTransfer,
                'current_spot_sale_amount' => $currentSpotCash,
                'expense_fund_balance'     => $expenseFundBalance,
                'total_books_sold'         => $totalBooks,
                'total_sales_count'        => $sales->count(),
                'total_discount'           => $totalDiscount,
            ],
            'customer_breakdown' => [
                'teacher' => [
                    'count'  => $teacherSales->count(),
                    'amount' => (float) $teacherSales->sum('total'),
                ],
                'library' => [
                    'count'  => $librarySales->count(),
                    'amount' => (float) $librarySales->sum('total'),
                ],
                'student' => [
                    'count'  => $studentSales->count(),
                    'amount' => (float) $studentSales->sum('total'),
                ],
            ],
            'filters' => [
                'from_date'    => $filters['from_date'],
                'to_date'      => $filters['to_date'],
                'period_label' => $filters['period_label'],
                'type'         => $filters['type'],
            ],
            'mr' => [
                'id'          => $userId,
                'name'        => auth()->user()?->name ?? ('MR #' . $userId),
                'employee_id' => $mr?->employee_id,
                'phone'       => auth()->user()?->phone,
            ],
            'products' => $productBreakdown,
            'sales'    => $sales,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Sale amount report fetched successfully.',
            'data'    => new SaleAmountReportResource($reportData),
        ]);
    }

    private function resolveFilters(Request $request): array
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
            $start = Carbon::parse($fromInput)->startOfDay();
            $end   = Carbon::parse($fromInput)->endOfDay();
            $periodLabel = $start->format('d M Y');
        } elseif ($fromInput === '' && $toInput !== '') {
            $start = Carbon::parse($toInput)->startOfDay();
            $end   = Carbon::parse($toInput)->endOfDay();
            $periodLabel = $end->format('d M Y');
        }

        $type = in_array($request->input('type'), ['teacher', 'library', 'student'], true) ? $request->input('type') : 'all';

        return [
            'from_date'    => $start?->toDateString(),
            'to_date'      => $end?->toDateString(),
            'start_date'   => $start?->toDateString(),
            'end_date'     => $end?->toDateString(),
            'start_at'     => $start?->toDateTimeString(),
            'end_at'       => $end?->toDateTimeString(),
            'period_label' => $periodLabel,
            'type'         => $type,
        ];
    }
}
