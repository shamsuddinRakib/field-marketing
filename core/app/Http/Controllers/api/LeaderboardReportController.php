<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LeaderboardReportResource;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaderboardReportController extends Controller
{
    /**
     * Get Leaderboard Report (Institutions, Libraries, Teachers) for mobile API.
     */
    public function index(Request $request)
    {
        $request->validate([
            'tab'        => ['nullable', 'string', 'in:institutions,libraries,teachers'],
            'type'       => ['nullable', 'string', 'in:all,school,college,coaching,batch,wholesaler,retailer,agent'],
            'period'     => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,this_month,last_month,today,custom,all_time'],
            'year'       => ['nullable', 'integer', 'min:2020', 'max:2035'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date'],
            'sort_by'    => ['nullable', 'string', 'in:visits,specimen,sale'],
            'limit'      => ['nullable'],
            'search'     => ['nullable', 'string', 'max:150'],
            'scope'      => ['nullable', 'string', 'in:all,mine'],
            'user_id'    => ['nullable', 'integer', 'min:1'],
        ]);

        $filters = $this->resolveFilters($request);

        $rows = match ($filters['tab']) {
            'libraries' => $this->getLibraryLeaderboard($filters),
            'teachers'  => $this->getTeacherLeaderboard($filters),
            default     => $this->getInstitutionLeaderboard($filters),
        };

        $highlights = [
            'top_school'  => $this->getInstitutionLeaderboard(array_merge($filters, ['type' => 'school', 'limit' => 1, 'search' => '']))[0] ?? null,
            'top_college' => $this->getInstitutionLeaderboard(array_merge($filters, ['type' => 'college', 'limit' => 1, 'search' => '']))[0] ?? null,
            'top_library' => $this->getLibraryLeaderboard(array_merge($filters, ['type' => 'all', 'limit' => 1, 'search' => '']))[0] ?? null,
            'top_teacher' => $this->getTeacherLeaderboard(array_merge($filters, ['limit' => 1, 'search' => '']))[0] ?? null,
        ];

        $reportData = [
            'tab'          => $filters['tab'],
            'sort_by'      => $filters['sort_by'],
            'period_label' => $filters['period_label'],
            'start_date'   => $filters['start_date'],
            'end_date'     => $filters['end_date'],
            'filters'      => [
                'tab'        => $filters['tab'],
                'type'       => $filters['type'],
                'sort_by'    => $filters['sort_by'],
                'period'     => $filters['period'],
                'limit'      => $filters['limit'] ?? 'all',
                'search'     => $filters['search'],
                'scope'      => $filters['scope'],
                'user_id'    => $filters['user_id'],
                'start_date' => $filters['start_date'],
                'end_date'   => $filters['end_date'],
            ],
            'highlights'   => $highlights,
            'rows'         => $rows,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Leaderboard report fetched successfully.',
            'data'    => new LeaderboardReportResource($reportData),
        ]);
    }

    /**
     * Resolve and normalize request filters.
     */
    protected function resolveFilters(Request $request): array
    {
        $now    = Carbon::now();
        $period = (string) $request->input('period', 'current_quarter');
        $year   = (int) ($request->input('year') ?: $now->year);

        $startDate   = null;
        $endDate     = null;
        $periodLabel = 'All Time';

        switch ($period) {
            case 'current_quarter':
                $startDate   = $now->copy()->firstOfQuarter()->toDateString();
                $endDate     = $now->copy()->lastOfQuarter()->toDateString();
                $periodLabel = "{$now->year} Q{$now->quarter} (Current Quarter)";
                break;

            case 'last_quarter':
                $lastQ       = $now->copy()->subQuarter();
                $startDate   = $lastQ->copy()->firstOfQuarter()->toDateString();
                $endDate     = $lastQ->copy()->lastOfQuarter()->toDateString();
                $periodLabel = "{$lastQ->year} Q{$lastQ->quarter} (Last Quarter)";
                break;

            case 'q1':
            case 'q2':
            case 'q3':
            case 'q4':
                $qNum        = (int) substr($period, 1);
                $qStart      = Carbon::create($year, (($qNum - 1) * 3) + 1, 1);
                $startDate   = $qStart->copy()->startOfQuarter()->toDateString();
                $endDate     = $qStart->copy()->lastOfQuarter()->toDateString();
                $periodLabel = "{$year} Q{$qNum}";
                break;

            case 'this_month':
                $startDate   = $now->copy()->startOfMonth()->toDateString();
                $endDate     = $now->copy()->endOfMonth()->toDateString();
                $periodLabel = $now->format('F Y');
                break;

            case 'last_month':
                $lastM       = $now->copy()->subMonthNoOverflow();
                $startDate   = $lastM->copy()->startOfMonth()->toDateString();
                $endDate     = $lastM->copy()->endOfMonth()->toDateString();
                $periodLabel = $lastM->format('F Y');
                break;

            case 'today':
                $startDate   = $now->toDateString();
                $endDate     = $now->toDateString();
                $periodLabel = 'Today (' . $startDate . ')';
                break;

            case 'custom':
                $startDate   = $request->filled('start_date') ? Carbon::parse($request->input('start_date'))->toDateString() : null;
                $endDate     = $request->filled('end_date') ? Carbon::parse($request->input('end_date'))->toDateString() : null;
                $periodLabel = ($startDate && $endDate) ? "{$startDate} to {$endDate}" : 'Custom Range';
                break;

            case 'all_time':
            default:
                $startDate   = null;
                $endDate     = null;
                $periodLabel = 'All Time';
                break;
        }

        $tab = (string) $request->input('tab', 'institutions');
        if (!in_array($tab, ['institutions', 'libraries', 'teachers'], true)) {
            $tab = 'institutions';
        }

        $sortBy = (string) $request->input('sort_by', 'visits');
        if (!in_array($sortBy, ['visits', 'specimen', 'sale'], true)) {
            $sortBy = 'visits';
        }

        $rawLimit = (string) $request->input('limit', '20');
        $limit    = $rawLimit === 'all' ? null : max(1, min(200, (int) $rawLimit));

        $scope = (string) $request->input('scope', 'all');
        if (!in_array($scope, ['all', 'mine'], true)) {
            $scope = 'all';
        }

        $userId = $scope === 'mine'
            ? (auth('sanctum')->id() ?: auth()->id())
            : ($request->filled('user_id') ? (int) $request->input('user_id') : null);

        return [
            'tab'          => $tab,
            'type'         => strtolower(trim((string) $request->input('type', 'all'))),
            'scope'        => $scope,
            'user_id'      => $userId,
            'sort_by'      => $sortBy,
            'limit'        => $limit,
            'search'       => trim((string) $request->input('search', '')),
            'period'       => $period,
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'period_label' => $periodLabel,
        ];
    }

    /**
     * Query Institution Leaderboard (School, College, Coaching, Batch).
     */
    protected function getInstitutionLeaderboard(array $filters): array
    {
        $itemsSub = $this->specimenItemsSubquery();

        $saleSub = DB::table('spot_sales as ss')
            ->join('teachers as st', 'st.id', '=', 'ss.teacher_id')
            ->where('ss.status', 'approved')
            ->whereNotNull('st.institution_id')
            ->when($filters['user_id'], fn($q) => $q->where('ss.user_id', $filters['user_id']))
            ->when($filters['start_date'] && $filters['end_date'], fn($q) => $q->whereBetween(DB::raw('DATE(ss.created_at)'), [$filters['start_date'], $filters['end_date']]))
            ->select('st.institution_id', DB::raw('COALESCE(SUM(ss.total), 0) as total_sale'))
            ->groupBy('st.institution_id');

        $query = DB::table('assign_specimens as asp')
            ->join('teachers as t', 't.id', '=', 'asp.teacher_id')
            ->join('institutions as inst', 'inst.id', '=', 't.institution_id')
            ->leftJoin('districts as d', 'd.district_id', '=', 'inst.district_id')
            ->leftJoin('upazilas as u', 'u.id', '=', 'inst.upazila_id')
            ->leftJoinSub($itemsSub, 'asi_sum', 'asi_sum.assign_specimen_id', '=', 'asp.id')
            ->leftJoinSub($saleSub, 'sale_sum', 'sale_sum.institution_id', '=', 'inst.id')
            ->whereNotNull('asp.teacher_id')
            ->whereNull('inst.deleted_at')
            ->when($filters['user_id'], fn($q) => $q->where('asp.user_id', $filters['user_id']))
            ->when($filters['start_date'] && $filters['end_date'], fn($q) => $q->whereBetween(DB::raw('COALESCE(asp.visit_date, DATE(asp.created_at))'), [$filters['start_date'], $filters['end_date']]))
            ->when(in_array($filters['type'], ['school', 'college', 'coaching', 'batch'], true), function ($q) use ($filters) {
                $q->whereRaw("LOWER(COALESCE(asp.assign_inst_type, '')) = ?", [$filters['type']]);
            })
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $search = $filters['search'];
                $q->where(function ($sub) use ($search) {
                    $sub->where('inst.institution_name', 'like', "%{$search}%")
                        ->orWhere('d.district_name', 'like', "%{$search}%")
                        ->orWhere('u.upazila_name', 'like', "%{$search}%");
                });
            })
            ->select([
                'inst.id',
                'inst.institution_name as name',
                DB::raw("MAX(NULLIF(LOWER(asp.assign_inst_type), '')) as sub_type"),
                'd.district_name',
                'u.upazila_name',
                DB::raw('COUNT(asp.id) as total_visits'),
                DB::raw('COUNT(DISTINCT asp.teacher_id) as unique_teachers'),
                DB::raw('COALESCE(SUM(COALESCE(asi_sum.total_qty, asp.quantity, 0)), 0) as specimen_qty'),
                DB::raw('COALESCE(MAX(sale_sum.total_sale), 0) as spot_sale_total'),
                DB::raw('MAX(COALESCE(asp.visit_date, DATE(asp.created_at))) as last_visit_date'),
            ])
            ->groupBy('inst.id', 'inst.institution_name', 'd.district_name', 'u.upazila_name');

        $this->applySorting($query, $filters['sort_by'], true);
        if ($filters['limit']) {
            $query->limit($filters['limit']);
        }

        return $query->get()->values()->map(function ($row, $idx) {
            return [
                'rank'            => $idx + 1,
                'id'              => (int) $row->id,
                'name'            => $row->name,
                'sub_type'        => $row->sub_type ? ucfirst($row->sub_type) : 'Unspecified',
                'location'        => trim(implode(', ', array_filter([$row->upazila_name, $row->district_name]))) ?: '-',
                'total_visits'    => (int) $row->total_visits,
                'unique_teachers' => (int) $row->unique_teachers,
                'specimen_qty'    => (int) $row->specimen_qty,
                'spot_sale_total' => round((float) $row->spot_sale_total, 2),
                'last_visit_date' => $row->last_visit_date ?: '-',
            ];
        })->all();
    }

    /**
     * Query Library Leaderboard (Wholesaler, Retailer, Agent).
     */
    protected function getLibraryLeaderboard(array $filters): array
    {
        $itemsSub = $this->specimenItemsSubquery();

        $saleSub = DB::table('spot_sales as ss')
            ->where('ss.status', 'approved')
            ->whereNotNull('ss.library_id')
            ->when($filters['user_id'], fn($q) => $q->where('ss.user_id', $filters['user_id']))
            ->when($filters['start_date'] && $filters['end_date'], fn($q) => $q->whereBetween(DB::raw('DATE(ss.created_at)'), [$filters['start_date'], $filters['end_date']]))
            ->select('ss.library_id', DB::raw('COALESCE(SUM(ss.total), 0) as total_sale'))
            ->groupBy('ss.library_id');

        $query = DB::table('assign_specimens as asp')
            ->join('libraries as l', 'l.id', '=', 'asp.library_id')
            ->leftJoin('districts as d', 'd.district_id', '=', 'l.district_id')
            ->leftJoin('upazilas as u', 'u.id', '=', 'l.upazila_id')
            ->leftJoinSub($itemsSub, 'asi_sum', 'asi_sum.assign_specimen_id', '=', 'asp.id')
            ->leftJoinSub($saleSub, 'sale_sum', 'sale_sum.library_id', '=', 'l.id')
            ->whereNotNull('asp.library_id')
            ->whereNull('l.deleted_at')
            ->when($filters['user_id'], fn($q) => $q->where('asp.user_id', $filters['user_id']))
            ->when($filters['start_date'] && $filters['end_date'], fn($q) => $q->whereBetween(DB::raw('COALESCE(asp.visit_date, DATE(asp.created_at))'), [$filters['start_date'], $filters['end_date']]))
            ->when(in_array($filters['type'], ['wholesaler', 'retailer', 'agent'], true), function ($q) use ($filters) {
                $q->whereRaw("LOWER(COALESCE(l.lib_type, '')) = ?", [$filters['type']]);
            })
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $search = $filters['search'];
                $q->where(function ($sub) use ($search) {
                    $sub->where('l.library_name', 'like', "%{$search}%")
                        ->orWhere('l.phone', 'like', "%{$search}%")
                        ->orWhere('d.district_name', 'like', "%{$search}%")
                        ->orWhere('u.upazila_name', 'like', "%{$search}%");
                });
            })
            ->select([
                'l.id',
                'l.library_name as name',
                'l.lib_type as sub_type',
                'l.phone',
                'd.district_name',
                'u.upazila_name',
                DB::raw('COUNT(asp.id) as total_visits'),
                DB::raw('COALESCE(SUM(COALESCE(asi_sum.total_qty, asp.quantity, 0)), 0) as specimen_qty'),
                DB::raw('COALESCE(MAX(sale_sum.total_sale), 0) as spot_sale_total'),
                DB::raw('MAX(COALESCE(asp.visit_date, DATE(asp.created_at))) as last_visit_date'),
            ])
            ->groupBy('l.id', 'l.library_name', 'l.lib_type', 'l.phone', 'd.district_name', 'u.upazila_name');

        $this->applySorting($query, $filters['sort_by'], false);
        if ($filters['limit']) {
            $query->limit($filters['limit']);
        }

        return $query->get()->values()->map(function ($row, $idx) {
            return [
                'rank'            => $idx + 1,
                'id'              => (int) $row->id,
                'name'            => $row->name,
                'sub_type'        => $row->sub_type ? ucfirst($row->sub_type) : 'Unspecified',
                'phone'           => $row->phone ?: '-',
                'location'        => trim(implode(', ', array_filter([$row->upazila_name, $row->district_name]))) ?: '-',
                'total_visits'    => (int) $row->total_visits,
                'specimen_qty'    => (int) $row->specimen_qty,
                'spot_sale_total' => round((float) $row->spot_sale_total, 2),
                'last_visit_date' => $row->last_visit_date ?: '-',
            ];
        })->all();
    }

    /**
     * Query Teacher Leaderboard.
     */
    protected function getTeacherLeaderboard(array $filters): array
    {
        $itemsSub = $this->specimenItemsSubquery();

        $saleSub = DB::table('spot_sales as ss')
            ->where('ss.status', 'approved')
            ->whereNotNull('ss.teacher_id')
            ->when($filters['user_id'], fn($q) => $q->where('ss.user_id', $filters['user_id']))
            ->when($filters['start_date'] && $filters['end_date'], fn($q) => $q->whereBetween(DB::raw('DATE(ss.created_at)'), [$filters['start_date'], $filters['end_date']]))
            ->select('ss.teacher_id', DB::raw('COALESCE(SUM(ss.total), 0) as total_sale'))
            ->groupBy('ss.teacher_id');

        $query = DB::table('assign_specimens as asp')
            ->join('teachers as t', 't.id', '=', 'asp.teacher_id')
            ->leftJoin('institutions as inst', 'inst.id', '=', 't.institution_id')
            ->leftJoin('districts as d', 'd.district_id', '=', 't.district_id')
            ->leftJoin('upazilas as u', 'u.id', '=', 't.upazila_id')
            ->leftJoinSub($itemsSub, 'asi_sum', 'asi_sum.assign_specimen_id', '=', 'asp.id')
            ->leftJoinSub($saleSub, 'sale_sum', 'sale_sum.teacher_id', '=', 't.id')
            ->whereNotNull('asp.teacher_id')
            ->whereNull('t.deleted_at')
            ->when($filters['user_id'], fn($q) => $q->where('asp.user_id', $filters['user_id']))
            ->when($filters['start_date'] && $filters['end_date'], fn($q) => $q->whereBetween(DB::raw('COALESCE(asp.visit_date, DATE(asp.created_at))'), [$filters['start_date'], $filters['end_date']]))
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $search = $filters['search'];
                $q->where(function ($sub) use ($search) {
                    $sub->where('t.teacher_name', 'like', "%{$search}%")
                        ->orWhere('t.phone', 'like', "%{$search}%")
                        ->orWhere('inst.institution_name', 'like', "%{$search}%");
                });
            })
            ->select([
                't.id',
                't.teacher_name as name',
                't.phone',
                'inst.institution_name',
                'd.district_name',
                'u.upazila_name',
                DB::raw('COUNT(asp.id) as total_visits'),
                DB::raw('COALESCE(SUM(COALESCE(asi_sum.total_qty, asp.quantity, 0)), 0) as specimen_qty'),
                DB::raw('COALESCE(MAX(sale_sum.total_sale), 0) as spot_sale_total'),
                DB::raw('MAX(COALESCE(asp.visit_date, DATE(asp.created_at))) as last_visit_date'),
            ])
            ->groupBy('t.id', 't.teacher_name', 't.phone', 'inst.institution_name', 'd.district_name', 'u.upazila_name');

        $this->applySorting($query, $filters['sort_by'], false);
        if ($filters['limit']) {
            $query->limit($filters['limit']);
        }

        return $query->get()->values()->map(function ($row, $idx) {
            return [
                'rank'             => $idx + 1,
                'id'               => (int) $row->id,
                'name'             => $row->name,
                'institution_name' => $row->institution_name ?: '-',
                'phone'            => $row->phone ?: '-',
                'location'         => trim(implode(', ', array_filter([$row->upazila_name, $row->district_name]))) ?: '-',
                'total_visits'     => (int) $row->total_visits,
                'specimen_qty'     => (int) $row->specimen_qty,
                'spot_sale_total'  => round((float) $row->spot_sale_total, 2),
                'last_visit_date'  => $row->last_visit_date ?: '-',
            ];
        })->all();
    }

    /**
     * Subquery to aggregate specimen item quantities per assign_specimen record.
     */
    protected function specimenItemsSubquery()
    {
        return DB::table('assign_specimen_items')
            ->select('assign_specimen_id', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('assign_specimen_id');
    }

    /**
     * Apply deterministic sorting with tie-breakers.
     */
    protected function applySorting($query, string $sortBy, bool $hasUniqueTeachers): void
    {
        if ($sortBy === 'sale') {
            $query->orderByDesc('spot_sale_total')
                ->orderByDesc('total_visits')
                ->orderByDesc('specimen_qty');
        } elseif ($sortBy === 'specimen') {
            $query->orderByDesc('specimen_qty')
                ->orderByDesc('spot_sale_total')
                ->orderByDesc('total_visits');
        } else {
            $query->orderByDesc('total_visits')
                ->orderByDesc('spot_sale_total')
                ->orderByDesc('specimen_qty');
        }

        if ($hasUniqueTeachers) {
            $query->orderByDesc('unique_teachers');
        }

        $query->orderByDesc('last_visit_date');
    }
}
