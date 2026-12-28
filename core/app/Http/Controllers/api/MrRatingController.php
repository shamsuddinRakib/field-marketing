<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MrRatingResource;
use App\Models\backend\Institution;
use App\Models\backend\Library;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\MrRating;
use App\Models\backend\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MrRatingController extends Controller
{
    /**
     * List ratings submitted by the authenticated MR (ordered highest rating first).
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'rateable_type'  => ['nullable', 'string', 'in:library,institution,teacher'],
            'rateable_id'    => ['nullable', 'integer', 'min:1'],
            'upazila_id'     => ['nullable', 'integer', 'min:1'],
            'institution_id' => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $userId = auth('sanctum')->id() ?: auth()->id();
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $perPage       = min(max((int) $request->input('per_page', 20), 1), 100);
        $rateableType  = $request->input('rateable_type');
        $upazilaId     = $request->filled('upazila_id') ? (int) $request->input('upazila_id') : null;
        $institutionId = $request->filled('institution_id') ? (int) $request->input('institution_id') : null;

        $query = MrRating::query()
            ->where('user_id', (int) $userId)
            ->when($rateableType, fn ($q) => $q->where('rateable_type', $rateableType))
            ->when($request->filled('rateable_id'), fn ($q) => $q->where('rateable_id', (int) $request->input('rateable_id')));

        if ($upazilaId !== null || $institutionId !== null) {
            $query->where(function ($outer) use ($upazilaId, $institutionId) {
                $outer->where(function ($q) use ($upazilaId, $institutionId) {
                    $q->where('rateable_type', MrRating::TYPE_LIBRARY);
                    if ($institutionId !== null) {
                        $q->whereRaw('1 = 0');
                    } elseif ($upazilaId !== null) {
                        $q->whereIn('rateable_id', Library::where('upazila_id', $upazilaId)->select('id'));
                    }
                })->orWhere(function ($q) use ($upazilaId, $institutionId) {
                    $q->where('rateable_type', MrRating::TYPE_INSTITUTION);
                    if ($institutionId !== null) {
                        $q->where('rateable_id', $institutionId);
                    } elseif ($upazilaId !== null) {
                        $q->whereIn('rateable_id', Institution::where('upazila_id', $upazilaId)->select('id'));
                    }
                })->orWhere(function ($q) use ($upazilaId, $institutionId) {
                    $q->where('rateable_type', MrRating::TYPE_TEACHER);
                    $tQuery = Teacher::query()
                        ->when($institutionId !== null, fn ($tq) => $tq->where('institution_id', $institutionId))
                        ->when($upazilaId !== null, function ($tq) use ($upazilaId) {
                            $tq->where(function ($sub) use ($upazilaId) {
                                $sub->where('upazila_id', $upazilaId)
                                    ->orWhereHas('institution', fn ($iq) => $iq->where('upazila_id', $upazilaId));
                            });
                        });
                    $q->whereIn('rateable_id', $tQuery->select('id'));
                });
            });
        }

        $query->orderByDesc('rating')
            ->orderByDesc('updated_at');

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Ratings fetched successfully.',
            'data'    => MrRatingResource::collection($paginator->getCollection()),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /**
     * Submit or update a 1-5 star rating for a Library, Institution, or Teacher inside the MR's assigned upazilas.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rateable_type' => ['required', 'string', 'in:library,institution,teacher'],
            'rateable_id'   => ['required', 'integer', 'min:1'],
            'rating'        => ['required', 'integer', 'min:1', 'max:5'],
            'note'          => ['nullable', 'string', 'max:1000'],
        ]);

        $user = auth('sanctum')->user() ?: auth()->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $mr = MarketingRepresentative::with('territories:id,marketing_representative_id,upazila_id')
            ->where('user_id', $user->id)
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $assignedUpazilaIds = $mr->territories
            ->pluck('upazila_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $type     = $validated['rateable_type'];
        $targetId = (int) $validated['rateable_id'];

        $accessCheck = $this->checkEntityTerritoryAccess($type, $targetId, $assignedUpazilaIds);
        if ($accessCheck instanceof JsonResponse) {
            return $accessCheck;
        }

        $existing = MrRating::where([
            'user_id'       => (int) $user->id,
            'rateable_type' => $type,
            'rateable_id'   => $targetId,
        ])->first();

        $rating = MrRating::updateOrCreate(
            [
                'user_id'       => (int) $user->id,
                'rateable_type' => $type,
                'rateable_id'   => $targetId,
            ],
            [
                'rating' => (int) $validated['rating'],
                'note'   => $validated['note'] ?? null,
            ]
        );

        $summary = MrRating::summaryMapFor($type, [$targetId], (int) $user->id)[$targetId] ?? [
            'my_rating'    => (int) $rating->rating,
            'avg_rating'   => (float) $rating->rating,
            'rating_count' => 1,
        ];

        return response()->json([
            'success' => true,
            'message' => $existing ? 'Rating updated successfully.' : 'Rating submitted successfully.',
            'data'    => new MrRatingResource($rating),
            'summary' => $summary,
        ], $existing ? 200 : 201);
    }

    /**
     * Ensure target entity exists and belongs to the MR's assigned upazilas.
     */
    protected function checkEntityTerritoryAccess(string $type, int $targetId, array $assignedUpazilaIds): ?JsonResponse
    {
        if ($type === MrRating::TYPE_LIBRARY) {
            $entity = Library::where('id', $targetId)->where('status', 1)->first();
            if (!$entity) {
                return response()->json(['success' => false, 'message' => 'Library not found.'], 404);
            }
            if (empty($assignedUpazilaIds) || !in_array((int) $entity->upazila_id, $assignedUpazilaIds, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected library is outside your assigned upazila territory.',
                ], 403);
            }
            return null;
        }

        if ($type === MrRating::TYPE_INSTITUTION) {
            $entity = Institution::where('id', $targetId)->where('status', 1)->first();
            if (!$entity) {
                return response()->json(['success' => false, 'message' => 'Institution not found.'], 404);
            }
            $inTerritory = !empty($assignedUpazilaIds) && (
                in_array((int) $entity->upazila_id, $assignedUpazilaIds, true)
                || $entity->teachers()->whereIn('upazila_id', $assignedUpazilaIds)->exists()
            );
            if (!$inTerritory) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected institution is outside your assigned upazila territory.',
                ], 403);
            }
            return null;
        }

        $entity = Teacher::with('institution:id,upazila_id')->where('id', $targetId)->where('status', 1)->first();
        if (!$entity) {
            return response()->json(['success' => false, 'message' => 'Teacher not found.'], 404);
        }
        $inTerritory = !empty($assignedUpazilaIds) && (
            in_array((int) $entity->upazila_id, $assignedUpazilaIds, true)
            || ($entity->institution && in_array((int) $entity->institution->upazila_id, $assignedUpazilaIds, true))
        );
        if (!$inTerritory) {
            return response()->json([
                'success' => false,
                'message' => 'Selected teacher is outside your assigned upazila territory.',
            ], 403);
        }

        return null;
    }
}
