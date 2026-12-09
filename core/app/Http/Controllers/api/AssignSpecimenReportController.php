<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\backend\AssignSpecimen;
use App\Models\backend\MarketingRepresentative;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AssignSpecimenReportController extends Controller
{
    /**
     * Provide quarter-based specimen visit report and KPI metrics for the authenticated MR.
     */
    public function report(Request $request)
    {
        $request->validate([
            /** Reporting period preset (defaults to current_quarter). */
            'period'     => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            /** Year filter for q1-q4 or all_quarters (e.g. 2026). */
            'year'       => ['nullable', 'integer', 'min:2020', 'max:2030'],
            /** Custom range start date (YYYY-MM-DD, used when period=custom). */
            'start_date' => ['nullable', 'date'],
            /** Custom range end date (YYYY-MM-DD, used when period=custom). */
            'end_date'   => ['nullable', 'date'],
            /** Filter by target type. */
            'type'       => ['nullable', 'string', 'in:all,teacher,library'],
            /** Filter by visit mode (with specimen product or visit only). */
            'visit_type' => ['nullable', 'string', 'in:all,specimen,visit_only'],
        ]);

        $userId = auth()->id();
        $mr = MarketingRepresentative::where('user_id', $userId)->first();

        $filters = $this->resolveFilters($request, $userId);

        // 1. Calculate Quarter-Based Summary Metrics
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

        // Inner aggregation per (year, quarter)
        $quarterAgg = $this->buildBaseQuery($filters, $userId)
            ->selectRaw("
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
                DB::raw('YEAR(COALESCE(asp.visit_date, DATE(asp.created_at)))'),
                DB::raw('QUARTER(COALESCE(asp.visit_date, DATE(asp.created_at)))')
            );

        $rollup = DB::query()
            ->fromSub($quarterAgg, 'q')
            ->selectRaw("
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
            ->first();

        $summary = [
            'unique_teacher_visits' => (int) ($rollup?->unique_teacher_visits ?? 0),
            'unique_library_visits' => (int) ($rollup?->unique_library_visits ?? 0),
            'total_unique_visits'   => (int) ($rollup?->total_unique_visits ?? 0),
            'raw_teacher_visits'    => (int) ($rollup?->raw_teacher_visits ?? 0),
            'raw_library_visits'    => (int) ($rollup?->raw_library_visits ?? 0),
            'specimen_raw_visits'   => (int) ($rollup?->specimen_raw_visits ?? 0),
            'visit_only_raw_visits' => (int) ($rollup?->visit_only_raw_visits ?? 0),
            'total_raw_visits'      => (int) ($rollup?->total_raw_visits ?? 0),
            'total_books_given'     => (int) ($rollup?->total_books_given ?? 0),
            'active_quarters'       => (int) ($rollup?->active_quarters ?? 0),
        ];

        // 2. Fetch Target Breakdown (Teachers and/or Libraries)
        $teacherRows = $filters['type'] !== 'library'
            ? $this->fetchTargetBreakdown($filters, $userId, 'teacher')
            : collect();

        $libraryRows = $filters['type'] !== 'teacher'
            ? $this->fetchTargetBreakdown($filters, $userId, 'library')
            : collect();

        $items = $teacherRows->concat($libraryRows)->sort(function ($a, $b) {
            return [(int) $b->unique_visits, (int) $b->raw_visits, (string) $b->last_visit_at]
                <=> [(int) $a->unique_visits, (int) $a->raw_visits, (string) $a->last_visit_at];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Specimen visit report fetched successfully.',
            'filters' => [
                'period'       => $filters['period'],
                'year'         => $filters['year'],
                'period_label' => $filters['period_label'],
                'start_date'   => $filters['start_date'],
                'end_date'     => $filters['end_date'],
                'type'         => $filters['type'],
                'visit_type'   => $filters['visit_type'],
                'status'       => $filters['status'],
            ],
            'mr'      => [
                'id'          => $userId,
                'name'        => auth()->user()?->name,
                'employee_id' => $mr?->employee_id,
            ],
            'summary' => $summary,
            'data'    => $items,
        ], 200);
    }

    /**
     * Resolve filter parameters.
     */
    private function resolveFilters(Request $request, int $userId): array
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
                $rawStart = trim((string) ($request->input('start_date') ?: $request->input('from_date') ?: ''));
                $rawEnd   = trim((string) ($request->input('end_date') ?: $request->input('to_date') ?: ''));
                if ($rawStart === '' || $rawEnd === '') {
                    throw new \InvalidArgumentException('Missing date range.');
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

        $type      = in_array($request->input('type'), ['teacher', 'library'], true) ? $request->input('type') : 'all';
        $visitType = in_array($request->input('visit_type'), ['specimen', 'visit_only'], true) ? $request->input('visit_type') : 'all';
        // Specimen assignments are directly auto-approved upon creation; pending/cancel statuses are no longer used.
        // $status = in_array($request->input('status'), ['pending', 'approved', 'cancel', 'all'], true) ? $request->input('status') : 'approved';
        $status = 'approved';

        return [
            'period'       => $period,
            'year'         => $year,
            'start_date'   => $start->toDateString(),
            'end_date'     => $end->toDateString(),
            'period_label' => $periodLabel,
            'type'         => $type,
            'visit_type'   => $visitType,
            'status'       => $status,
        ];
    }

    /**
     * Build base query from assign_specimens.
     */
    private function buildBaseQuery(array $filters, int $userId)
    {
        $itemsSumSub = DB::table('assign_specimen_items')
            ->select('assign_specimen_id', DB::raw('SUM(quantity) AS total_qty'))
            ->groupBy('assign_specimen_id');

        $query = DB::table('assign_specimens as asp')
            ->leftJoinSub($itemsSumSub, 'asi_sum', 'asi_sum.assign_specimen_id', '=', 'asp.id')
            ->where('asp.user_id', $userId)
            ->whereBetween(
                DB::raw('COALESCE(asp.visit_date, DATE(asp.created_at))'),
                [$filters['start_date'], $filters['end_date']]
            );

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
     * Fetch breakdown list for a given target type.
     */
    private function fetchTargetBreakdown(array $filters, int $userId, string $targetType)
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

        $q = $this->buildBaseQuery($filters, $userId)->whereNotNull($fkCol);

        if ($isTeacher) {
            return $q->leftJoin('teachers as t', 't.id', '=', 'asp.teacher_id')
                ->leftJoin('institutions as inst', 'inst.id', '=', 't.institution_id')
                ->selectRaw("
                    'teacher' AS target_type,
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
                'library' AS target_type,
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
