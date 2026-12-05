<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InstituitionResource;
use App\Models\backend\Institution;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;

class InstitutionController extends Controller
{
    /**
     * Active institutions list (dropdown / search for the app).
     */
    // public function index(Request $request)
    // {
    //     $query = Institution::query()->where('status', 1);

    //     if ($request->filled('search')) {
    //         $search = $request->input('search');
    //         $query->where(function ($q) use ($search) {
    //             $q->where('institution_name', 'like', "%{$search}%")
    //                 ->orWhere('code', 'like', "%{$search}%")
    //                 ->orWhere('phone', 'like', "%{$search}%")
    //                 ->orWhere('address', 'like', "%{$search}%");
    //         });
    //     }

    //     $institutions = $query->orderBy('institution_name')->get();

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Institutions fetched successfully.',
    //         'data' => $institutions->map(fn($institution) => [
    //             'id' => $institution->id,
    //             'name' => $institution->institution_name,
    //             'code' => $institution->code,
    //             'email' => $institution->email,
    //             'phone' => $institution->phone,
    //             'address' => $institution->address,
    //         ]),
    //     ]);
    // }


    public function index(Request $request)
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        $query = Institution::query()
            ->with(['upazila', 'district', 'division'])
            ->where('status', 1);

        if ($request->filled('upazila_id')) {
            $upazilaId = $request->upazila_id;
            $query->where(function ($q) use ($upazilaId) {
                $q->where('upazila_id', $upazilaId)
                  ->orWhereHas('teachers', fn($t) => $t->where('upazila_id', $upazilaId));
            });
        }

        if ($request->filled('district_id')) {
            $query->where('district_id', $request->district_id);
        }

        if ($request->filled('division_id')) {
            $query->where('division_id', $request->division_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('institution_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhereHas('upazila', function ($subQuery) use ($search) {
                        $subQuery->where('upazila_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('district', function ($subQuery) use ($search) {
                        $subQuery->where('district_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('division', function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $institutions = $query
            ->orderBy('institution_name')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Institutions fetched successfully.',
            'data' => InstituitionResource::collection(
                $institutions->items()
            ),
            'pagination' => [
                'current_page' => $institutions->currentPage(),
                'last_page' => $institutions->lastPage(),
                'per_page' => $institutions->perPage(),
                'total' => $institutions->total(),
                'next_page_url' => $institutions->nextPageUrl(),
                'prev_page_url' => $institutions->previousPageUrl(),
            ],
        ]);
    }

    /**
     * Create a new institution (from MR mobile app).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'institution_name' => ['required', 'string', 'max:191'],
            'code'             => ['nullable', 'string', 'max:100', 'unique:institutions,code'],
            'email'            => ['nullable', 'email', 'max:191'],
            'upazila_id'       => ['nullable', 'integer', 'exists:upazilas,id'],
            'district_id'      => ['nullable', 'integer', 'exists:districts,district_id'],
            'division_id'      => ['nullable', 'integer', 'exists:divisions,id'],
            'address'          => ['nullable', 'string', 'max:1000'],
        ]);

        $institutionData = $validated;

        // Auto-resolve District and Division from Upazila if provided
        if (!empty($institutionData['upazila_id']) && (empty($institutionData['district_id']) || empty($institutionData['division_id']))) {
            $upazila = Upazila::with('upazila_district')->find($institutionData['upazila_id']);
            if ($upazila && $upazila->upazila_district) {
                $institutionData['district_id'] = $institutionData['district_id'] ?? $upazila->upazila_district->district_id;
                $institutionData['division_id'] = $institutionData['division_id'] ?? $upazila->upazila_district->district_division_id;
            }
        }

        $institutionData['status'] = 1;
        $institution = Institution::create($institutionData);
        $institution->load(['upazila', 'district', 'division']);

        return response()->json([
            'success' => true,
            'message' => 'Institution created successfully.',
            'data'    => new InstituitionResource($institution),
        ], 201);
    }
}
