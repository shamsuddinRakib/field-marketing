<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\backend\FieldMarketingReportController;
use App\Http\Resources\MrPerformanceLeaderboardResource;
use Illuminate\Http\Request;

class MrPerformanceLeaderboardController extends Controller
{
    private const ALL_CATEGORIES = ['school', 'college', 'coaching', 'batch'];
    private const ALL_GROUPS     = ['school+college', 'coaching+batch'];

    /**
     * Get MR Performance Leaderboard based on Marketing Representatives Performance metrics.
     * Supports grouped types (school_college, coaching_batch), CPV, and CPTV/CPD.
     */
    public function index(Request $request)
    {
        $normalizeGroup = static function (string $val): string {
            $v = strtolower(trim($val));
            return match ($v) {
                'school_college', 'school college', 'school+college'     => 'school+college',
                'coaching_batch', 'coaching batch', 'coaching+batch'     => 'coaching+batch',
                default                                                  => $v,
            };
        };

        if ($request->filled('type')) {
            $request->merge(['type' => $normalizeGroup((string) $request->input('type'))]);
        }
        if ($request->filled('sort_by')) {
            $request->merge(['sort_by' => $normalizeGroup((string) $request->input('sort_by'))]);
        }

        // Support comma-separated string or single string for categories in addition to array
        if ($request->has('categories')) {
            $rawInputCats = is_string($request->input('categories'))
                ? explode(',', $request->input('categories'))
                : (is_array($request->input('categories')) ? $request->input('categories') : []);
            $parsed = array_values(array_filter(array_map($normalizeGroup, $rawInputCats)));
            $request->merge(['categories' => $parsed]);
        }

        $validated = $request->validate([
            'period'       => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            'year'         => ['nullable', 'integer', 'between:2020,2100'],
            'start_date'   => ['nullable', 'date'],
            'end_date'     => ['nullable', 'date', 'after_or_equal:start_date'],
            'type'         => ['nullable', 'string', 'in:all,school+college,coaching+batch,cpv,cptv'],
            'categories'   => ['nullable', 'array'],
            'categories.*' => ['string', 'in:school+college,coaching+batch'],
            'sort_by'      => ['nullable', 'string', 'in:visits,school+college,coaching+batch,cpv,cptv'],
            'sort_dir'     => ['nullable', 'string', 'in:asc,desc'],
            'user_id'      => ['nullable', 'integer', 'exists:users,id'],
            'search'       => ['nullable', 'string', 'max:150'],
            'limit'        => ['nullable'],
        ]);

        $type = strtolower((string) ($validated['type'] ?? 'all'));

        // Resolve grouped categories (school+college, coaching+batch) -> underlying categories
        $rawCats = !empty($validated['categories']) ? $validated['categories'] : [];
        if ($type === 'school+college' && empty($rawCats)) {
            $rawCats = ['school+college'];
        } elseif ($type === 'coaching+batch' && empty($rawCats)) {
            $rawCats = ['coaching+batch'];
        }

        $selectedGroups = [];
        $expandedCats   = [];
        foreach ($rawCats as $c) {
            if ($c === 'school+college') {
                $selectedGroups[] = 'school+college';
                $expandedCats[]   = 'school';
                $expandedCats[]   = 'college';
            } elseif ($c === 'coaching+batch') {
                $selectedGroups[] = 'coaching+batch';
                $expandedCats[]   = 'coaching';
                $expandedCats[]   = 'batch';
            }
        }

        $selectedCategories = !empty($expandedCats)
            ? array_values(array_unique($expandedCats))
            : self::ALL_CATEGORIES;
        $selectedGroups = !empty($selectedGroups)
            ? array_values(array_unique($selectedGroups))
            : self::ALL_GROUPS;

        // Resolve sort_by from either explicit sort_by or type
        $sortBy = $validated['sort_by'] ?? match ($type) {
            'school+college' => 'school+college',
            'coaching+batch' => 'coaching+batch',
            'cpv'            => 'cpv',
            'cptv'           => 'cptv',
            default          => 'visits',
        };

        $defaultDir = in_array($sortBy, ['cpv', 'cptv'], true) ? 'asc' : 'desc';
        $sortDir    = $validated['sort_dir'] ?? $defaultDir;

        $rawLimit = (string) ($validated['limit'] ?? 'all');
        $limit    = $rawLimit === 'all' ? null : max(1, min(200, (int) $rawLimit));

        $search       = trim((string) ($validated['search'] ?? ''));
        $filterUserId = !empty($validated['user_id']) ? (int) $validated['user_id'] : null;

        $reportCtrl = app(FieldMarketingReportController::class);
        [$startDate, $endDate, $periodLabel] = $reportCtrl->resolvePeriodRange($validated);
        $perf = $reportCtrl->buildMrPerformanceDataset($startDate, $endDate, $filterUserId);

        // Enrich each MR row with school_college, coaching_batch, selected_visits, cpd, and active_metric_value
        $enriched = array_map(function (array $row) use ($selectedCategories, $sortBy) {
            $school   = (int) ($row['school'] ?? 0);
            $college  = (int) ($row['college'] ?? 0);
            $coaching = (int) ($row['coaching'] ?? 0);
            $batch    = (int) ($row['batch'] ?? 0);

            $selectedVisits = 0;
            foreach ($selectedCategories as $cat) {
                $selectedVisits += match ($cat) {
                    'school'   => $school,
                    'college'  => $college,
                    'coaching' => $coaching,
                    'batch'    => $batch,
                    default    => 0,
                };
            }

            $schoolCollege = $school + $college;
            $coachingBatch = $coaching + $batch;
            $cpv           = round((float) ($row['cpv'] ?? 0), 2);
            $cptv          = round((float) ($row['cptv'] ?? 0), 2);

            $activeMetricValue = match ($sortBy) {
                'school+college' => $schoolCollege,
                'coaching+batch' => $coachingBatch,
                'cpv'            => $cpv,
                'cptv'           => $cptv,
                default          => $selectedVisits,
            };

            return [
                'user_id'             => (int) $row['user_id'],
                'employee_id'         => $row['employee_id'],
                'mr_name'             => (string) $row['mr_name'],
                'school'              => $school,
                'college'             => $college,
                'school_college'      => $schoolCollege,
                'coaching'            => $coaching,
                'batch'               => $batch,
                'coaching_batch'      => $coachingBatch,
                'selected_visits'     => $selectedVisits,
                'inst_total'          => (int) ($row['inst_total'] ?? 0),
                'unique_institution'  => (int) ($row['unique_institution'] ?? 0),
                'unique_teacher'      => (int) ($row['unique_teacher'] ?? 0),
                'raw_teacher'         => (int) ($row['raw_teacher'] ?? 0),
                'total_expense'       => round((float) ($row['total_expense'] ?? 0), 2),
                'cpv'                 => $cpv,
                'cptv'                => $cptv,
                'active_metric_value' => $activeMetricValue,
            ];
        }, $perf['rows']);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $enriched = array_values(array_filter($enriched, function (array $r) use ($needle) {
                return str_contains(mb_strtolower($r['mr_name']), $needle)
                    || str_contains(mb_strtolower((string) ($r['employee_id'] ?? '')), $needle);
            }));
        }

