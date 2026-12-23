<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\AssignSpecimen;
use App\Models\backend\Expense;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CostPerResultController extends Controller
{
    public const INSTITUTION_TYPES = [
        'school'   => 'School',
        'college'  => 'College',
        'coaching' => 'Coaching',
        'batch'    => 'Batch',
        'library'  => 'Library',
    ];

    public function index()
    {
        $startDate = now()->startOfMonth()->toDateString();
        $endDate   = now()->toDateString();
        $types     = self::INSTITUTION_TYPES;

        return view('backend.modules.reports.cost_per_result.cost_per_result', compact('startDate', 'endDate', 'types'));
    }

    public function costPerResult(Request $request)
    {
        $data = $request->validate([
            'user_id'          => ['nullable', 'integer', 'exists:users,id'],
            'assign_inst_type' => ['nullable', 'string', 'in:all,school,college,coaching,batch,library'],
            'period'           => ['nullable', 'string', 'in:today,this_month,last_month,custom'],
            'start_date'       => ['nullable', 'date'],
            'end_date'         => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        [$startDate, $endDate] = $this->resolveDateRange($data);
        $selectedType = strtolower(trim((string) ($data['assign_inst_type'] ?? 'all')));
        if ($selectedType === '' || $selectedType === 'all') {
            $selectedType = 'all';
        }

        $filterUserId = !empty($data['user_id']) ? (int) $data['user_id'] : null;

        // 1. Visit counts from AssignSpecimen grouped by MR (user_id)
        $visitRows = AssignSpecimen::query()
            ->select([
                'user_id',
                DB::raw('COUNT(*) as total_visits'),
                DB::raw('SUM(CASE WHEN teacher_id IS NOT NULL THEN 1 ELSE 0 END) as teacher_visits'),
                DB::raw('COUNT(DISTINCT teacher_id) as unique_teacher_visits'),
                DB::raw('SUM(CASE WHEN library_id IS NOT NULL AND teacher_id IS NULL THEN 1 ELSE 0 END) as library_visits'),
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(assign_inst_type, '')) = 'school' THEN 1 ELSE 0 END) as school_visits"),
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(assign_inst_type, '')) = 'college' THEN 1 ELSE 0 END) as college_visits"),
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(assign_inst_type, '')) = 'coaching' THEN 1 ELSE 0 END) as coaching_visits"),
                DB::raw("SUM(CASE WHEN LOWER(COALESCE(assign_inst_type, '')) = 'batch' THEN 1 ELSE 0 END) as batch_visits"),
            ])
            ->whereBetween(DB::raw('COALESCE(visit_date, DATE(created_at))'), [$startDate, $endDate])
            ->where(function ($q) {
                $q->whereNotNull('teacher_id')->orWhereNotNull('library_id');
            })
            ->when($filterUserId, fn($q) => $q->where('user_id', $filterUserId))
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        // 2. Posted expenses from Expense grouped by MR (user_id)
        $expenseRows = Expense::query()
            ->select([
                'user_id',
                DB::raw('SUM(total_amount) as total_expense'),
            ])
            ->where('status', 'posted')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->when($filterUserId, fn($q) => $q->where('user_id', $filterUserId))
            ->groupBy('user_id')
            ->pluck('total_expense', 'user_id');

        $userIds = collect($visitRows->keys())
            ->merge($expenseRows->keys())
            ->when($filterUserId, fn($col) => $col->push($filterUserId))
            ->filter()
            ->unique()
            ->values();

        $users = User::whereIn('id', $userIds)->pluck('name', 'id');
        $repCodes = MarketingRepresentative::whereIn('user_id', $userIds)->pluck('employee_id', 'user_id');

        $rows = [];
        $sumTotalVisitsAll = 0;
        $sumCalculableVisits = 0;
        $sumSelectedVisits = 0;
        $sumTeacher = 0;
        $sumUniqueTeacher = 0;
        $sumLibrary = 0;
        $sumSchool = 0;
        $sumCollege = 0;
        $sumCoaching = 0;
        $sumBatch = 0;
        $sumExpense = 0.0;
        $sumAllocatedExpense = 0.0;

        foreach ($userIds as $uid) {
            $uid = (int) $uid;
            $v = $visitRows->get($uid);

            $totalVisits         = (int) ($v->total_visits ?? 0);
            $teacherVisits       = (int) ($v->teacher_visits ?? 0);
            $uniqueTeacherVisits = (int) ($v->unique_teacher_visits ?? 0);
            $libraryVisits       = (int) ($v->library_visits ?? 0);
            $calculableVisits    = max(0, $totalVisits - $libraryVisits);
            $schoolVisits     = (int) ($v->school_visits ?? 0);
            $collegeVisits    = (int) ($v->college_visits ?? 0);
            $coachingVisits   = (int) ($v->coaching_visits ?? 0);
            $batchVisits      = (int) ($v->batch_visits ?? 0);

            $selectedVisits = match ($selectedType) {
                'school'   => $schoolVisits,
                'college'  => $collegeVisits,
                'coaching' => $coachingVisits,
                'batch'    => $batchVisits,
                'library'  => $libraryVisits,
                default    => $calculableVisits,
            };

            $postedExpense = round((float) ($expenseRows->get($uid) ?? 0), 2);
            // Library visits are shown for counting only and excluded from CPV / CPD / allocated cost calculations
            // CPV and CPD both use unique teacher visits (raw teacher CPD kept commented)
            $costPerVisit  = $selectedType === 'library'
                ? 0.0
                : ($uniqueTeacherVisits > 0 ? round($postedExpense / $uniqueTeacherVisits, 2) : 0.0);
            // $costPerData = $selectedType === 'library'
            //     ? 0.0
            //     : ($teacherVisits > 0 ? round($postedExpense / $teacherVisits, 2) : 0.0);
            $costPerData   = $selectedType === 'library'
                ? 0.0
                : ($uniqueTeacherVisits > 0 ? round($postedExpense / $uniqueTeacherVisits, 2) : 0.0);
            $allocatedCost = $selectedType === 'library'
                ? 0.0
                : ($selectedType === 'all' ? $postedExpense : round($selectedVisits * $costPerVisit, 2));

            if ($selectedType !== 'all' && $selectedVisits === 0 && !$filterUserId) {
                continue;
            }

            $sumTotalVisitsAll   += $totalVisits;
            $sumCalculableVisits += $calculableVisits;
            $sumSelectedVisits   += $selectedVisits;
            $sumTeacher        += $teacherVisits;
            $sumUniqueTeacher  += $uniqueTeacherVisits;
            $sumLibrary        += $libraryVisits;
            $sumSchool         += $schoolVisits;
            $sumCollege        += $collegeVisits;
            $sumCoaching       += $coachingVisits;
            $sumBatch          += $batchVisits;
            $sumExpense        += $postedExpense;
            $sumAllocatedExpense += $allocatedCost;

            $rows[] = [
                'user_id'              => $uid,
                'mr_name'              => $users->get($uid, 'User #' . $uid),
                'employee_id'          => $repCodes->get($uid),
                'total_visits'          => $totalVisits,
                'teacher_visits'        => $teacherVisits,
                'unique_teacher_visits' => $uniqueTeacherVisits,
                'library_visits'        => $libraryVisits,
                'selected_type_visits' => $selectedVisits,
                'school_visits'        => $schoolVisits,
                'college_visits'       => $collegeVisits,
                'coaching_visits'      => $coachingVisits,
                'batch_visits'         => $batchVisits,
                'total_expense'        => $postedExpense,
                'cost_per_visit'       => $costPerVisit,
                'cost_per_data'        => $costPerData,
                'allocated_expense'    => $allocatedCost,
            ];
        }

        usort($rows, fn($a, $b) => $b['selected_type_visits'] <=> $a['selected_type_visits'] ?: $b['total_expense'] <=> $a['total_expense']);

        $avgCostPerVisit = $selectedType === 'library'
            ? 0.0
            : ($sumUniqueTeacher > 0 ? round($sumExpense / $sumUniqueTeacher, 2) : 0.0);
        // $avgCostPerData = $selectedType === 'library'
        //     ? 0.0
        //     : ($sumTeacher > 0 ? round($sumExpense / $sumTeacher, 2) : 0.0);
        $avgCostPerData = $selectedType === 'library'
            ? 0.0
            : ($sumUniqueTeacher > 0 ? round($sumExpense / $sumUniqueTeacher, 2) : 0.0);

        return response()->json([
            'start_date'            => $startDate,
            'end_date'              => $endDate,
            'selected_type'         => $selectedType,
            'selected_type_label'   => $selectedType === 'all' ? 'All Types (Excl. Library)' : (self::INSTITUTION_TYPES[$selectedType] ?? ucfirst($selectedType)),
            'total_visit'           => $sumSelectedVisits,
            'total_visits_all'      => $sumTotalVisitsAll,
            'calculable_visits'     => $sumCalculableVisits,
            'unique_teacher_visits' => $sumUniqueTeacher,
            'total_expense'         => round($sumExpense, 2),
            'allocated_expense'     => round($sumAllocatedExpense, 2),
            'cost_per_result'       => $avgCostPerVisit,
            'cpv'                   => $avgCostPerVisit,
            'cpd'                   => $avgCostPerData,
            'type_breakdown'        => [
                'teacher'        => $sumTeacher,
                'unique_teacher' => $sumUniqueTeacher,
                'library'        => $sumLibrary,
                'school'   => $sumSchool,
                'college'  => $sumCollege,
                'coaching' => $sumCoaching,
                'batch'    => $sumBatch,
            ],
            'rows' => $rows,
        ]);
    }

    private function resolveDateRange(array $data): array
    {
        $period = $data['period'] ?? 'custom';
        $today = now();

        return match ($period) {
            'today'      => [$today->toDateString(), $today->toDateString()],
            'this_month' => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default      => [
                !empty($data['start_date']) ? Carbon::parse($data['start_date'])->toDateString() : $today->copy()->startOfMonth()->toDateString(),
                !empty($data['end_date']) ? Carbon::parse($data['end_date'])->toDateString() : $today->toDateString(),
            ],
        };
    }
}
