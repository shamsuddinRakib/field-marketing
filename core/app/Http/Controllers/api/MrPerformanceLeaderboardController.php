<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\backend\FieldMarketingReportController;
use App\Http\Resources\MrPerformanceLeaderboardResource;
use Illuminate\Http\Request;

class MrPerformanceLeaderboardController extends Controller
{
    private const ALL_CATEGORIES = ['school', 'college', 'coaching', 'batch'];

    /**
     * Get MR Performance Leaderboard based on Marketing Representatives Performance metrics.
     */
    public function index(Request $request)
    {
        // Support comma-separated string or single string for categories in addition to array
        if ($request->has('categories') && is_string($request->input('categories'))) {
            $parsed = array_values(array_filter(array_map(
                fn($v) => strtolower(trim($v)),
                explode(',', $request->input('categories'))
            )));
            $request->merge(['categories' => $parsed]);
        }

        $validated = $request->validate([
            'period'       => ['nullable', 'string', 'in:current_quarter,last_quarter,q1,q2,q3,q4,all_quarters,custom'],
            'year'         => ['nullable', 'integer', 'between:2020,2100'],
            'start_date'   => ['nullable', 'date'],
            'end_date'     => ['nullable', 'date', 'after_or_equal:start_date'],
            'categories'   => ['nullable', 'array'],
            'categories.*' => ['string', 'in:school,college,coaching,batch'],
            'sort_by'      => ['nullable', 'string', 'in:visits,school_college,coaching_batch,cpv,cptv'],
            'sort_dir'     => ['nullable', 'string', 'in:asc,desc'],
            'user_id'      => ['nullable', 'integer', 'exists:users,id'],
            'search'       => ['nullable', 'string', 'max:150'],
            'limit'        => ['nullable'],
        ]);

        $selectedCategories = !empty($validated['categories'])
            ? array_values(array_unique($validated['categories']))
            : self::ALL_CATEGORIES;

        $sortBy = $validated['sort_by'] ?? 'visits';
        $defaultDir = in_array($sortBy, ['cpv', 'cptv'], true) ? 'asc' : 'desc';
        $sortDir = $validated['sort_dir'] ?? $defaultDir;

        $rawLimit = (string) ($validated['limit'] ?? 'all');
        $limit = $rawLimit === 'all' ? null : max(1, min(200, (int) $rawLimit));

        $search = trim((string) ($validated['search'] ?? ''));
        $filterUserId = !empty($validated['user_id']) ? (int) $validated['user_id'] : null;

        $reportCtrl = app(FieldMarketingReportController::class);
        [$startDate, $endDate, $periodLabel] = $reportCtrl->resolvePeriodRange($validated);
        $perf = $reportCtrl->buildMrPerformanceDataset($startDate, $endDate, $filterUserId);

        // Enrich each MR row with school_college, coaching_batch, and selected_visits
        $enriched = array_map(function (array $row) use ($selectedCategories) {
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

            return [
                'user_id'            => (int) $row['user_id'],
                'employee_id'        => $row['employee_id'],
                'mr_name'            => (string) $row['mr_name'],
                'school'             => $school,
                'college'            => $college,
                'school_college'     => $school + $college,
                'coaching'           => $coaching,
                'batch'              => $batch,
                'coaching_batch'     => $coaching + $batch,
                'selected_visits'    => $selectedVisits,
                'inst_total'         => (int) ($row['inst_total'] ?? 0),
                'unique_institution' => (int) ($row['unique_institution'] ?? 0),
                'unique_teacher'     => (int) ($row['unique_teacher'] ?? 0),
                'raw_teacher'        => (int) ($row['raw_teacher'] ?? 0),
                'total_expense'      => round((float) ($row['total_expense'] ?? 0), 2),
                'cpv'                => round((float) ($row['cpv'] ?? 0), 2),
                'cptv'               => round((float) ($row['cptv'] ?? 0), 2),
            ];
        }, $perf['rows']);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $enriched = array_values(array_filter($enriched, function (array $r) use ($needle) {
                return str_contains(mb_strtolower($r['mr_name']), $needle)
                    || str_contains(mb_strtolower((string) ($r['employee_id'] ?? '')), $needle);
            }));
        }

        // Compute Top 10 / 1st 10 averages across the filtered dataset
        $byVisitsDesc = $this->sortRows($enriched, 'visits', 'desc');
        $bySchoolCollegeDesc = $this->sortRows($enriched, 'school_college', 'desc');
        $byCoachingBatchDesc = $this->sortRows($enriched, 'coaching_batch', 'desc');
        $byCpvAsc = $this->sortRows($enriched, 'cpv', 'asc');
        $byCptvAsc = $this->sortRows($enriched, 'cptv', 'asc');

        $top10VisitSlice = array_slice($byVisitsDesc, 0, 10);
        $top10VisitAvg = count($top10VisitSlice) > 0
            ? round(array_sum(array_column($top10VisitSlice, 'selected_visits')) / count($top10VisitSlice), 2)
            : 0.0;

        $activeCpv = array_values(array_filter($byCpvAsc, fn($r) => $r['cpv'] > 0));
        $first10Cpv = array_slice($activeCpv, 0, 10);
        $first10CpvAvg = count($first10Cpv) > 0
            ? round(array_sum(array_column($first10Cpv, 'cpv')) / count($first10Cpv), 2)
            : 0.0;

        $activeCptv = array_values(array_filter($byCptvAsc, fn($r) => $r['cptv'] > 0));
        $first10Cptv = array_slice($activeCptv, 0, 10);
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
            'total_school_college'  => (int) ($perf['summary']['total_school'] ?? 0) + (int) ($perf['summary']['total_college'] ?? 0),
            'total_coaching_batch'  => (int) ($perf['summary']['total_coaching'] ?? 0) + (int) ($perf['summary']['total_batch'] ?? 0),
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
                'period'     => $validated['period'] ?? 'current_quarter',
                'year'       => $validated['year'] ?? null,
                'start_date' => $startDate,
                'end_date'   => $endDate,
                'categories' => $selectedCategories,
                'sort_by'    => $sortBy,
                'sort_dir'   => $sortDir,
                'user_id'    => $filterUserId,
                'search'     => $search,
                'limit'      => $limit ?? 'all',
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
            'school_college' => 'school_college',
            'coaching_batch' => 'coaching_batch',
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

            // Tie-breakers: higher selected_visits, then alphabetical MR name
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