        // Compute Top 10 / 1st 10 averages dynamically based on active filtered dataset
        $byVisitsDesc        = $this->sortRows($enriched, 'visits', 'desc');
        $bySchoolCollegeDesc = $this->sortRows($enriched, 'school+college', 'desc');
        $byCoachingBatchDesc = $this->sortRows($enriched, 'coaching+batch', 'desc');
        $byCpvAsc            = $this->sortRows($enriched, 'cpv', 'asc');
        $byCptvAsc           = $this->sortRows($enriched, 'cptv', 'asc');

        $top10VisitSlice = array_slice($byVisitsDesc, 0, 10);
        $top10VisitAvg   = count($top10VisitSlice) > 0
            ? round(array_sum(array_column($top10VisitSlice, 'selected_visits')) / count($top10VisitSlice), 2)
            : 0.0;

        $activeCpv     = array_values(array_filter($byCpvAsc, fn($r) => $r['cpv'] > 0));
        $first10Cpv    = array_slice($activeCpv, 0, 10);
        $first10CpvAvg = count($first10Cpv) > 0
            ? round(array_sum(array_column($first10Cpv, 'cpv')) / count($first10Cpv), 2)
            : 0.0;

        $activeCptv     = array_values(array_filter($byCptvAsc, fn($r) => $r['cptv'] > 0));
        $first10Cptv    = array_slice($activeCptv, 0, 10);
        $first10CptvAvg = count($first10Cptv) > 0
            ? round(array_sum(array_column($first10Cptv, 'cptv')) / count($first10Cptv), 2)
            : 0.0;

