<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FieldMarketingReportController extends Controller
{
    /**
     * Display the Field Marketing Reports Hub (card-based navigation).
     */
    public function index()
    {
        return view('backend.modules.reports.field_marketing.index');
    }

    /**
     * Display the Monthly Expense Report page.
     */
    public function monthly()
    {
        $now          = Carbon::now();
        $currentMonth = $now->month;
        $currentYear  = $now->year;
        $years        = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        $mrs = $this->fetchActiveMrs();

        return view('backend.modules.reports.field_marketing.monthly', compact(
            'currentMonth',
            'currentYear',
            'years',
            'mrs'
        ));
    }

    /**
     * AJAX JSON provider for Monthly Report (D.A, H.R, Total D.A, T.A, M.A, TOB, O.Exp, Total).
     */
    public function monthlyAjax(Request $request)
    {
        $data = $request->validate([
            'month'   => ['nullable', 'integer', 'between:1,12'],
            'year'    => ['nullable', 'integer', 'between:2020,2100'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        [$month, $year, $startDate, $endDate, $monthLabel] = $this->resolveMonthRange($data);
        $filterUserId = !empty($data['user_id']) ? (int) $data['user_id'] : null;

        $categoryMap = $this->resolveExpenseCategoryMap();
        $expenseAgg  = $this->fetchMonthlyExpenseAgg($startDate, $endDate, $categoryMap, $filterUserId);
        $mrs         = $this->fetchMrDirectory($filterUserId);

        $rows = [];
        $totals = [
            'da'       => 0.0,
            'hr'       => 0.0,
            'total_da' => 0.0,
            'ta'       => 0.0,
            'ma'       => 0.0,
            'tob'      => 0.0,
            'o_exp'    => 0.0,
            'total'    => 0.0,
        ];

        $sl = 1;
        foreach ($mrs as $mr) {
            $uid = (int) $mr->user_id;
            $exp = $expenseAgg->get($uid);

            $da      = round((float) ($exp->da_amt ?? 0), 2);
            $hr      = round((float) ($exp->hr_amt ?? 0), 2);
            $totalDa = round($da + $hr, 2);
            $ta      = round((float) ($exp->ta_amt ?? 0), 2);
            $ma      = round((float) ($exp->ma_amt ?? 0), 2);
            $tob     = round((float) ($exp->tob_amt ?? 0), 2);
            $oExp    = round((float) ($exp->o_exp_amt ?? 0), 2);
            $total   = round($totalDa + $ta + $ma + $tob + $oExp, 2);

            $totals['da']       = round($totals['da'] + $da, 2);
            $totals['hr']       = round($totals['hr'] + $hr, 2);
            $totals['total_da'] = round($totals['total_da'] + $totalDa, 2);
            $totals['ta']       = round($totals['ta'] + $ta, 2);
            $totals['ma']       = round($totals['ma'] + $ma, 2);
            $totals['tob']      = round($totals['tob'] + $tob, 2);
            $totals['o_exp']    = round($totals['o_exp'] + $oExp, 2);
            $totals['total']    = round($totals['total'] + $total, 2);

            $rows[] = [
                'sl'          => $sl++,
                'user_id'     => $uid,
                'employee_id' => $mr->employee_id,
                'mr_name'     => $mr->mr_name,
                'designation' => $mr->designation_name ?? '—',
                'da'          => $da,
                'hr'          => $hr,
                'total_da'    => $totalDa,
                'ta'          => $ta,
                'ma'          => $ma,
                'tob'         => $tob,
                'o_exp'       => $oExp,
                'total'       => $total,
            ];
        }

        return response()->json([
            'month'       => $month,
            'year'        => $year,
            'month_label' => $monthLabel,
            'start_date'  => $startDate,
            'end_date'    => $endDate,
            'rows'        => $rows,
            'totals'      => $totals,
        ]);
    }

    /**
     * Display the Quarterly Team Performance Report page.
     */
    public function quarterly()
    {
        $now            = Carbon::now();
        $currentQuarter = $now->quarter;
        $currentYear    = $now->year;
        $years          = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        return view('backend.modules.reports.field_marketing.quarterly', compact(
            'currentQuarter',
            'currentYear',
            'years'
        ));
    }

    /**
     * AJAX JSON provider for Quarterly Team Performance (Present vs Previous Quarter).
     */
    public function quarterlyAjax(Request $request)
    {
        $data = $request->validate([
            'period'     => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            'quarter'    => ['nullable', 'integer', 'between:1,4'],
            'year'       => ['nullable', 'integer', 'between:2020,2100'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
            'user_id'    => ['nullable', 'integer', 'exists:users,id'],
        ]);

        [$curStart, $curEnd, $curLabel, $prevStart, $prevEnd, $prevLabel] =
            $this->resolveComparisonPeriodPair($data);

        $filterUserId = !empty($data['user_id']) ? (int) $data['user_id'] : null;

        $current  = $this->fetchQuarterMetrics($curStart, $curEnd, $filterUserId);
        $previous = $this->fetchQuarterMetrics($prevStart, $prevEnd, $filterUserId);

        $rows = [
            $this->buildComparisonRow('school_college', 'SCHOOL - COLLEGE', $current['school_college'], $previous['school_college']),
            $this->buildComparisonRow('coaching_batch', 'COACHING - BATCH', $current['coaching_batch'], $previous['coaching_batch']),
            $this->buildComparisonRow('teachers', 'TEACHERS', $current['teachers'], $previous['teachers']),
            $this->buildComparisonRow('cpv', 'COST PER VISIT (AVERAGE)', $current['cpv'], $previous['cpv'], true),
            $this->buildComparisonRow('cptv', "COST PER TEACHER'S VISIT", $current['cptv'], $previous['cptv'], true),
        ];

        return response()->json([
            'current_label'    => $curLabel,
            'previous_label'   => $prevLabel,
            'current_metrics'  => $current,
            'previous_metrics' => $previous,
            'rows'             => $rows,
        ]);
    }

    /**
     * Display the Quarterly Cost report page (3-month breakdown of Salary, Expenses & Specimen Copy).
     */
    public function quarterlyCost()
    {
        $now            = Carbon::now();
        $currentQuarter = $now->quarter;
        $currentYear    = $now->year;
        $years          = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        return view('backend.modules.reports.field_marketing.quarterly_cost', compact(
            'currentQuarter',
            'currentYear',
            'years'
        ));
    }

    /**
     * AJAX JSON provider for Quarterly Cost (Salary + Expense Categories + Specimen Copy per month).
     */
    public function quarterlyCostAjax(Request $request)
    {
        $data = $request->validate([
            'period'     => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            'year'       => ['nullable', 'integer', 'between:2020,2100'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
            'salary'     => ['nullable', 'numeric', 'min:0'],
            'user_id'    => ['nullable', 'integer', 'exists:users,id'],
        ]);

        [$startDate, $endDate, $periodLabel] = $this->resolvePeriodRange($data);
        $periodType    = $data['period'] ?? 'current_quarter';
        $startCarbon   = Carbon::parse($startDate)->startOfMonth();
        $endMonthStart = Carbon::parse($endDate)->startOfMonth();

        if ($periodType === 'all_quarters' || $periodType === 'custom') {
            $quarterLabel = strtoupper($periodLabel);
        } else {
            $quarterNumber = $startCarbon->quarter;
            $quarterYear   = $startCarbon->year;
            $quarterLabel  = "QUARTER-{$quarterNumber} ({$quarterYear})";
        }

        $filterUserId = !empty($data['user_id']) ? (int) $data['user_id'] : null;
        $monthlySalary = round((float) ($data['salary'] ?? 0), 2);

        $expenseRows = DB::table('expenses as e')
            ->join('expense_items as ei', 'ei.expense_id', '=', 'e.id')
            ->leftJoin('expense_categories as ec', 'ec.id', '=', 'ei.expense_category_id')
            ->where('e.status', 'posted')
            ->whereBetween('e.expense_date', [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('e.user_id', $filterUserId))
            ->selectRaw("
                YEAR(e.expense_date) AS yr,
                MONTH(e.expense_date) AS mo,
                LOWER(COALESCE(ec.name, '')) AS cat_name,
                COALESCE(SUM(ei.amount), 0) AS total_amt
            ")
            ->groupBy(DB::raw('YEAR(e.expense_date)'), DB::raw('MONTH(e.expense_date)'), DB::raw("LOWER(COALESCE(ec.name, ''))"))
            ->get();

        // Specimen copy cost from book_requests + book_request_items (only request_type = 'specimen', status = 'received')
        $specimenRows = DB::table('book_requests as br')
            ->join('book_request_items as bri', 'bri.book_request_id', '=', 'br.id')
            ->join('products as p', 'p.id', '=', 'bri.product_id')
            ->leftJoin('marketing_representatives as mr', 'mr.id', '=', 'br.marketing_representative_id')
            ->whereNull('br.deleted_at')
            ->whereNull('bri.deleted_at')
            ->whereNull('p.deleted_at')
            ->where('br.request_type', 'specimen')
            ->where('br.status', 'received')
            ->whereBetween(DB::raw('COALESCE(br.request_date, DATE(br.created_at))'), [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('mr.user_id', $filterUserId))
            ->selectRaw("
                YEAR(COALESCE(br.request_date, DATE(br.created_at))) AS yr,
                MONTH(COALESCE(br.request_date, DATE(br.created_at))) AS mo,
                COALESCE(SUM(bri.quantity * COALESCE(p.price, 0)), 0) AS specimen_amt
            ")
            ->groupBy(
                DB::raw('YEAR(COALESCE(br.request_date, DATE(br.created_at)))'),
                DB::raw('MONTH(COALESCE(br.request_date, DATE(br.created_at)))')
            )
            ->get()
            ->keyBy(fn($r) => sprintf('%04d-%02d', $r->yr, $r->mo));

        $specimenStatusTotals = DB::table('book_requests as br')
            ->join('book_request_items as bri', 'bri.book_request_id', '=', 'br.id')
            ->join('products as p', 'p.id', '=', 'bri.product_id')
            ->leftJoin('marketing_representatives as mr', 'mr.id', '=', 'br.marketing_representative_id')
            ->whereNull('br.deleted_at')
            ->whereNull('bri.deleted_at')
            ->whereNull('p.deleted_at')
            ->where('br.request_type', 'specimen')
            ->whereBetween(DB::raw('COALESCE(br.request_date, DATE(br.created_at))'), [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('mr.user_id', $filterUserId))
            ->selectRaw("
                LOWER(COALESCE(br.status, '')) AS st,
                COALESCE(SUM(bri.quantity), 0) AS total_qty,
                COALESCE(SUM(bri.quantity * COALESCE(p.price, 0)), 0) AS total_amt
            ")
            ->groupBy(DB::raw("LOWER(COALESCE(br.status, ''))"))
            ->get()
            ->keyBy('st');

        $specimenPendingTotal   = round((float) ($specimenStatusTotals->get('pending')->total_amt ?? 0), 2);
        $specimenPendingQty     = (int) ($specimenStatusTotals->get('pending')->total_qty ?? 0);
        $specimenApprovedTotal  = round((float) ($specimenStatusTotals->get('approved')->total_amt ?? 0), 2);
        $specimenApprovedQty    = (int) ($specimenStatusTotals->get('approved')->total_qty ?? 0);
        $specimenReceivedQty    = (int) ($specimenStatusTotals->get('received')->total_qty ?? 0);
        $specimenRejectedTotal  = round((float) ($specimenStatusTotals->get('rejected')->total_amt ?? 0), 2);
        $specimenRejectedQty    = (int) ($specimenStatusTotals->get('rejected')->total_qty ?? 0);
        $specimenRequestedTotal = round((float) $specimenStatusTotals->sum('total_amt'), 2);
        $specimenRequestedQty   = (int) $specimenStatusTotals->sum('total_qty');

        $months       = [];
        $sumSalary    = 0.0;
        $sumExpenses  = 0.0;
        $sumSpecimen  = 0.0;
        $sumGrand     = 0.0;

        for ($mCursor = $startCarbon->copy(); $mCursor->lte($endMonthStart); $mCursor->addMonthNoOverflow()) {
            $mCarbon  = $mCursor->copy();
            $monthKey = $mCarbon->format('Y-m');

            $cats = [
                'ta'         => 0.0,
                'da'         => 0.0,
                'house_rent' => 0.0,
                'ma'         => 0.0,
                'others'     => 0.0,
                'tob'        => 0.0,
            ];

            foreach ($expenseRows as $row) {
                if (sprintf('%04d-%02d', $row->yr, $row->mo) !== $monthKey) {
                    continue;
                }
                $amt  = (float) $row->total_amt;
                $name = $row->cat_name;

                if (str_contains($name, 'transport') || str_contains($name, '(ta)')) {
                    $cats['ta'] += $amt;
                } elseif (str_contains($name, 'daily') || str_contains($name, '(da)')) {
                    $cats['da'] += $amt;
                } elseif (str_contains($name, 'house rent')) {
                    $cats['house_rent'] += $amt;
                } elseif (str_contains($name, 'mobile')) {
                    $cats['ma'] += $amt;
                } elseif (str_contains($name, 'tob') || str_contains($name, 'trainee')) {
                    $cats['tob'] += $amt;
                } else {
                    // Includes Other, Hotel Allowance (H.A), and any additional categories
                    $cats['others'] += $amt;
                }
            }

            foreach ($cats as $k => $v) {
                $cats[$k] = round($v, 2);
            }

            $expenseSubtotal = round(array_sum($cats), 2);
            $specimenCopy    = round((float) ($specimenRows->get($monthKey)->specimen_amt ?? 0), 2);
            $grandTotal      = round($monthlySalary + $expenseSubtotal + $specimenCopy, 2);

            $sumSalary   = round($sumSalary + $monthlySalary, 2);
            $sumExpenses = round($sumExpenses + $expenseSubtotal, 2);
            $sumSpecimen = round($sumSpecimen + $specimenCopy, 2);
            $sumGrand    = round($sumGrand + $grandTotal, 2);

            $months[] = [
                'month_key'     => $monthKey,
                'month_name'    => strtoupper($mCarbon->format('F')),
                'salary'        => $monthlySalary,
                'expenses'      => array_merge($cats, ['subtotal' => $expenseSubtotal]),
                'specimen_copy' => $specimenCopy,
                'grand_total'   => $grandTotal,
            ];
        }

        return response()->json([
            'quarter_label' => $quarterLabel,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'months'        => $months,
            'summary'       => [
                'salary_total'             => $sumSalary,
                'expense_total'            => $sumExpenses,
                'specimen_total'           => $sumSpecimen,
                'specimen_received_qty'    => $specimenReceivedQty,
                'specimen_requested_total' => $specimenRequestedTotal,
                'specimen_requested_qty'   => $specimenRequestedQty,
                'specimen_approved_total'  => $specimenApprovedTotal,
                'specimen_approved_qty'    => $specimenApprovedQty,
                'specimen_pending_total'   => $specimenPendingTotal,
                'specimen_pending_qty'     => $specimenPendingQty,
                'specimen_rejected_total'  => $specimenRejectedTotal,
                'specimen_rejected_qty'    => $specimenRejectedQty,
                'grand_total'              => $sumGrand,
            ],
        ]);
    }

    /**
     * Display the Marketing Representatives Performance List page.
     */
    public function mrPerformance()
    {
        $now            = Carbon::now();
        $currentQuarter = $now->quarter;
        $currentYear    = $now->year;
        $years          = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        return view('backend.modules.reports.field_marketing.mr_performance', compact(
            'currentQuarter',
            'currentYear',
            'years'
        ));
    }

    /**
     * AJAX JSON provider for MR Performance List.
     */
    public function mrPerformanceAjax(Request $request)
    {
        $data = $request->validate([
            'period'     => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            'year'       => ['nullable', 'integer', 'between:2020,2100'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
            'user_id'    => ['nullable', 'integer', 'exists:users,id'],
        ]);

        [$startDate, $endDate, $periodLabel] = $this->resolvePeriodRange($data);
        $filterUserId = !empty($data['user_id']) ? (int) $data['user_id'] : null;

        $perf = $this->buildMrPerformanceDataset($startDate, $endDate, $filterUserId);

        return response()->json([
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'period_label' => $periodLabel,
            'summary'      => $perf['summary'],
            'rows'         => $perf['rows'],
        ]);
    }

    /**
     * Display the MR Performance Leaderboard page.
     */
    public function mrPerformanceLeaderboard()
    {
        $now            = Carbon::now();
        $currentQuarter = $now->quarter;
        $currentYear    = $now->year;
        $years          = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        return view('backend.modules.reports.field_marketing.mr_performance_leaderboard', compact(
            'currentQuarter',
            'currentYear',
            'years'
        ));
    }

    /**
     * AJAX JSON provider for MR Performance Leaderboard (shares API leaderboard logic).
     */
    public function mrPerformanceLeaderboardAjax(Request $request)
    {
        $apiResponse = app(\App\Http\Controllers\api\MrPerformanceLeaderboardController::class)->index($request);
        $payload = $apiResponse->getData(true);

        return response()->json($payload['data'] ?? []);
    }

    /**
     * Display the Category Wise Average Visiting Performance page.
     */
    public function categoryAverage()
    {
        $now            = Carbon::now();
        $currentQuarter = $now->quarter;
        $currentYear    = $now->year;
        $years          = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        return view('backend.modules.reports.field_marketing.category_average', compact(
            'currentQuarter',
            'currentYear',
            'years'
        ));
    }

    /**
     * AJAX JSON provider for Category Wise Average Visiting Performance (Top to Low + Top 10 Avg).
     */
    public function categoryAverageAjax(Request $request)
    {
        $data = $request->validate([
            'period'       => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            'year'         => ['nullable', 'integer', 'between:2020,2100'],
            'start_date'   => ['nullable', 'date'],
            'end_date'     => ['nullable', 'date', 'after_or_equal:start_date'],
            'categories'   => ['nullable', 'array'],
            'categories.*' => ['string', 'in:school,college,coaching,batch,teacher'],
        ]);

        [$startDate, $endDate, $periodLabel] = $this->resolvePeriodRange($data);
        $selectedCategories = !empty($data['categories'])
            ? array_values(array_unique($data['categories']))
            : ['school', 'college'];

        $perf = $this->buildMrPerformanceDataset($startDate, $endDate);
        $rankedRows = $this->rankBySelectedCategories($perf['rows'], $selectedCategories);

        $top10Slice = array_slice($rankedRows, 0, 10);
        $top10Sum   = array_sum(array_column($top10Slice, 'visit_count'));
        $top10Avg   = count($top10Slice) > 0 ? round($top10Sum / count($top10Slice), 2) : 0.0;
        $totalSum   = array_sum(array_column($rankedRows, 'visit_count'));

        $labelMap = [
            'school'   => 'SCHOOL',
            'college'  => 'COLLEGE',
            'coaching' => 'COACHING',
            'batch'    => 'BATCH',
            'teacher'  => 'TEACHER',
        ];
        $categoryLabel = implode(' - ', array_map(fn($c) => $labelMap[$c] ?? strtoupper($c), $selectedCategories));

        return response()->json([
            'start_date'          => $startDate,
            'end_date'            => $endDate,
            'period_label'        => $periodLabel,
            'selected_categories' => $selectedCategories,
            'category_label'      => $categoryLabel,
            'top10_average'       => $top10Avg,
            'total_visits'        => $totalSum,
            'total_mrs'           => count($rankedRows),
            'top_mr'              => $rankedRows[0] ?? null,
            'rows'                => $rankedRows,
        ]);
    }

    /**
     * Display the Average Cost Per Visit (Low to High) page.
     */
    public function averageCpv()
    {
        $now            = Carbon::now();
        $currentQuarter = $now->quarter;
        $currentYear    = $now->year;
        $years          = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        return view('backend.modules.reports.field_marketing.average_cpv', compact(
            'currentQuarter',
            'currentYear',
            'years'
        ));
    }

    /**
     * AJAX JSON provider for Average Cost Per Visit (Low to High + 1st 10 Avg).
     */
    public function averageCpvAjax(Request $request)
    {
        $data = $request->validate([
            'period'     => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            'year'       => ['nullable', 'integer', 'between:2020,2100'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        [$startDate, $endDate, $periodLabel] = $this->resolvePeriodRange($data);
        $perf       = $this->buildMrPerformanceDataset($startDate, $endDate);
        $rankedRows = $this->rankByLowestCpv($perf['rows']);

        $activeRows = array_values(array_filter($rankedRows, fn($r) => $r['cpv'] > 0));
        $first10    = array_slice($activeRows, 0, 10);
        $first10Avg = count($first10) > 0
            ? round(array_sum(array_column($first10, 'cpv')) / count($first10), 2)
            : 0.0;

        return response()->json([
            'start_date'       => $startDate,
            'end_date'         => $endDate,
            'period_label'     => $periodLabel,
            'first10_avg_cpv'  => $first10Avg,
            'overall_team_cpv' => $perf['summary']['avg_cpv'] ?? 0.0,
            'total_mrs'        => count($rankedRows),
            'active_cpv_mrs'   => count($activeRows),
            'lowest_mr'        => $activeRows[0] ?? null,
            'rows'             => $rankedRows,
        ]);
    }

    /**
     * Display the Division-Wise Representatives Performance page.
     */
    public function divisionPerformance()
    {
        $now            = Carbon::now();
        $currentQuarter = $now->quarter;
        $currentYear    = $now->year;
        $years          = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        $divisions = DB::table('divisions')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return view('backend.modules.reports.field_marketing.division_performance', compact(
            'currentQuarter',
            'currentYear',
            'years',
            'divisions'
        ));
    }

    /**
     * AJAX JSON provider for Division-Wise Representatives Performance (Previous vs This Quarter).
     */
    public function divisionPerformanceAjax(Request $request)
    {
        $data = $request->validate([
            'period'      => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            'quarter'     => ['nullable', 'integer', 'between:1,4'],
            'year'        => ['nullable', 'integer', 'between:2020,2100'],
            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'user_id'     => ['nullable', 'integer', 'exists:users,id'],
        ]);

        [$curStart, $curEnd, $curLabel, $prevStart, $prevEnd, $prevLabel] =
            $this->resolveComparisonPeriodPair($data);

        $filterDivisionId = !empty($data['division_id']) ? (int) $data['division_id'] : null;
        $filterUserId     = !empty($data['user_id']) ? (int) $data['user_id'] : null;

        // Reuse MR Performance dataset builder for both quarters
        $prevPerf = $this->buildMrPerformanceDataset($prevStart, $prevEnd, $filterUserId);
        $curPerf  = $this->buildMrPerformanceDataset($curStart, $curEnd, $filterUserId);

        $mrs      = $this->fetchMrDirectory($filterUserId);
        $sections = $this->buildDivisionSections($mrs, $prevPerf['rows'], $curPerf['rows'], $filterDivisionId);

        $totalMrs     = 0;
        $curTeachers  = 0;
        $prevTeachers = 0;
        foreach ($sections as $sec) {
            $totalMrs     += count($sec['rows']);
            $curTeachers  += $sec['cur_totals']['teacher'];
            $prevTeachers += $sec['prev_totals']['teacher'];
        }

        return response()->json([
            'current_label'  => $curLabel,
            'previous_label' => $prevLabel,
            'summary'        => [
                'total_divisions' => count($sections),
                'total_mrs'       => $totalMrs,
                'cur_teachers'    => $curTeachers,
                'prev_teachers'   => $prevTeachers,
            ],
            'divisions' => $sections,
        ]);
    }

    /**
     * Resolve month, year, start/end dates and formatted month label.
     */
    private function resolveMonthRange(array $data): array
    {
        $now   = Carbon::now();
        $month = (int) ($data['month'] ?? $now->month);
        $year  = (int) ($data['year'] ?? $now->year);

        $date = Carbon::createFromDate($year, $month, 1);

        return [
            $month,
            $year,
            $date->copy()->startOfMonth()->toDateString(),
            $date->copy()->endOfMonth()->toDateString(),
            $date->format('F Y'),
        ];
    }

    /**
     * Map expense_categories dynamically to D.A, H.R, T.A, M.A, TOB;
     * every other category automatically falls into O.Exp.
     */
    private function resolveExpenseCategoryMap(): array
    {
        $categories = DB::table('expense_categories')
            ->select('id', 'name', 'slug')
            ->get();

        $map = [
            'da'  => [],
            'hr'  => [],
            'ta'  => [],
            'ma'  => [],
            'tob' => [],
        ];

        foreach ($categories as $cat) {
            $slug = strtolower(trim((string) ($cat->slug ?? '')));
            $name = strtolower(trim((string) ($cat->name ?? '')));
            $id   = (int) $cat->id;

            if (str_contains($slug, 'daily-allowance') || str_contains($name, 'daily allowance') || $slug === 'da') {
                $map['da'][] = $id;
            } elseif (str_contains($slug, 'house-rent') || str_contains($name, 'house rent') || $slug === 'hr') {
                $map['hr'][] = $id;
            } elseif (str_contains($slug, 'transport-allowance') || str_contains($name, 'transport allowance') || $slug === 'ta') {
                $map['ta'][] = $id;
            } elseif (str_contains($slug, 'mobile-allowance') || str_contains($name, 'mobile allowance') || $slug === 'ma') {
                $map['ma'][] = $id;
            } elseif (str_contains($slug, 'tob') || str_contains($name, 'trainee marketing officer')) {
                $map['tob'][] = $id;
            }
        }

        return $map;
    }

    /**
     * Aggregate posted expense items by MR user_id for the selected month.
     */
    private function fetchMonthlyExpenseAgg(string $startDate, string $endDate, array $catMap, ?int $filterUserId)
    {
        $daIds  = $this->toSqlIdList($catMap['da']);
        $hrIds  = $this->toSqlIdList($catMap['hr']);
        $taIds  = $this->toSqlIdList($catMap['ta']);
        $maIds  = $this->toSqlIdList($catMap['ma']);
        $tobIds = $this->toSqlIdList($catMap['tob']);

        $allKnownIds = array_values(array_unique(array_merge(
            $catMap['da'],
            $catMap['hr'],
            $catMap['ta'],
            $catMap['ma'],
            $catMap['tob']
        )));
        $knownList = $this->toSqlIdList($allKnownIds);

        return DB::table('expenses as e')
            ->join('expense_items as ei', 'ei.expense_id', '=', 'e.id')
            ->where('e.status', 'posted')
            ->whereBetween('e.expense_date', [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('e.user_id', $filterUserId))
            ->selectRaw("
                e.user_id,
                COALESCE(SUM(CASE WHEN ei.expense_category_id IN ({$daIds}) THEN ei.amount ELSE 0 END), 0) as da_amt,
                COALESCE(SUM(CASE WHEN ei.expense_category_id IN ({$hrIds}) THEN ei.amount ELSE 0 END), 0) as hr_amt,
                COALESCE(SUM(CASE WHEN ei.expense_category_id IN ({$taIds}) THEN ei.amount ELSE 0 END), 0) as ta_amt,
                COALESCE(SUM(CASE WHEN ei.expense_category_id IN ({$maIds}) THEN ei.amount ELSE 0 END), 0) as ma_amt,
                COALESCE(SUM(CASE WHEN ei.expense_category_id IN ({$tobIds}) THEN ei.amount ELSE 0 END), 0) as tob_amt,
                COALESCE(SUM(CASE WHEN ei.expense_category_id NOT IN ({$knownList}) OR ei.expense_category_id IS NULL THEN ei.amount ELSE 0 END), 0) as o_exp_amt
            ")
            ->groupBy('e.user_id')
            ->get()
            ->keyBy('user_id');
    }

    /**
     * Fetch active Marketing Representatives with designation for report rows.
     */
    private function fetchMrDirectory(?int $filterUserId = null)
    {
        return DB::table('marketing_representatives as mr')
            ->join('users as u', 'u.id', '=', 'mr.user_id')
            ->leftJoin('mr_designations as d', 'd.id', '=', 'mr.mr_designation_id')
            ->leftJoin('divisions as div', 'div.id', '=', 'mr.division_id')
            ->whereNull('mr.deleted_at')
            ->when($filterUserId, fn($q) => $q->where('mr.user_id', $filterUserId))
            ->select([
                'mr.user_id',
                'mr.employee_id',
                'mr.division_id',
                'div.name as division_name',
                'u.name as mr_name',
                'd.designation_name',
            ])
            ->orderByRaw('CAST(NULLIF(mr.employee_id, "") AS UNSIGNED) ASC')
            ->orderBy('u.name')
            ->get();
    }

    /**
     * Group MRs by division and build Previous vs This Quarter comparison sections.
     */
    private function buildDivisionSections($mrs, array $prevRows, array $curRows, ?int $filterDivisionId): array
    {
        $prevByUser = collect($prevRows)->keyBy('user_id');
        $curByUser  = collect($curRows)->keyBy('user_id');

        $grouped = [];
        foreach ($mrs as $mr) {
            $divId = (int) ($mr->division_id ?? 0);
            if ($filterDivisionId && $divId !== $filterDivisionId) {
                continue;
            }

            $divName = $mr->division_name ? strtoupper($mr->division_name) . ' DIVISION' : 'UNASSIGNED DIVISION';
            if (!isset($grouped[$divId])) {
                $grouped[$divId] = [
                    'division_id'   => $divId,
                    'division_name' => $divName,
                    'rows'          => [],
                    'prev_totals'   => ['school_college' => 0, 'coaching_batch' => 0, 'teacher' => 0],
                    'cur_totals'    => ['school_college' => 0, 'coaching_batch' => 0, 'teacher' => 0],
                ];
            }

            $uid  = (int) $mr->user_id;
            $prev = $prevByUser->get($uid, []);
            $cur  = $curByUser->get($uid, []);

            $pSc = (int) ($prev['school'] ?? 0) + (int) ($prev['college'] ?? 0);
            $pCb = (int) ($prev['coaching'] ?? 0) + (int) ($prev['batch'] ?? 0);
            $pT  = (int) ($prev['unique_teacher'] ?? 0);

            $cSc = (int) ($cur['school'] ?? 0) + (int) ($cur['college'] ?? 0);
            $cCb = (int) ($cur['coaching'] ?? 0) + (int) ($cur['batch'] ?? 0);
            $cT  = (int) ($cur['unique_teacher'] ?? 0);

            $grouped[$divId]['prev_totals']['school_college'] += $pSc;
            $grouped[$divId]['prev_totals']['coaching_batch'] += $pCb;
            $grouped[$divId]['prev_totals']['teacher']        += $pT;

            $grouped[$divId]['cur_totals']['school_college']  += $cSc;
            $grouped[$divId]['cur_totals']['coaching_batch']  += $cCb;
            $grouped[$divId]['cur_totals']['teacher']         += $cT;

            $grouped[$divId]['rows'][] = [
                'user_id'     => $uid,
                'employee_id' => $mr->employee_id,
                'mr_name'     => $mr->mr_name,
                'prev'        => [
                    'school_college' => $pSc,
                    'coaching_batch' => $pCb,
                    'teacher'        => $pT,
                    'cpv'            => (float) ($prev['cpv'] ?? 0),
                    'cptv'           => (float) ($prev['cptv'] ?? 0),
                ],
                'cur'         => [
                    'school_college' => $cSc,
                    'coaching_batch' => $cCb,
                    'teacher'        => $cT,
                    'cpv'            => (float) ($cur['cpv'] ?? 0),
                    'cptv'           => (float) ($cur['cptv'] ?? 0),
                ],
            ];
        }

        foreach ($grouped as &$sec) {
            $sec['progress'] = [
                'school_college' => $this->calcPctProgress($sec['cur_totals']['school_college'], $sec['prev_totals']['school_college']),
                'coaching_batch' => $this->calcPctProgress($sec['cur_totals']['coaching_batch'], $sec['prev_totals']['coaching_batch']),
                'teacher'        => $this->calcPctProgress($sec['cur_totals']['teacher'], $sec['prev_totals']['teacher']),
            ];
        }
        unset($sec);

        usort($grouped, fn($a, $b) => strcmp($a['division_name'], $b['division_name']));

        return array_values($grouped);
    }

    /**
     * Calculate percentage change and direction for division progress row.
     */
    private function calcPctProgress(float $current, float $previous): array
    {
        if ($previous > 0) {
            $pct = round((($current - $previous) / $previous) * 100);
        } elseif ($current > 0) {
            $pct = 100;
        } else {
            $pct = 0;
        }

        return [
            'pct'       => abs($pct),
            'direction' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat'),
        ];
    }

    /**
     * Resolve current and previous comparison date ranges from period filter.
     */
    private function resolveComparisonPeriodPair(array $data): array
    {
        $now    = Carbon::now();
        $period = $data['period'] ?? null;
        $year   = (int) ($data['year'] ?? $now->year);

        if (!$period && !empty($data['quarter'])) {
            $period = 'q' . (int) $data['quarter'];
        }
        $period = $period ?: 'current_quarter';

        if ($period === 'custom' && !empty($data['start_date']) && !empty($data['end_date'])) {
            $curS = Carbon::parse($data['start_date']);
            $curE = Carbon::parse($data['end_date']);
            $days = $curS->diffInDays($curE) + 1;
            $prevE = $curS->copy()->subDay();
            $prevS = $prevE->copy()->subDays($days - 1);

            return [
                $curS->toDateString(),
                $curE->toDateString(),
                $curS->toDateString() . ' to ' . $curE->toDateString(),
                $prevS->toDateString(),
                $prevE->toDateString(),
                $prevS->toDateString() . ' to ' . $prevE->toDateString(),
            ];
        }

        if ($period === 'all_quarters') {
            $curDt  = Carbon::createFromDate($year, 1, 1);
            $prevDt = Carbon::createFromDate($year - 1, 1, 1);
            return [
                $curDt->copy()->startOfYear()->toDateString(),
                $curDt->copy()->endOfYear()->toDateString(),
                "Full Year ({$year})",
                $prevDt->copy()->startOfYear()->toDateString(),
                $prevDt->copy()->endOfYear()->toDateString(),
                'Full Year (' . ($year - 1) . ')',
            ];
        }

        if ($period === 'last_quarter') {
            $prev = $now->copy()->subMonthsNoOverflow(3);
            $q    = $prev->quarter;
            $y    = $prev->year;
        } elseif (in_array($period, ['q1', 'q2', 'q3', 'q4'], true)) {
            $q = (int) substr($period, 1);
            $y = $year;
        } else {
            $q = $now->quarter;
            $y = $now->year;
        }

        [, , $curStart, $curEnd, $curLabel, , , $prevStart, $prevEnd, $prevLabel] =
            $this->resolveQuarterPair(['quarter' => $q, 'year' => $y]);

        return [$curStart, $curEnd, $curLabel, $prevStart, $prevEnd, $prevLabel];
    }

    /**
     * Fetch active MRs for filter dropdown.
     */
    private function fetchActiveMrs()
    {
        return DB::table('marketing_representatives as mr')
            ->join('users as u', 'u.id', '=', 'mr.user_id')
            ->whereNull('mr.deleted_at')
            ->select('u.id', 'u.name', 'mr.employee_id')
            ->orderBy('u.name')
            ->get();
    }

    /**
     * Resolve present quarter and previous quarter date ranges and labels.
     */
    private function resolveQuarterPair(array $data): array
    {
        $now = Carbon::now();
        $q   = (int) ($data['quarter'] ?? $now->quarter);
        $y   = (int) ($data['year'] ?? $now->year);

        $curStartMonth = (($q - 1) * 3) + 1;
        $curDate       = Carbon::createFromDate($y, $curStartMonth, 1);
        $prevDate      = $curDate->copy()->subMonthsNoOverflow(3);

        return [
            $q,
            $y,
            $curDate->copy()->startOfQuarter()->toDateString(),
            $curDate->copy()->endOfQuarter()->toDateString(),
            "QUARTER-{$q} ({$y})",
            $prevDate->quarter,
            $prevDate->year,
            $prevDate->copy()->startOfQuarter()->toDateString(),
            $prevDate->copy()->endOfQuarter()->toDateString(),
            "QUARTER-{$prevDate->quarter} ({$prevDate->year})",
        ];
    }

    /**
     * Fetch quarter-based unique counts (excluding Library) and CPV/CPTV metrics.
     */
    private function fetchQuarterMetrics(string $startDate, string $endDate, ?int $filterUserId): array
    {
        $visitStats = DB::table('assign_specimens as asp')
            ->leftJoin('teachers as t', 't.id', '=', 'asp.teacher_id')
            ->whereNotNull('asp.teacher_id')
            ->whereBetween(DB::raw('COALESCE(asp.visit_date, DATE(asp.created_at))'), [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('asp.user_id', $filterUserId))
            ->selectRaw("
                COUNT(DISTINCT CASE
                    WHEN LOWER(COALESCE(asp.assign_inst_type, '')) IN ('school', 'college')
                    THEN COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id))
                END) AS school_college,
                COUNT(DISTINCT CASE
                    WHEN LOWER(COALESCE(asp.assign_inst_type, '')) IN ('coaching', 'batch')
                    THEN COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id))
                END) AS coaching_batch,
                COUNT(DISTINCT COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id))) AS unique_institutions,
                COUNT(DISTINCT asp.teacher_id) AS teachers
            ")
            ->first();

        $totalExpense = (float) DB::table('expenses')
            ->where('status', 'posted')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('user_id', $filterUserId))
            ->sum('total_amount');

        $schoolCollege      = (int) ($visitStats->school_college ?? 0);
        $coachingBatch      = (int) ($visitStats->coaching_batch ?? 0);
        $uniqueInstitutions = (int) ($visitStats->unique_institutions ?? 0);
        $teachers           = (int) ($visitStats->teachers ?? 0);
        $instTotal          = $schoolCollege + $coachingBatch;

        // $cpv  = $teachers > 0 ? round($totalExpense / $teachers, 2) : 0.0;
        $cpv  = $uniqueInstitutions > 0 ? round($totalExpense / $uniqueInstitutions, 2) : 0.0;
        $cptv = $teachers > 0 ? round($totalExpense / $teachers, 2) : 0.0;

        return [
            'school_college'      => $schoolCollege,
            'coaching_batch'      => $coachingBatch,
            'unique_institutions' => $uniqueInstitutions,
            'teachers'            => $teachers,
            'total_expense'  => round($totalExpense, 2),
            'cpv'            => $cpv,
            'cptv'           => $cptv,
        ];
    }

    /**
     * Build a single Present vs Previous Quarter comparison row.
     */
    private function buildComparisonRow(string $key, string $label, float $current, float $previous, bool $isCurrency = false): array
    {
        $diff = round($current - $previous, 2);
        if ($previous > 0) {
            $pct = round((($current - $previous) / $previous) * 100, 2);
        } elseif ($current > 0) {
            $pct = 100.0;
        } else {
            $pct = 0.0;
        }

        $direction = $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'flat');

        return [
            'key'         => $key,
            'particular'  => $label,
            'current'     => $current,
            'previous'    => $previous,
            'diff'        => $diff,
            'pct_change'  => $pct,
            'direction'   => $direction,
            'is_currency' => $isCurrency,
        ];
    }

    /**
     * Resolve flexible period (current_quarter, last_quarter, q1-q4, all_quarters, custom) to date range.
     */
    public function resolvePeriodRange(array $data): array
    {
        $now    = Carbon::now();
        $period = $data['period'] ?? 'current_quarter';
        $year   = (int) ($data['year'] ?? $now->year);

        if ($period === 'custom' && !empty($data['start_date']) && !empty($data['end_date'])) {
            $s = Carbon::parse($data['start_date'])->toDateString();
            $e = Carbon::parse($data['end_date'])->toDateString();
            return [$s, $e, "{$s} to {$e}"];
        }

        if ($period === 'last_quarter') {
            $prev = $now->copy()->subMonthsNoOverflow(3);
            return [
                $prev->copy()->startOfQuarter()->toDateString(),
                $prev->copy()->endOfQuarter()->toDateString(),
                "Q{$prev->quarter} ({$prev->year})",
            ];
        }

        if (in_array($period, ['q1', 'q2', 'q3', 'q4'], true)) {
            $qNum       = (int) substr($period, 1);
            $startMonth = (($qNum - 1) * 3) + 1;
            $dt         = Carbon::createFromDate($year, $startMonth, 1);
            return [
                $dt->copy()->startOfQuarter()->toDateString(),
                $dt->copy()->endOfQuarter()->toDateString(),
                "Q{$qNum} ({$year})",
            ];
        }

        if ($period === 'all_quarters') {
            $dt = Carbon::createFromDate($year, 1, 1);
            return [
                $dt->copy()->startOfYear()->toDateString(),
                $dt->copy()->endOfYear()->toDateString(),
                "Full Year ({$year})",
            ];
        }

        return [
            $now->copy()->startOfQuarter()->toDateString(),
            $now->copy()->endOfQuarter()->toDateString(),
            "Q{$now->quarter} ({$now->year})",
        ];
    }

    /**
     * Build quarter-aggregated MR performance dataset (excluding Library) for Steps 3, 4 & 5.
     */
    public function buildMrPerformanceDataset(string $startDate, string $endDate, ?int $filterUserId = null): array
    {
        $quarterAgg = DB::table('assign_specimens as asp')
            ->leftJoin('teachers as t', 't.id', '=', 'asp.teacher_id')
            ->whereNotNull('asp.teacher_id')
            ->whereBetween(DB::raw('COALESCE(asp.visit_date, DATE(asp.created_at))'), [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('asp.user_id', $filterUserId))
            ->selectRaw("
                asp.user_id,
                YEAR(COALESCE(asp.visit_date, DATE(asp.created_at))) AS visit_year,
                QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at))) AS visit_quarter,
                COUNT(DISTINCT CASE WHEN LOWER(COALESCE(asp.assign_inst_type, '')) = 'school'
                    THEN COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id)) END) AS school_q,
                COUNT(DISTINCT CASE WHEN LOWER(COALESCE(asp.assign_inst_type, '')) = 'college'
                    THEN COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id)) END) AS college_q,
                COUNT(DISTINCT CASE WHEN LOWER(COALESCE(asp.assign_inst_type, '')) = 'coaching'
                    THEN COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id)) END) AS coaching_q,
                COUNT(DISTINCT CASE WHEN LOWER(COALESCE(asp.assign_inst_type, '')) = 'batch'
                    THEN COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id)) END) AS batch_q,
                COUNT(DISTINCT COALESCE(CAST(t.institution_id AS CHAR), CONCAT('t_', asp.teacher_id))) AS unique_institution_q,
                COUNT(DISTINCT asp.teacher_id) AS unique_teacher_q,
                COUNT(*) AS raw_teacher_q
            ")
            ->groupBy(
                'asp.user_id',
                DB::raw('YEAR(COALESCE(asp.visit_date, DATE(asp.created_at)))'),
                DB::raw('QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at)))')
            );

        $visitStats = DB::query()
            ->fromSub($quarterAgg, 'q')
            ->selectRaw('
                q.user_id,
                SUM(q.school_q) AS school_visits,
                SUM(q.college_q) AS college_visits,
                SUM(q.coaching_q) AS coaching_visits,
                SUM(q.batch_q) AS batch_visits,
                SUM(q.unique_institution_q) AS unique_institutions,
                SUM(q.unique_teacher_q) AS unique_teachers,
                SUM(q.raw_teacher_q) AS raw_teachers
            ')
            ->groupBy('q.user_id')
            ->get()
            ->keyBy('user_id');

        $expenseByUser = DB::table('expenses')
            ->where('status', 'posted')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('user_id', $filterUserId))
            ->select('user_id', DB::raw('COALESCE(SUM(total_amount), 0) AS total_expense'))
            ->groupBy('user_id')
            ->pluck('total_expense', 'user_id');

        $mrs = $this->fetchMrDirectory($filterUserId);

        $rows = [];
        $sumSchool        = 0;
        $sumCollege       = 0;
        $sumCoaching          = 0;
        $sumBatch             = 0;
        $sumUniqueInstitution = 0;
        $sumUniqueTeacher     = 0;
        $sumRawTeacher    = 0;
        $sumExpense       = 0.0;

        $sl = 1;
        foreach ($mrs as $mr) {
            $uid   = (int) $mr->user_id;
            $stat  = $visitStats->get($uid);

            $school        = (int) ($stat->school_visits ?? 0);
            $college       = (int) ($stat->college_visits ?? 0);
            $coaching          = (int) ($stat->coaching_visits ?? 0);
            $batch             = (int) ($stat->batch_visits ?? 0);
            $uniqueInstitution = (int) ($stat->unique_institutions ?? 0);
            $uniqueTeacher     = (int) ($stat->unique_teachers ?? 0);
            $rawTeacher        = (int) ($stat->raw_teachers ?? 0);
            $expense           = round((float) ($expenseByUser->get($uid) ?? 0), 2);

            $instTotal = $school + $college + $coaching + $batch;
            // $cpv       = $uniqueTeacher > 0 ? round($expense / $uniqueTeacher, 2) : 0.0;
            $cpv       = $uniqueInstitution > 0 ? round($expense / $uniqueInstitution, 2) : 0.0;
            $cptv      = $uniqueTeacher > 0 ? round($expense / $uniqueTeacher, 2) : 0.0;

            $sumSchool            += $school;
            $sumCollege           += $college;
            $sumCoaching          += $coaching;
            $sumBatch             += $batch;
            $sumUniqueInstitution += $uniqueInstitution;
            $sumUniqueTeacher     += $uniqueTeacher;
            $sumRawTeacher    += $rawTeacher;
            $sumExpense       = round($sumExpense + $expense, 2);

            $rows[] = [
                'sl'             => $sl++,
                'user_id'        => $uid,
                'employee_id'    => $mr->employee_id,
                'mr_name'        => $mr->mr_name,
                'school'         => $school,
                'college'        => $college,
                'coaching'       => $coaching,
                'batch'          => $batch,
                'inst_total'         => $instTotal,
                'unique_institution' => $uniqueInstitution,
                'unique_teacher'     => $uniqueTeacher,
                'raw_teacher'    => $rawTeacher,
                'total_expense'  => $expense,
                'cpv'            => $cpv,
                'cptv'           => $cptv,
                'feedback'       => '',
            ];
        }

        $totalInstitutions = $sumSchool + $sumCollege + $sumCoaching + $sumBatch;

        return [
            'rows'    => $rows,
            'summary' => [
                'total_institutions'    => $totalInstitutions,
                'total_school'          => $sumSchool,
                'total_college'         => $sumCollege,
                'total_coaching'        => $sumCoaching,
                'total_batch'               => $sumBatch,
                'total_unique_institutions' => $sumUniqueInstitution,
                'total_unique_teachers'     => $sumUniqueTeacher,
                'total_raw_teachers'        => $sumRawTeacher,
                'total_expense'             => $sumExpense,
                // 'avg_cpv'               => $sumUniqueTeacher > 0 ? round($sumExpense / $sumUniqueTeacher, 2) : 0.0,
                'avg_cpv'                   => $sumUniqueInstitution > 0 ? round($sumExpense / $sumUniqueInstitution, 2) : 0.0,
                'avg_cptv'                  => $sumUniqueTeacher > 0 ? round($sumExpense / $sumUniqueTeacher, 2) : 0.0,
            ],
        ];
    }

    /**
     * Sum selected categories per MR and sort Top to Low (descending).
     */
    private function rankBySelectedCategories(array $rows, array $categories): array
    {
        $ranked = [];
        foreach ($rows as $row) {
            $count = 0;
            foreach ($categories as $cat) {
                $count += match ($cat) {
                    'school'   => (int) ($row['school'] ?? 0),
                    'college'  => (int) ($row['college'] ?? 0),
                    'coaching' => (int) ($row['coaching'] ?? 0),
                    'batch'    => (int) ($row['batch'] ?? 0),
                    'teacher'  => (int) ($row['unique_teacher'] ?? 0),
                    default    => 0,
                };
            }

            $ranked[] = [
                'user_id'     => $row['user_id'],
                'employee_id' => $row['employee_id'],
                'mr_name'     => $row['mr_name'],
                'visit_count' => $count,
            ];
        }

        usort($ranked, fn($a, $b) => $b['visit_count'] <=> $a['visit_count'] ?: strcmp((string) $a['mr_name'], (string) $b['mr_name']));

        foreach ($ranked as $i => &$item) {
            $item['sl'] = $i + 1;
        }
        unset($item);

        return $ranked;
    }

    /**
     * Rank all MRs Low to High by CPV (active CPV > 0 first, zero CPV at bottom).
     */
    private function rankByLowestCpv(array $rows): array
    {
        $ranked = [];
        foreach ($rows as $row) {
            $ranked[] = [
                'user_id'        => $row['user_id'],
                'employee_id'    => $row['employee_id'],
                'mr_name'        => $row['mr_name'],
                'unique_teacher' => (int) ($row['unique_teacher'] ?? 0),
                'total_expense'  => (float) ($row['total_expense'] ?? 0),
                'cpv'            => (float) ($row['cpv'] ?? 0),
            ];
        }

        usort($ranked, function ($a, $b) {
            $aHas = $a['cpv'] > 0 ? 0 : 1;
            $bHas = $b['cpv'] > 0 ? 0 : 1;
            if ($aHas !== $bHas) {
                return $aHas <=> $bHas;
            }
            if ($a['cpv'] !== $b['cpv']) {
                return $a['cpv'] <=> $b['cpv'];
            }
            return strcmp((string) $a['mr_name'], (string) $b['mr_name']);
        });

        foreach ($ranked as $i => &$item) {
            $item['sl'] = $i + 1;
        }
        unset($item);

        return $ranked;
    }

    /**
     * Safely convert integer IDs into a SQL IN(...) list (fallback -1 when empty).
     */
    private function toSqlIdList(array $ids): string
    {
        $clean = array_values(array_filter(array_map('intval', $ids), fn($v) => $v > 0));
        return !empty($clean) ? implode(',', $clean) : '-1';
    }
}
