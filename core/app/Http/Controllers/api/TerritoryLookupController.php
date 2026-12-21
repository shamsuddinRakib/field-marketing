<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InstituitionResource;
use App\Http\Resources\TeacherResource;
use App\Models\backend\Institution;
use App\Models\backend\Library;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\MrRating;
use App\Models\backend\Teacher;
use App\Models\backend\Upazila;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TerritoryLookupController extends Controller
{
    /**
     * Get all upazilas assigned to the authenticated MR (with district & division metadata).
     */
    public function upazilas(Request $request): JsonResponse
    {
        $request->validate([
            /** Search by upazila name (English or Bangla). */
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $scope = $this->resolveAuthMrScope();
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        ['mr' => $mr, 'assigned_upazila_ids' => $assignedUpazilaIds] = $scope;

        if (empty($assignedUpazilaIds)) {
            return $this->emptyPaginatedResponse('No assigned territories found for this representative.', $mr->id);
        }

        $query = Upazila::query()
            ->select(['id', 'upazila_name', 'upazila_bn_name', 'upazila_district_id', 'upazila_url'])
            ->with([
                'upazila_district:district_id,district_division_id,district_name',
                'upazila_district.district_division:id,name,bn_name',
            ])
            ->whereIn('id', $assignedUpazilaIds);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('upazila_name', 'like', "%{$search}%")
                    ->orWhere('upazila_bn_name', 'like', "%{$search}%");
            });
        }

        $upazilas = $query->orderBy('upazila_name', 'asc')->get();

        $data = $upazilas->map(function ($upazila) {
            $dist = $upazila->upazila_district;
            $div  = $dist?->district_division;

            return [
                'id'              => $upazila->id,
                'upazila_name'    => $upazila->upazila_name,
                'upazila_bn_name' => $upazila->upazila_bn_name,
                'upazila_url'     => $upazila->upazila_url,
                'district_id'     => $dist?->district_id,
                'district_name'   => $dist?->district_name ?? '',
                'division_id'     => $div?->id,
                'division_name'   => $div?->name ?? ($div?->bn_name ?? ''),
                'district'        => $dist ? [
                    'id'       => $dist->district_id,
                    'name'     => $dist->district_name,
                    'division' => $div ? [
                        'id'      => $div->id,
                        'name'    => $div->name,
                        'bn_name' => $div->bn_name,
                    ] : null,
                ] : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Assigned upazilas fetched successfully.',
            'mr_id'   => $mr->id,
            'data'    => $data,
        ]);
    }

    /**
     * Get institutions under the selected upazila.
     */
    public function institutions(Request $request): JsonResponse
    {
        $request->validate([
            'upazila_id' => ['nullable', 'integer', 'min:1'],
            'search'     => ['nullable', 'string', 'max:150'],
            'per_page'   => ['nullable', 'integer', 'min:1', 'max:1500'],
        ]);

        $scope = $this->resolveAuthMrScope();
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        ['mr' => $mr, 'assigned_upazila_ids' => $assignedUpazilaIds] = $scope;
        $targetUpazilaIds = $this->resolveTargetUpazilaIds($request, $assignedUpazilaIds);

        if (empty($targetUpazilaIds)) {
            return $this->emptyPaginatedResponse('Institutions fetched successfully.', $mr->id);
        }

        $query = Institution::query()
            ->with(['upazila', 'district', 'division'])
            ->where('status', 1)
            ->where(function ($q) use ($targetUpazilaIds) {
                $q->whereIn('upazila_id', $targetUpazilaIds)
                    ->orWhereHas('teachers', fn ($t) => $t->whereIn('upazila_id', $targetUpazilaIds));
            });

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('institution_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $query->orderByRaw(
            "COALESCE((SELECT rating FROM mr_ratings WHERE user_id = ? AND rateable_type = 'institution' AND rateable_id = institutions.id LIMIT 1), 0) DESC",
            [(int) $mr->user_id]
        )->orderBy('institution_name', 'asc');
        [$items, $pagination] = $this->paginateQuery($query, $request, 100);

        $ratingMap = MrRating::summaryMapFor(MrRating::TYPE_INSTITUTION, $items->pluck('id')->all(), (int) $mr->user_id);
        $items->each(function ($item) use ($ratingMap) {
            $item->setAttribute('rating_summary', $ratingMap[(int) $item->id] ?? ['my_rating' => null, 'avg_rating' => 0.0, 'rating_count' => 0]);
        });

        return response()->json([
            'success'    => true,
            'message'    => 'Institutions fetched successfully.',
            'mr_id'      => $mr->id,
            'data'       => InstituitionResource::collection($items),
            'pagination' => $pagination,
        ]);
    }

    /**
     * Get teachers under the selected institution or upazila.
     */
    public function teachers(Request $request): JsonResponse
    {
        $request->validate([
            'institution_id' => ['nullable', 'integer', 'min:1'],
            'upazila_id'     => ['nullable', 'integer', 'min:1'],
            'search'         => ['nullable', 'string', 'max:150'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:1500'],
        ]);

        $scope = $this->resolveAuthMrScope();
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        ['mr' => $mr, 'assigned_upazila_ids' => $assignedUpazilaIds] = $scope;

        if (empty($assignedUpazilaIds)) {
            return $this->emptyPaginatedResponse('Teachers fetched successfully.', $mr->id);
        }

        $institutionId = $request->filled('institution_id') ? (int) $request->input('institution_id') : null;
        $upazilaId     = $request->filled('upazila_id') ? (int) $request->input('upazila_id') : null;

        if ($upazilaId !== null && !in_array($upazilaId, $assignedUpazilaIds, true)) {
            return $this->emptyPaginatedResponse('Selected upazila is outside your assigned territory.', $mr->id);
        }

        $query = Teacher::query()
            ->with([
                'institution.upazila',
                'institution.district',
                'institution.division',
                'upazila',
                'district',
                'division',
            ])
            ->where('status', 1);

        if ($institutionId !== null) {
            $allowedScopeIds = $upazilaId !== null ? [$upazilaId] : $assignedUpazilaIds;

            $institutionInTerritory = Institution::query()
                ->where('id', $institutionId)
                ->where('status', 1)
                ->where(function ($q) use ($allowedScopeIds) {
                    $q->whereIn('upazila_id', $allowedScopeIds)
                        ->orWhereHas('teachers', fn ($t) => $t->whereIn('upazila_id', $allowedScopeIds));
                })
                ->exists();

            if (!$institutionInTerritory) {
                return $this->emptyPaginatedResponse('Selected institution is outside your assigned territory.', $mr->id);
            }

            // Once institution_id is verified, return all active teachers under that institution (matches backend select2).
            $query->where('institution_id', $institutionId);
        } elseif ($upazilaId !== null) {
            $query->where(function ($sub) use ($upazilaId) {
                $sub->where('upazila_id', $upazilaId)
                    ->orWhereHas('institution', fn ($inst) => $inst->where('upazila_id', $upazilaId));
            });
        } else {
            $query->where(function ($sub) use ($assignedUpazilaIds) {
                $sub->whereIn('upazila_id', $assignedUpazilaIds)
                    ->orWhereHas('institution', fn ($inst) => $inst->whereIn('upazila_id', $assignedUpazilaIds));
            });
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('teacher_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhereHas('institution', function ($iq) use ($search) {
                        $iq->where('institution_name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        $query->orderByRaw(
            "COALESCE((SELECT rating FROM mr_ratings WHERE user_id = ? AND rateable_type = 'teacher' AND rateable_id = teachers.id LIMIT 1), 0) DESC",
            [(int) $mr->user_id]
        )->orderByRaw("CASE WHEN phone IS NOT NULL AND phone != '' THEN 0 ELSE 1 END")
            ->orderBy('teacher_name', 'asc')
            ->orderBy('phone', 'asc');

        [$items, $pagination] = $this->paginateQuery($query, $request, 100);

        $ratingMap = MrRating::summaryMapFor(MrRating::TYPE_TEACHER, $items->pluck('id')->all(), (int) $mr->user_id);
        $items->each(function ($item) use ($ratingMap) {
            $item->setAttribute('rating_summary', $ratingMap[(int) $item->id] ?? ['my_rating' => null, 'avg_rating' => 0.0, 'rating_count' => 0]);
        });

        return response()->json([
            'success'    => true,
            'message'    => 'Teachers fetched successfully.',
            'mr_id'      => $mr->id,
            'data'       => TeacherResource::collection($items),
            'pagination' => $pagination,
        ]);
    }

    /**
     * Get libraries under the selected upazila.
     */
    public function libraries(Request $request): JsonResponse
    {
        $request->validate([
            'upazila_id' => ['nullable', 'integer', 'min:1'],
            'search'     => ['nullable', 'string', 'max:150'],
            'per_page'   => ['nullable', 'integer', 'min:1', 'max:1500'],
        ]);

        $scope = $this->resolveAuthMrScope();
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        ['mr' => $mr, 'assigned_upazila_ids' => $assignedUpazilaIds] = $scope;
        $targetUpazilaIds = $this->resolveTargetUpazilaIds($request, $assignedUpazilaIds);

        if (empty($targetUpazilaIds)) {
            return $this->emptyPaginatedResponse('Libraries fetched successfully.', $mr->id);
        }

        $query = Library::query()
            ->with(['upazila', 'district', 'division'])
            ->where('status', 1)
            ->whereIn('upazila_id', $targetUpazilaIds);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('library_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('lib_type', 'like', "%{$search}%")
                    // ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $libType = strtolower(trim((string) $request->input('lib_type', '')));
        if ($libType !== '' && in_array($libType, ['wholesaler', 'retailer', 'agent'], true)) {
            $query->where('lib_type', $libType);
        }

        $query->orderByRaw(
            "COALESCE((SELECT rating FROM mr_ratings WHERE user_id = ? AND rateable_type = 'library' AND rateable_id = libraries.id LIMIT 1), 0) DESC",
            [(int) $mr->user_id]
        )->orderBy('library_name', 'asc');
        [$items, $pagination] = $this->paginateQuery($query, $request, 100);

        $ratingMap = MrRating::summaryMapFor(MrRating::TYPE_LIBRARY, $items->pluck('id')->all(), (int) $mr->user_id);

        $data = $items->map(function ($library) use ($ratingMap) {
            $rating = $ratingMap[(int) $library->id] ?? ['my_rating' => null, 'avg_rating' => 0.0, 'rating_count' => 0];

            return [
                'id'            => $library->id,
                'name'          => $library->library_name,
                'library_name'  => $library->library_name,
                'owner_name'    => $library->owner_name,
                'lib_type'      => $library->lib_type,
                // 'code'          => $library->code,
                // 'email'         => $library->email,
                'phone'         => $library->phone,
                'address'       => $library->address,
                'upazila_id'    => $library->upazila_id,
                'upazila_name'  => $library->upazila?->upazila_name ?? '',
                'district_id'   => $library->district_id,
                'district_name' => $library->district?->district_name ?? '',
                'division_id'   => $library->division_id,
                'division_name' => $library->division?->name ?? ($library->division?->bn_name ?? ''),
                'my_rating'     => $rating['my_rating'],
                'avg_rating'    => $rating['avg_rating'],
                'rating_count'  => $rating['rating_count'],
            ];
        })->values();

        return response()->json([
            'success'    => true,
            'message'    => 'Libraries fetched successfully.',
            'mr_id'      => $mr->id,
            'data'       => $data,
            'pagination' => $pagination,
        ]);
    }

    /**
     * Resolve the authenticated MarketingRepresentative and all upazila IDs assigned to them.
     *
     * @return array{mr: MarketingRepresentative, assigned_upazila_ids: int[]}|JsonResponse
     */
    private function resolveAuthMrScope(): array|JsonResponse
    {
        $authUser = auth('sanctum')->user() ?? auth()->user();
        $mr       = $authUser
            ? MarketingRepresentative::query()->with('territories')->where('user_id', $authUser->id)->first()
            : null;

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $territoryIds = $mr->territories->pluck('upazila_id')->filter()->all();
        if ($mr->upazila_id) {
            $territoryIds[] = $mr->upazila_id;
        }

        $assignedUpazilaIds = array_values(array_unique(array_map('intval', array_filter($territoryIds))));

        return [
            'mr'                   => $mr,
            'assigned_upazila_ids' => $assignedUpazilaIds,
        ];
    }

    /**
     * Narrow assigned upazila IDs to the requested upazila_id when provided (rejecting unassigned IDs).
     *
     * @param  int[]  $assignedUpazilaIds
     * @return int[]
     */
    private function resolveTargetUpazilaIds(Request $request, array $assignedUpazilaIds): array
    {
        if (empty($assignedUpazilaIds)) {
            return [];
        }

        if ($request->filled('upazila_id')) {
            $upazilaId = (int) $request->input('upazila_id');
            return in_array($upazilaId, $assignedUpazilaIds, true) ? [$upazilaId] : [];
        }

        return $assignedUpazilaIds;
    }

    private function paginateQuery($query, Request $request, int $defaultPerPage): array
    {
        $perPage   = min(max((int) $request->input('per_page', $defaultPerPage), 1), 1500);
        $paginator = $query->paginate($perPage);

        return [
            collect($paginator->items()),
            [
                'current_page'  => $paginator->currentPage(),
                'last_page'     => $paginator->lastPage(),
                'per_page'      => $paginator->perPage(),
                'total'         => $paginator->total(),
                'from'          => $paginator->firstItem(),
                'to'            => $paginator->lastItem(),
                'next_page_url' => $paginator->nextPageUrl(),
                'prev_page_url' => $paginator->previousPageUrl(),
            ],
        ];
    }

    private function emptyPaginatedResponse(string $message, ?int $mrId = null): JsonResponse
    {
        return response()->json([
            'success'    => true,
            'message'    => $message,
            'mr_id'      => $mrId,
            'data'       => [],
            'pagination' => [
                'current_page' => 1,
                'last_page'    => 1,
                'per_page'     => 0,
                'total'        => 0,
                'from'         => null,
                'to'           => null,
            ],
        ]);
    }
}
