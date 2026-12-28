<?php

namespace App\Http\Controllers;

use App\Models\backend\AssignSpecimenItem;
use App\Models\backend\BookRequest;
use App\Models\backend\Expense;
use App\Models\backend\FundDistribution;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\SaleDeposit;
use App\Models\backend\SpotSale;
use App\Models\backend\User;
use App\Models\backend\WebsiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CoreController extends Controller
{
    public function home()
    {
        $companySettings = WebsiteSetting::first();
        $now             = Carbon::now();
        $today           = $now->toDateString();
        $yesterday       = $now->copy()->subDay()->toDateString();
        $monthStart      = $now->copy()->startOfMonth()->toDateString();
        $monthEnd        = $now->copy()->endOfMonth()->toDateString();
        $lastMonthStart  = $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $lastMonthEnd    = $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();

        // 1. Top 8 KPI Cards (Overall Live Totals + Monthly / Today / Pending breakdown)
        $todaySpotSales = (float) SpotSale::where('status', 'approved')
            ->whereDate('created_at', $today)
            ->sum('total');
        $yesterdaySpotSales = (float) SpotSale::where('status', 'approved')
            ->whereDate('created_at', $yesterday)
            ->sum('total');
        $todaySalesChange = $this->percentChange($todaySpotSales, $yesterdaySpotSales);

        $totalSpotSales = (float) SpotSale::where('status', 'approved')->sum('total');
        $monthlySpotSales = (float) SpotSale::where('status', 'approved')
            ->whereDate('created_at', '>=', $monthStart)
            ->whereDate('created_at', '<=', $monthEnd)
            ->sum('total');
        $lastMonthSpotSales = (float) SpotSale::where('status', 'approved')
            ->whereDate('created_at', '>=', $lastMonthStart)
            ->whereDate('created_at', '<=', $lastMonthEnd)
            ->sum('total');
        $monthlySalesChange = $this->percentChange($monthlySpotSales, $lastMonthSpotSales);

        $totalDeposited = (float) SaleDeposit::where('status', 'approved')->sum('amount');
        $pendingDepositsCount = (int) SaleDeposit::where('status', 'pending')->count();
        $monthlyDeposited = (float) SaleDeposit::where('status', 'approved')
            ->whereRaw('DATE(COALESCE(deposit_date, created_at)) BETWEEN ? AND ?', [$monthStart, $monthEnd])
            ->sum('amount');
        $lastMonthDeposited = (float) SaleDeposit::where('status', 'approved')
            ->whereRaw('DATE(COALESCE(deposit_date, created_at)) BETWEEN ? AND ?', [$lastMonthStart, $lastMonthEnd])
            ->sum('amount');
        $monthlyDepositedChange = $this->percentChange($monthlyDeposited, $lastMonthDeposited);

        $spotCashInHand = max(0.0, round($totalSpotSales - $totalDeposited, 2));
        $pendingSpotSalesCount = (int) SpotSale::where('status', 'pending')->count();

        $totalBookRequests = (int) BookRequest::count();
        $pendingBookRequests = (int) BookRequest::where('status', 'pending')->count();
        $monthlyBookRequests = (int) BookRequest::whereRaw('DATE(COALESCE(request_date, created_at)) BETWEEN ? AND ?', [$monthStart, $monthEnd])
            ->count();
        $lastMonthBookRequests = (int) BookRequest::whereRaw('DATE(COALESCE(request_date, created_at)) BETWEEN ? AND ?', [$lastMonthStart, $lastMonthEnd])
            ->count();
        $monthlyRequestsChange = $this->percentChange((float) $monthlyBookRequests, (float) $lastMonthBookRequests);

        $totalExpenses = (float) Expense::where('status', 'posted')->sum('total_amount');
        $monthlyExpenses = (float) Expense::where('status', 'posted')
            ->whereRaw('DATE(COALESCE(expense_date, created_at)) BETWEEN ? AND ?', [$monthStart, $monthEnd])
            ->sum('total_amount');
        $lastMonthExpenses = (float) Expense::where('status', 'posted')
            ->whereRaw('DATE(COALESCE(expense_date, created_at)) BETWEEN ? AND ?', [$lastMonthStart, $lastMonthEnd])
            ->sum('total_amount');
        $monthlyExpensesChange = $this->percentChange($monthlyExpenses, $lastMonthExpenses);

        $totalFundDisbursed = (float) FundDistribution::where('status', 'delivered')->sum('amount');
        $pendingFundDistributions = (int) FundDistribution::where('status', 'pending')->count();
        $monthlyFundDisbursed = (float) FundDistribution::where('status', 'delivered')
            ->whereDate('created_at', '>=', $monthStart)
            ->whereDate('created_at', '<=', $monthEnd)
            ->sum('amount');
        $lastMonthFundDisbursed = (float) FundDistribution::where('status', 'delivered')
            ->whereDate('created_at', '>=', $lastMonthStart)
            ->whereDate('created_at', '<=', $lastMonthEnd)
            ->sum('amount');
        $monthlyFundChange = $this->percentChange($monthlyFundDisbursed, $lastMonthFundDisbursed);

        $totalSpecimenQty = (int) AssignSpecimenItem::whereHas('specimen', fn ($q) => $q->where('status', 'approved'))
            ->sum('quantity');
        $activeMrCount = (int) MarketingRepresentative::where('status', 1)->count();

        // 2. Spot Sale vs Fund & Expense Chart Data (monthly, yearly, weekly, daily)
        $chartData = [
            'monthly' => $this->buildMonthlyIncomeExpense($now),
            'yearly'  => $this->buildYearlyIncomeExpense($now),
            'weekly'  => $this->buildWeeklyIncomeExpense($now),
            'daily'   => $this->buildDailyIncomeExpense($today),
        ];

        // 3. Overall Report Donut Chart Data (monthly, yearly, weekly, today)
        $overallData = [
            'yearly'  => $this->buildOverallMetrics($now->copy()->startOfYear()->toDateString(), $now->copy()->endOfYear()->toDateString()),
            'monthly' => $this->buildOverallMetrics($monthStart, $monthEnd),
            'weekly'  => $this->buildOverallMetrics($now->copy()->subDays(6)->toDateString(), $today),
            'today'   => $this->buildOverallMetrics($today, $today),
        ];

        // 4. Deposits & Spot Sales Bar Chart Data (this_week, this_month, this_year)
        [$depositSalesChartData, $depositSalesMetrics] = $this->buildDepositVsSaleCharts($now);

        // 5. Recent Users / Representatives Widget
        $recentUsers = User::with(['role:id,name', 'marketingRepresentative:id,user_id,employee_id'])
            ->latest('id')
            ->limit(6)
            ->get();

        // 6. Top Marketing Representatives by Spot Sales
        $topRepresentatives = SpotSale::select('user_id', DB::raw('SUM(total) as total_amount'), DB::raw('COUNT(*) as total_orders'))
            ->where('status', 'approved')
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->orderByDesc('total_amount')
            ->with('user:id,name,phone')
            ->limit(5)
            ->get();

        // 7. Top Spot Sale Recipients (Teachers / Libraries / Customers)
        $topRecipients = SpotSale::select('teacher_id', 'library_id', 'customer_id', 'student_id', DB::raw('SUM(total) as total_amount'))
            ->where('status', 'approved')
            ->groupBy('teacher_id', 'library_id', 'customer_id', 'student_id')
            ->orderByDesc('total_amount')
            ->with([
                'teacher:id,teacher_name',
                'library:id,library_name',
                'customer:id,name,customer_type',
                'student:id,student_name',
            ])
            ->limit(5)
            ->get();

        // 8. Recent Transactions (Combined Spot Sales, Sale Deposits, Expenses, Fund Distributions)
        $recentTransactions = $this->buildRecentTransactions();

        return view('backend.modules.dashboard.home', compact(
            'companySettings',
            'todaySpotSales',
            'todaySalesChange',
            'totalSpotSales',
            'monthlySpotSales',
            'monthlySalesChange',
            'totalDeposited',
            'pendingDepositsCount',
            'monthlyDeposited',
            'monthlyDepositedChange',
            'spotCashInHand',
            'pendingSpotSalesCount',
            'totalBookRequests',
            'pendingBookRequests',
            'monthlyBookRequests',
            'monthlyRequestsChange',
            'totalExpenses',
            'monthlyExpenses',
            'monthlyExpensesChange',
            'totalFundDisbursed',
            'pendingFundDistributions',
            'monthlyFundDisbursed',
            'monthlyFundChange',
            'totalSpecimenQty',
            'activeMrCount',
            'chartData',
            'overallData',
            'depositSalesChartData',
            'depositSalesMetrics',
            'recentUsers',
            'topRepresentatives',
            'topRecipients',
            'recentTransactions'
        ));
    }

    private function percentChange(float $current, float $previous): array
    {
        if ($previous <= 0.0) {
            return [
                'pct' => $current > 0.0 ? 100.0 : 0.0,
                'up'  => true,
            ];
        }

        $pct = round((($current - $previous) / $previous) * 100, 1);

        return [
            'pct' => abs($pct),
            'up'  => $pct >= 0.0,
        ];
    }

    private function buildMonthlyIncomeExpense(Carbon $now): array
    {
        $year = $now->year;
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        $salesByMonth = SpotSale::where('status', 'approved')
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as m, SUM(total) as s')
            ->groupBy('m')
            ->pluck('s', 'm');

        $fundsByMonth = FundDistribution::where('status', 'delivered')
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as m, SUM(amount) as s')
            ->groupBy('m')
            ->pluck('s', 'm');

        $expensesByMonth = Expense::where('status', 'posted')
            ->whereRaw('YEAR(COALESCE(expense_date, created_at)) = ?', [$year])
            ->selectRaw('MONTH(COALESCE(expense_date, created_at)) as m, SUM(total_amount) as s')
            ->groupBy('m')
            ->pluck('s', 'm');

        $income = [];
        $expense = [];
        for ($m = 1; $m <= 12; $m++) {
            $income[]  = round((float) ($salesByMonth[$m] ?? 0), 2);
            $expense[] = round((float) ($fundsByMonth[$m] ?? 0) + (float) ($expensesByMonth[$m] ?? 0), 2);
        }

        return [
            'labels'       => $labels,
            'income'       => $income,
            'expense'      => $expense,
            'totalIncome'  => round(array_sum($income), 2),
            'totalExpense' => round(array_sum($expense), 2),
        ];
    }

    private function buildYearlyIncomeExpense(Carbon $now): array
    {
        $endYear   = $now->year;
        $startYear = $endYear - 4;
        $labels    = [];
        for ($y = $startYear; $y <= $endYear; $y++) {
            $labels[] = (string) $y;
        }

        $salesByYear = SpotSale::where('status', 'approved')
            ->whereYear('created_at', '>=', $startYear)
            ->whereYear('created_at', '<=', $endYear)
            ->selectRaw('YEAR(created_at) as y, SUM(total) as s')
            ->groupBy('y')
            ->pluck('s', 'y');

        $fundsByYear = FundDistribution::where('status', 'delivered')
            ->whereYear('created_at', '>=', $startYear)
            ->whereYear('created_at', '<=', $endYear)
            ->selectRaw('YEAR(created_at) as y, SUM(amount) as s')
            ->groupBy('y')
            ->pluck('s', 'y');

        $expensesByYear = Expense::where('status', 'posted')
            ->whereRaw('YEAR(COALESCE(expense_date, created_at)) BETWEEN ? AND ?', [$startYear, $endYear])
            ->selectRaw('YEAR(COALESCE(expense_date, created_at)) as y, SUM(total_amount) as s')
            ->groupBy('y')
            ->pluck('s', 'y');

        $income = [];
        $expense = [];
        for ($y = $startYear; $y <= $endYear; $y++) {
            $income[]  = round((float) ($salesByYear[$y] ?? 0), 2);
            $expense[] = round((float) ($fundsByYear[$y] ?? 0) + (float) ($expensesByYear[$y] ?? 0), 2);
        }

        return [
            'labels'       => $labels,
            'income'       => $income,
            'expense'      => $expense,
            'totalIncome'  => round(array_sum($income), 2),
            'totalExpense' => round(array_sum($expense), 2),
        ];
    }

    private function buildWeeklyIncomeExpense(Carbon $now): array
    {
        $startDate = $now->copy()->subDays(6)->toDateString();
        $endDate   = $now->toDateString();

        $salesByDay = SpotSale::where('status', 'approved')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->selectRaw('DATE(created_at) as d, SUM(total) as s')
            ->groupBy('d')
            ->pluck('s', 'd');

        $fundsByDay = FundDistribution::where('status', 'delivered')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->selectRaw('DATE(created_at) as d, SUM(amount) as s')
            ->groupBy('d')
            ->pluck('s', 'd');

        $expensesByDay = Expense::where('status', 'posted')
            ->whereRaw('DATE(COALESCE(expense_date, created_at)) BETWEEN ? AND ?', [$startDate, $endDate])
            ->selectRaw('DATE(COALESCE(expense_date, created_at)) as d, SUM(total_amount) as s')
            ->groupBy('d')
            ->pluck('s', 'd');

        $labels  = [];
        $income  = [];
        $expense = [];
        for ($i = 6; $i >= 0; $i--) {
            $dt       = $now->copy()->subDays($i);
            $key      = $dt->toDateString();
            $labels[] = $dt->format('D');
            $income[] = round((float) ($salesByDay[$key] ?? 0), 2);
            $expense[] = round((float) ($fundsByDay[$key] ?? 0) + (float) ($expensesByDay[$key] ?? 0), 2);
        }

        return [
            'labels'       => $labels,
            'income'       => $income,
            'expense'      => $expense,
            'totalIncome'  => round(array_sum($income), 2),
            'totalExpense' => round(array_sum($expense), 2),
        ];
    }

    private function buildDailyIncomeExpense(string $today): array
    {
        $labels  = ['12AM-6AM', '6AM-12PM', '12PM-6PM', '6PM-12AM'];
        $income  = [0.0, 0.0, 0.0, 0.0];
        $expense = [0.0, 0.0, 0.0, 0.0];

        $salesByHour = SpotSale::where('status', 'approved')
            ->whereDate('created_at', $today)
            ->selectRaw('HOUR(created_at) as h, SUM(total) as s')
            ->groupBy('h')
            ->pluck('s', 'h');

        foreach ($salesByHour as $h => $val) {
            $bucket = min(3, intdiv((int) $h, 6));
            $income[$bucket] += (float) $val;
        }

        $fundsByHour = FundDistribution::where('status', 'delivered')
            ->whereDate('created_at', $today)
            ->selectRaw('HOUR(created_at) as h, SUM(amount) as s')
            ->groupBy('h')
            ->pluck('s', 'h');

        foreach ($fundsByHour as $h => $val) {
            $bucket = min(3, intdiv((int) $h, 6));
            $expense[$bucket] += (float) $val;
        }

        $expensesByHour = Expense::where('status', 'posted')
            ->whereRaw('DATE(COALESCE(expense_date, created_at)) = ?', [$today])
            ->selectRaw('HOUR(created_at) as h, SUM(total_amount) as s')
            ->groupBy('h')
            ->pluck('s', 'h');

        foreach ($expensesByHour as $h => $val) {
            $bucket = min(3, intdiv((int) $h, 6));
            $expense[$bucket] += (float) $val;
        }

        $income  = array_map(fn ($v) => round($v, 2), $income);
        $expense = array_map(fn ($v) => round($v, 2), $expense);

        return [
            'labels'       => $labels,
            'income'       => $income,
            'expense'      => $expense,
            'totalIncome'  => round(array_sum($income), 2),
            'totalExpense' => round(array_sum($expense), 2),
        ];
    }

    private function buildOverallMetrics(string $startDate, string $endDate): array
    {
        $fund = (float) FundDistribution::where('status', 'delivered')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->sum('amount');

        $sales = (float) SpotSale::where('status', 'approved')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->sum('total');

        $expense = (float) Expense::where('status', 'posted')
            ->whereRaw('DATE(COALESCE(expense_date, created_at)) BETWEEN ? AND ?', [$startDate, $endDate])
            ->sum('total_amount');

        $deposited = (float) SaleDeposit::where('status', 'approved')
            ->whereRaw('DATE(COALESCE(deposit_date, created_at)) BETWEEN ? AND ?', [$startDate, $endDate])
            ->sum('amount');

        return [
            round($fund, 2),
            round($sales, 2),
            round($expense, 2),
            round($deposited, 2),
        ];
    }

    private function buildDepositVsSaleCharts(Carbon $now): array
    {
        // 1. This Week (last 7 days)
        $weekStart = $now->copy()->subDays(6)->toDateString();
        $weekEnd   = $now->toDateString();

        $weekDepositsMap = SaleDeposit::where('status', 'approved')
            ->whereRaw('DATE(COALESCE(deposit_date, created_at)) BETWEEN ? AND ?', [$weekStart, $weekEnd])
            ->selectRaw('DATE(COALESCE(deposit_date, created_at)) as d, SUM(amount) as s')
            ->groupBy('d')
            ->pluck('s', 'd');

        $weekSalesMap = SpotSale::where('status', 'approved')
            ->whereDate('created_at', '>=', $weekStart)
            ->whereDate('created_at', '<=', $weekEnd)
            ->selectRaw('DATE(created_at) as d, SUM(total) as s')
            ->groupBy('d')
            ->pluck('s', 'd');

        $weekLabels   = [];
        $weekDeposits = [];
        $weekSales    = [];
        for ($i = 6; $i >= 0; $i--) {
            $dt             = $now->copy()->subDays($i);
            $key            = $dt->toDateString();
            $weekLabels[]   = $dt->format('D');
            $weekDeposits[] = round((float) ($weekDepositsMap[$key] ?? 0), 2);
            $weekSales[]    = round((float) ($weekSalesMap[$key] ?? 0), 2);
        }

        // 2. This Month (weeks 1..5 of current month)
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthEnd   = $now->copy()->endOfMonth()->toDateString();

        $monthDepositsRows = SaleDeposit::where('status', 'approved')
            ->whereRaw('DATE(COALESCE(deposit_date, created_at)) BETWEEN ? AND ?', [$monthStart, $monthEnd])
            ->selectRaw('DAY(COALESCE(deposit_date, created_at)) as day_num, SUM(amount) as s')
            ->groupBy('day_num')
            ->pluck('s', 'day_num');

        $monthSalesRows = SpotSale::where('status', 'approved')
            ->whereDate('created_at', '>=', $monthStart)
            ->whereDate('created_at', '<=', $monthEnd)
            ->selectRaw('DAY(created_at) as day_num, SUM(total) as s')
            ->groupBy('day_num')
            ->pluck('s', 'day_num');

        $daysInMonth   = $now->daysInMonth;
        $weekRanges    = [
            'W1' => [1, 7],
            'W2' => [8, 14],
            'W3' => [15, 21],
            'W4' => [22, min(28, $daysInMonth)],
        ];
        if ($daysInMonth > 28) {
            $weekRanges['W5'] = [29, $daysInMonth];
        }

        $monthLabels   = array_keys($weekRanges);
        $monthDeposits = [];
        $monthSales    = [];
        foreach ($weekRanges as [$startDay, $endDay]) {
            $depSum  = 0.0;
            $saleSum = 0.0;
            for ($d = $startDay; $d <= $endDay; $d++) {
                $depSum  += (float) ($monthDepositsRows[$d] ?? 0);
                $saleSum += (float) ($monthSalesRows[$d] ?? 0);
            }
            $monthDeposits[] = round($depSum, 2);
            $monthSales[]    = round($saleSum, 2);
        }

        // 3. This Year (Jan..Dec)
        $year = $now->year;
        $yearDepositsMap = SaleDeposit::where('status', 'approved')
            ->whereRaw('YEAR(COALESCE(deposit_date, created_at)) = ?', [$year])
            ->selectRaw('MONTH(COALESCE(deposit_date, created_at)) as m, SUM(amount) as s')
            ->groupBy('m')
            ->pluck('s', 'm');

        $yearSalesMap = SpotSale::where('status', 'approved')
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as m, SUM(total) as s')
            ->groupBy('m')
            ->pluck('s', 'm');

        $yearLabels   = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $yearDeposits = [];
        $yearSales    = [];
        for ($m = 1; $m <= 12; $m++) {
            $yearDeposits[] = round((float) ($yearDepositsMap[$m] ?? 0), 2);
            $yearSales[]    = round((float) ($yearSalesMap[$m] ?? 0), 2);
        }

        $charts = [
            'this_week'  => ['purchase' => $weekDeposits,  'sales' => $weekSales,  'labels' => $weekLabels],
            'this_month' => ['purchase' => $monthDeposits, 'sales' => $monthSales, 'labels' => $monthLabels],
            'this_year'  => ['purchase' => $yearDeposits,  'sales' => $yearSales,  'labels' => $yearLabels],
        ];

        $metrics = [
            'this_week'  => ['purchase' => round(array_sum($weekDeposits), 2),  'sales' => round(array_sum($weekSales), 2)],
            'this_month' => ['purchase' => round(array_sum($monthDeposits), 2), 'sales' => round(array_sum($monthSales), 2)],
            'this_year'  => ['purchase' => round(array_sum($yearDeposits), 2),  'sales' => round(array_sum($yearSales), 2)],
        ];

        return [$charts, $metrics];
    }

    private function buildRecentTransactions()
    {
        $items = collect();

        SpotSale::with('user:id,name')->latest('id')->limit(5)->get()->each(function (SpotSale $sale) use ($items) {
            $total = (float) $sale->total;
            $paid  = $sale->status === 'approved' ? $total : 0.0;
            $items->push([
                'sort_at' => $sale->created_at?->timestamp ?? 0,
                'date'    => $sale->created_at?->format('d M Y') ?? '—',
                'type'    => 'Spot Sale',
                'badge'   => 'bg-success-focus text-success-600',
                'mode'    => $sale->user?->name ? ('MR: ' . $sale->user->name) : 'Spot Sale',
                'paid'    => $paid,
                'due'     => max(0.0, $total - $paid),
                'total'   => $total,
            ]);
        });

        SaleDeposit::with('user:id,name')->latest('id')->limit(5)->get()->each(function (SaleDeposit $dep) use ($items) {
            $total = (float) $dep->amount;
            $paid  = $dep->status === 'approved' ? $total : 0.0;
            $date  = $dep->deposit_date ?: $dep->created_at;
            $items->push([
                'sort_at' => $dep->created_at?->timestamp ?? 0,
                'date'    => $date ? Carbon::parse($date)->format('d M Y') : '—',
                'type'    => 'Sale Deposit',
                'badge'   => 'bg-primary-50 text-primary-600',
                'mode'    => ucfirst((string) ($dep->payment_method ?: 'Cash')),
                'paid'    => $paid,
                'due'     => max(0.0, $total - $paid),
                'total'   => $total,
            ]);
        });

        Expense::with('user:id,name')->latest('id')->limit(5)->get()->each(function (Expense $exp) use ($items) {
            $total = (float) $exp->total_amount;
            $paid  = $exp->status === 'posted' ? $total : 0.0;
            $date  = $exp->expense_date ?: $exp->created_at;
            $items->push([
                'sort_at' => $exp->created_at?->timestamp ?? 0,
                'date'    => $date ? Carbon::parse($date)->format('d M Y') : '—',
                'type'    => 'Expense',
                'badge'   => 'bg-warning-focus text-warning-600',
                'mode'    => $exp->name ?: 'Tour Expense',
                'paid'    => $paid,
                'due'     => max(0.0, $total - $paid),
                'total'   => $total,
            ]);
        });

        FundDistribution::with('user:id,name')->latest('id')->limit(5)->get()->each(function (FundDistribution $dist) use ($items) {
            $total = (float) $dist->amount;
            $paid  = $dist->status === 'delivered' ? $total : 0.0;
            $items->push([
                'sort_at' => $dist->created_at?->timestamp ?? 0,
                'date'    => $dist->created_at?->format('d M Y') ?? '—',
                'type'    => 'Fund Disbursed',
                'badge'   => 'bg-lilac-100 text-lilac-600',
                'mode'    => $dist->user?->name ? ('MR: ' . $dist->user->name) : 'Transfer',
                'paid'    => $paid,
                'due'     => max(0.0, $total - $paid),
                'total'   => $total,
            ]);
        });

        return $items->sortByDesc('sort_at')->take(8)->values();
    }
}
