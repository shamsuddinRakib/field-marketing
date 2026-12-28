<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\AssignSpecimen;
use App\Models\backend\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AssignSpecimenReportController extends Controller
{
    /**
     * Display the Specimen Visit Report main index page.
     */
    public function index()
    {
        $now            = Carbon::now();
        $currentYear    = $now->year;
        $currentQuarter = $now->quarter;
        $years          = range(max(2024, $currentYear - 3), $currentYear + 1);
        rsort($years);

        // Fetch all active Marketing Representatives for the filter dropdown
        $mrs = DB::table('marketing_representatives as mr')
            ->join('users as u', 'u.id', '=', 'mr.user_id')
            ->whereNull('mr.deleted_at')
            ->select('u.id', 'u.name', 'mr.employee_id')
            ->orderBy('u.name')
            ->get();

        return view('backend.modules.reports.specimen_visits.index', compact(
            'currentYear',
            'currentQuarter',
            'years',
            'mrs'
        ));
    }

    /**
     * AJAX DataTable data provider with 2-level Quarter-Based Unique Aggregation.
     */
    public function listAjax(Request $request)
    {
        $filters = $this->resolveReportFilters($request);

        $uniqueTeacherExpr = $filters['type'] === 'library'
            ? '0 AS unique_teacher_q'
            : 'COUNT(DISTINCT asp.teacher_id) AS unique_teacher_q';

        $uniqueLibraryExpr = $filters['type'] === 'teacher'
            ? '0 AS unique_library_q'
            : 'COUNT(DISTINCT asp.library_id) AS unique_library_q';

        $rawTeacherExpr = $filters['type'] === 'library'
            ? '0 AS raw_teacher_q'
            : 'SUM(CASE WHEN asp.teacher_id IS NOT NULL THEN 1 ELSE 0 END) AS raw_teacher_q';

        $rawLibraryExpr = $filters['type'] === 'teacher'
            ? '0 AS raw_library_q'
            : 'SUM(CASE WHEN asp.library_id IS NOT NULL THEN 1 ELSE 0 END) AS raw_library_q';

        // 1. Inner grouping per (MR, calendar year, calendar quarter)
        // Prevents the same Teacher/Library visited multiple times within the same 3-month quarter
        // from inflating the unique count, while automatically recognizing visits in subsequent quarters.
        $quarterAgg = $this->buildReportBaseQuery($filters)
            ->selectRaw("
                asp.user_id,
                YEAR(COALESCE(asp.visit_date, DATE(asp.created_at))) AS visit_year,
                QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at))) AS visit_quarter,
                {$uniqueTeacherExpr},
                {$uniqueLibraryExpr},
                {$rawTeacherExpr},
                {$rawLibraryExpr},
                SUM(CASE WHEN asp.visit_type = 'visit_only' THEN 0 ELSE 1 END) AS specimen_raw_q,
                SUM(CASE WHEN asp.visit_type = 'visit_only' THEN 1 ELSE 0 END) AS visit_only_raw_q,
                COUNT(*) AS raw_total_q,
                COALESCE(SUM(asi_sum.total_qty), 0) AS total_books_q
            ")
            ->groupBy(
                'asp.user_id',
                DB::raw('YEAR(COALESCE(asp.visit_date, DATE(asp.created_at)))'),
                DB::raw('QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at)))')
            );

        // Subquery to get latest marketing representative employee_id
        $mrSub = DB::table('marketing_representatives as mr1')
            ->join(
                DB::raw('(SELECT user_id, MAX(id) AS latest_id FROM marketing_representatives WHERE deleted_at IS NULL GROUP BY user_id) as mr2'),
                'mr1.id',
                '=',
                'mr2.latest_id'
            )
            ->select('mr1.user_id', 'mr1.employee_id');

        // 2. Outer query: rollup across all active quarters for each MR
        $records = DB::query()
            ->fromSub($quarterAgg, 'q')
            ->leftJoin('users as u', 'u.id', '=', 'q.user_id')
            ->leftJoinSub($mrSub, 'mr', 'mr.user_id', '=', 'q.user_id')
            ->selectRaw("
                q.user_id,
                COALESCE(u.name, CONCAT('User #', q.user_id)) AS mr_name,
                MAX(u.phone) AS mr_phone,
                MAX(mr.employee_id) AS employee_id,
                SUM(q.unique_teacher_q) AS unique_teacher_visits,
                SUM(q.unique_library_q) AS unique_library_visits,
                SUM(q.unique_teacher_q + q.unique_library_q) AS total_unique_visits,
                SUM(q.raw_teacher_q) AS raw_teacher_visits,
                SUM(q.raw_library_q) AS raw_library_visits,
                SUM(q.specimen_raw_q) AS specimen_raw_visits,
                SUM(q.visit_only_raw_q) AS visit_only_raw_visits,
                SUM(q.raw_total_q) AS total_raw_visits,
                SUM(q.total_books_q) AS total_books_given,
                COUNT(*) AS active_quarters
            ")
            ->groupBy('q.user_id', 'u.name')
            ->orderByDesc('total_unique_visits')
            ->orderByDesc('total_raw_visits')
            ->orderBy('mr_name')
            ->get();

        $filterQuery = [
            'period'     => $filters['period'],
            'year'       => $filters['year'],
            'start_date' => $filters['start_date'],
            'end_date'   => $filters['end_date'],
            'type'       => $filters['type'],
            'visit_type' => $filters['visit_type'],
            'status'     => $filters['status'],
        ];

        $rows    = [];
        $summary = [
            'total_mrs'              => $records->count(),
            'unique_teacher_visits'  => 0,
            'unique_library_visits'  => 0,
            'total_unique_visits'    => 0,
            'total_raw_visits'       => 0,
            'total_specimen_raw'     => 0,
            'total_visit_only_raw'   => 0,
            'total_books_given'      => 0,
        ];

        foreach ($records as $r) {
            $uniqueTeacher   = (int) $r->unique_teacher_visits;
            $uniqueLibrary   = (int) $r->unique_library_visits;
            $totalUnique     = (int) $r->total_unique_visits;
            $totalRaw        = (int) $r->total_raw_visits;
            $specimenRaw     = (int) $r->specimen_raw_visits;
            $visitOnlyRaw    = (int) $r->visit_only_raw_visits;
            $totalBooks      = (int) $r->total_books_given;

            $summary['unique_teacher_visits'] += $uniqueTeacher;
            $summary['unique_library_visits'] += $uniqueLibrary;
            $summary['total_unique_visits']   += $totalUnique;
            $summary['total_raw_visits']      += $totalRaw;
            $summary['total_specimen_raw']    += $specimenRaw;
            $summary['total_visit_only_raw']  += $visitOnlyRaw;
            $summary['total_books_given']     += $totalBooks;

            $rows[] = [
                'user_id'               => (int) $r->user_id,
                'mr_name'               => $r->mr_name,
                'mr_phone'              => $r->mr_phone ?? '—',
                'employee_id'           => $r->employee_id ?? '—',
                'unique_teacher_visits' => $uniqueTeacher,
                'unique_library_visits' => $uniqueLibrary,
                'total_unique_visits'   => $totalUnique,
                'raw_teacher_visits'    => (int) $r->raw_teacher_visits,
                'raw_library_visits'    => (int) $r->raw_library_visits,
                'specimen_raw_visits'   => $specimenRaw,
                'visit_only_raw_visits' => $visitOnlyRaw,
                'total_raw_visits'      => $totalRaw,
                'total_books_given'     => $totalBooks,
                'active_quarters'       => (int) $r->active_quarters,
                'details_url'           => route('report.specimen-visits.details', ['user' => (int) $r->user_id]) . '?' . http_build_query($filterQuery),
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

        $teacherRows = $filters['type'] !== 'library'
            ? $this->fetchVisitTargetBreakdown($filters, $userId, 'teacher')
            : collect();

        $libraryRows = $filters['type'] !== 'teacher'
            ? $this->fetchVisitTargetBreakdown($filters, $userId, 'library')
            : collect();

        $items = $teacherRows->concat($libraryRows)->sort(function ($a, $b) {
            return [(int) $b->unique_visits, (int) $b->raw_visits, (string) $b->last_visit_at]
                <=> [(int) $a->unique_visits, (int) $a->raw_visits, (string) $a->last_visit_at];
        })->values();

        $totals = [
            'unique_teachers'  => (int) $teacherRows->sum('unique_visits'),
            'unique_libraries' => (int) $libraryRows->sum('unique_visits'),
            'total_unique'     => (int) $items->sum('unique_visits'),
            'total_raw'        => (int) $items->sum('raw_visits'),
            'total_books'      => (int) $items->sum('books_given'),
        ];

        return view('backend.modules.reports.specimen_visits.details_modal', [
            'user'    => $userRecord,
            'mr'      => $mr,
            'filters' => $filters,
            'items'   => $items,
            'totals'  => $totals,
        ]);
    }

    /**
     * Resolve and validate all filter inputs.
     */
    public function resolveReportFilters(Request $request): array
    {
        $allowedPeriods = ['current_quarter', 'last_quarter', 'q1', 'q2', 'q3', 'q4', 'all_quarters', 'custom'];
        $period         = in_array($request->input('period'), $allowedPeriods, true)
            ? $request->input('period')
            : 'current_quarter';

        $nowYear = Carbon::now()->year;
        $year    = (int) $request->input('year', $nowYear);
        $year    = max(2020, min($nowYear + 2, $year));

        if ($period === 'current_quarter') {
            $now         = Carbon::now();
            $start       = $now->copy()->firstOfQuarter()->startOfDay();
            $end         = $now->copy()->lastOfQuarter()->endOfDay();
            $periodLabel = "{$now->year} Q{$now->quarter} (Current Quarter)";
        } elseif ($period === 'last_quarter') {
            $prev        = Carbon::now()->firstOfQuarter()->subDay();
            $start       = $prev->copy()->firstOfQuarter()->startOfDay();
            $end         = $prev->copy()->lastOfQuarter()->endOfDay();
            $periodLabel = "{$prev->year} Q{$prev->quarter} (Last Quarter)";
        } elseif (in_array($period, ['q1', 'q2', 'q3', 'q4'], true)) {
            $qNum        = (int) substr($period, 1);
            $startMonth  = ($qNum - 1) * 3 + 1;
            $start       = Carbon::create($year, $startMonth, 1)->startOfDay();
            $end         = $start->copy()->lastOfQuarter()->endOfDay();
            $periodLabel = "{$year} Q{$qNum}";
        } elseif ($period === 'all_quarters') {
            $start       = Carbon::create($year, 1, 1)->startOfDay();
            $end         = Carbon::create($year, 12, 31)->endOfDay();
            $periodLabel = "{$year} (All Quarters)";
        } else {
            try {
                $rawStart = trim((string) $request->input('start_date', ''));
                $rawEnd   = trim((string) $request->input('end_date', ''));
                if ($rawStart === '' || $rawEnd === '') {
                    throw new \InvalidArgumentException('Missing custom date range.');
                }
                $start = Carbon::parse($rawStart)->startOfDay();
                $end   = Carbon::parse($rawEnd)->endOfDay();
                if ($start->gt($end)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }
                $periodLabel = $start->format('d M Y') . ' – ' . $end->format('d M Y');
            } catch (\Throwable $e) {
                $now         = Carbon::now();
                $period      = 'current_quarter';
                $start       = $now->copy()->firstOfQuarter()->startOfDay();
                $end         = $now->copy()->lastOfQuarter()->endOfDay();
                $periodLabel = "{$now->year} Q{$now->quarter} (Current Quarter)";
            }
        }

        $userId = (int) $request->input('user_id', 0);
        $userId = $userId > 0 ? $userId : null;

        $type      = in_array($request->input('type'), ['teacher', 'library'], true) ? $request->input('type') : 'all';
        $visitType = in_array($request->input('visit_type'), ['specimen', 'visit_only'], true) ? $request->input('visit_type') : 'all';
        // Pending and cancel statuses are commented out since all assign specimens are directly auto-approved
        // $status = in_array($request->input('status'), ['pending', 'approved', 'cancel', 'all'], true) ? $request->input('status') : 'approved';
        $status = 'approved';

        return [
            'period'       => $period,
            'year'         => $year,
            'start_date'   => $start->toDateString(),
            'end_date'     => $end->toDateString(),
            'start_at'     => $start->toDateTimeString(),
            'end_at'       => $end->toDateTimeString(),
            'period_label' => $periodLabel,
            'user_id'      => $userId,
            'type'         => $type,
            'visit_type'   => $visitType,
            'status'       => $status,
        ];
    }

    /**
     * Build base query from assign_specimens with date fallback & joins.
     */
    public function buildReportBaseQuery(array $filters, ?int $forceUserId = null)
    {
        // Join with subquery of assign_specimen_items to sum quantities per assign record
        $itemsSumSub = DB::table('assign_specimen_items')
            ->select('assign_specimen_id', DB::raw('SUM(quantity) AS total_qty'))
            ->groupBy('assign_specimen_id');

        $query = DB::table('assign_specimens as asp')
            ->leftJoinSub($itemsSumSub, 'asi_sum', 'asi_sum.assign_specimen_id', '=', 'asp.id')
            ->whereBetween(
                DB::raw('COALESCE(asp.visit_date, DATE(asp.created_at))'),
                [$filters['start_date'], $filters['end_date']]
            );

        $targetUserId = $forceUserId ?? $filters['user_id'];
        if ($targetUserId) {
            $query->where('asp.user_id', $targetUserId);
        }

        if ($filters['type'] === 'teacher') {
            $query->whereNotNull('asp.teacher_id');
        } elseif ($filters['type'] === 'library') {
            $query->whereNotNull('asp.library_id');
        } else {
            $query->where(function ($q) {
                $q->whereNotNull('asp.teacher_id')->orWhereNotNull('asp.library_id');
            });
        }

        if (($filters['visit_type'] ?? 'all') === AssignSpecimen::VISIT_TYPE_VISIT_ONLY) {
            $query->where('asp.visit_type', AssignSpecimen::VISIT_TYPE_VISIT_ONLY);
        } elseif (($filters['visit_type'] ?? 'all') === AssignSpecimen::VISIT_TYPE_SPECIMEN) {
            $query->where(function ($vq) {
                $vq->where('asp.visit_type', AssignSpecimen::VISIT_TYPE_SPECIMEN)
                    ->orWhereNull('asp.visit_type');
            });
        }

        // Filter exclusively by approved (pending and cancel status filters commented out)
        // if ($filters['status'] === 'all') {
        //     // all
        // } elseif (in_array($filters['status'], ['pending', 'approved', 'cancel'], true)) {
        //     $query->where('asp.status', $filters['status']);
        // } else {
        //     $query->where('asp.status', 'approved');
        // }
        $query->where('asp.status', 'approved');

        return $query;
    }

    /**
     * Fetch breakdown per specific Teacher or Library for the details modal.
     */
    public function fetchVisitTargetBreakdown(array $filters, int $userId, string $targetType)
    {
        $isTeacher = $targetType === 'teacher';
        $fkCol     = $isTeacher ? 'asp.teacher_id' : 'asp.library_id';

        $aggCols = "
            COUNT(*) AS raw_visits,
            COUNT(DISTINCT CONCAT(YEAR(COALESCE(asp.visit_date, DATE(asp.created_at))), '-Q', QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at))))) AS unique_visits,
            SUM(CASE WHEN asp.visit_type = 'visit_only' THEN 0 ELSE 1 END) AS specimen_raw_visits,
            SUM(CASE WHEN asp.visit_type = 'visit_only' THEN 1 ELSE 0 END) AS visit_only_raw_visits,
            SUM(CASE WHEN asp.status = 'approved' THEN 1 ELSE 0 END) AS approved_raw_visits,
            0 AS pending_raw_visits,
            COALESCE(SUM(asi_sum.total_qty), 0) AS books_given,
            GROUP_CONCAT(DISTINCT CONCAT(YEAR(COALESCE(asp.visit_date, DATE(asp.created_at))), ' Q', QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at)))) ORDER BY YEAR(COALESCE(asp.visit_date, DATE(asp.created_at))), QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at))) SEPARATOR ', ') AS quarters_visited,
            MAX(COALESCE(asp.visit_date, DATE(asp.created_at))) AS last_visit_at,
            MAX(asp.latitude) AS latitude,
            MAX(asp.longitude) AS longitude
        ";

        $q = $this->buildReportBaseQuery($filters, $userId)->whereNotNull($fkCol);

        if ($isTeacher) {
            return $q->leftJoin('teachers as t', 't.id', '=', 'asp.teacher_id')
                ->leftJoin('institutions as inst', 'inst.id', '=', 't.institution_id')
                ->selectRaw("
                    'teacher' AS visit_type,
                    asp.teacher_id AS target_id,
                    COALESCE(t.teacher_name, CONCAT('Teacher #', asp.teacher_id)) AS target_name,
                    NULL AS owner_name,
                    inst.institution_name AS extra_info,
                    t.phone AS phone,
                    {$aggCols}
                ")
                ->groupBy('asp.teacher_id', 't.teacher_name', 't.phone', 'inst.institution_name')
                ->get();
        }

        return $q->leftJoin('libraries as l', 'l.id', '=', 'asp.library_id')
            ->selectRaw("
                'library' AS visit_type,
                asp.library_id AS target_id,
                COALESCE(l.library_name, CONCAT('Library #', asp.library_id)) AS target_name,
                l.owner_name AS owner_name,
                l.address AS extra_info,
                l.phone AS phone,
                {$aggCols}
            ")
            ->groupBy('asp.library_id', 'l.library_name', 'l.owner_name', 'l.phone', 'l.address')
            ->get();
    }
}