        // Sort final leaderboard rows according to requested sort_by & sort_dir
        $ranked = $this->sortRows($enriched, $sortBy, $sortDir);
        if ($limit !== null) {
            $ranked = array_slice($ranked, 0, $limit);
        }

        $summary = array_merge($perf['summary'], [
            'total_mrs'             => count($enriched),
            'total_selected_visits' => array_sum(array_column($enriched, 'selected_visits')),
            'total_school_college'  => array_sum(array_column($enriched, 'school_college')),
            'total_coaching_batch'  => array_sum(array_column($enriched, 'coaching_batch')),
            'top10_visit_avg'       => $top10VisitAvg,
            'first10_cpv_avg'       => $first10CpvAvg,
            'first10_cptv_avg'      => $first10CptvAvg,
            'active_cpv_mrs'        => count($activeCpv),
            'active_cptv_mrs'       => count($activeCptv),
        ]);

        $reportData = [
            'period_label' => $periodLabel,
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'filters'      => [
                'period'          => $validated['period'] ?? 'current_quarter',
                'year'            => $validated['year'] ?? null,
                'start_date'      => $startDate,
                'end_date'        => $endDate,
                'type'            => $type,
                'groups'          => $selectedGroups,
                'categories'      => $selectedGroups,
                'sort_by'         => $sortBy,
                'sort_dir'        => $sortDir,
                'user_id'         => $filterUserId,
                'search'          => $search,
                'limit'           => $limit ?? 'all',
                'available_types' => [
                    ['key' => 'all', 'label' => 'Selected Category Visits'],
                    ['key' => 'school+college', 'label' => 'School + College Visits'],
                    ['key' => 'coaching+batch', 'label' => 'Coaching + Batch Visits'],
                    ['key' => 'cpv', 'label' => 'CPV (Cost Per Visit)'],
                    ['key' => 'cptv', 'label' => 'CPTV (Cost Per Teaching Visit)'],
                ],
            ],
            'summary'    => $summary,
            'highlights' => [
                'top_overall_visits_mr' => $byVisitsDesc[0] ?? null,
                'top_school_college_mr' => $bySchoolCollegeDesc[0] ?? null,
                'top_coaching_batch_mr' => $byCoachingBatchDesc[0] ?? null,
                'best_cpv_mr'           => $activeCpv[0] ?? null,
                'best_cptv_mr'          => $activeCptv[0] ?? null,
            ],
            'rows' => $ranked,
        ];

        return response()->json([
            'success' => true,
            'message' => 'MR performance leaderboard fetched successfully.',
            'data'    => new MrPerformanceLeaderboardResource($reportData),
        ]);
    }

    /**
     * Sort MR rows deterministically and assign 1-based ranks.
     * For cost metrics (cpv, cptv) in asc mode, active (> 0) values are ranked first and 0s at the bottom.
     */
    private function sortRows(array $rows, string $sortBy, string $sortDir): array
    {
        $field = match ($sortBy) {
            'school+college' => 'school_college',
            'coaching+batch' => 'coaching_batch',
            'cpv'            => 'cpv',
            'cptv'           => 'cptv',
            default          => 'selected_visits',
        };

        $isCostMetric = in_array($field, ['cpv', 'cptv'], true);

        usort($rows, function (array $a, array $b) use ($field, $sortDir, $isCostMetric) {
            $va = $a[$field];
            $vb = $b[$field];

            if ($isCostMetric && $sortDir === 'asc') {
                $aHas = $va > 0 ? 0 : 1;
                $bHas = $vb > 0 ? 0 : 1;
                if ($aHas !== $bHas) {
                    return $aHas <=> $bHas;
                }
            }

            if ($va !== $vb) {
                return $sortDir === 'asc' ? ($va <=> $vb) : ($vb <=> $va);
            }

            if ($a['selected_visits'] !== $b['selected_visits']) {
                return $b['selected_visits'] <=> $a['selected_visits'];
            }

            return strcmp($a['mr_name'], $b['mr_name']);
        });

        foreach ($rows as $idx => &$row) {
            $row['rank'] = $idx + 1;
        }
        unset($row);

        return $rows;
    }
}
