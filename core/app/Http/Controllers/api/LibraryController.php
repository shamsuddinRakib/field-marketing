<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\backend\Library;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LibraryController extends Controller
{
    /**
     * Active libraries list (dropdown / search for the app).
     */
    public function index(Request $request)
    {
        $query = Library::query()
            ->with(['upazila', 'district', 'division'])
            ->where('status', 1);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('library_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('lib_type', 'like', "%{$search}%")
                    // ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('lib_type')) {
            $libType = strtolower(trim((string) $request->input('lib_type')));
            if (in_array($libType, ['wholesaler', 'retailer', 'agent'], true)) {
                $query->where('lib_type', $libType);
            }
        }

        $libraries = $query->orderBy('library_name')->get();

        return response()->json([
            'success' => true,
            'message' => 'Libraries fetched successfully.',
            'data'    => $libraries->map(fn ($library) => $this->formatLibrary($library)),
        ]);
    }

    /**
     * Create a new library (from MR mobile app).
     */
    public function store(Request $request)
    {
        if ($request->filled('phone')) {
            $normalizedPhone = $this->normalizePhone((string) $request->input('phone'));
            if ($normalizedPhone !== '') {
                $request->merge(['phone' => $normalizedPhone]);
            }
        }

        $validated = $request->validate([
            'library_name' => ['required', 'string', 'max:191'],
            'owner_name'   => ['nullable', 'string', 'max:191'],
            'lib_type'     => ['nullable', Rule::in(['wholesaler', 'retailer', 'agent'])],
            // 'code'         => ['nullable', 'string', 'max:100', 'unique:libraries,code'],
            // 'email'        => ['nullable', 'email', 'max:191'],
            'phone'        => ['required', 'string', 'max:50', Rule::unique('libraries', 'phone')->whereNull('deleted_at')],
            'upazila_id'   => ['nullable', 'integer', 'exists:upazilas,id'],
            'district_id'  => ['nullable', 'integer', 'exists:districts,district_id'],
            'division_id'  => ['nullable', 'integer', 'exists:divisions,id'],
            'address'      => ['nullable', 'string', 'max:1000'],
        ], [
            'phone.unique' => 'This phone number already exists for another library.',
        ]);

        $libraryData = $validated;

        // Auto-resolve District and Division from Upazila if provided (matches DailyVisitController pattern)
        if (!empty($libraryData['upazila_id']) && (empty($libraryData['district_id']) || empty($libraryData['division_id']))) {
            $upazila = Upazila::with('upazila_district')->find($libraryData['upazila_id']);
            if ($upazila && $upazila->upazila_district) {
                $libraryData['district_id'] = $libraryData['district_id'] ?? $upazila->upazila_district->district_id;
                $libraryData['division_id'] = $libraryData['division_id'] ?? $upazila->upazila_district->district_division_id;
            }
        }

        $libraryData['status'] = 1;
        $library = Library::create($libraryData);
        $library->load(['upazila', 'district', 'division']);

        return response()->json([
            'success' => true,
            'message' => 'Library created successfully.',
            'data'    => array_merge($this->formatLibrary($library), [
                'status' => (bool) $library->status,
            ]),
        ], 201);
    }

    private function formatLibrary(Library $library): array
    {
        return [
            'id'            => $library->id,
            'name'          => $library->library_name,
            'owner_name'    => $library->owner_name,
            'lib_type'      => $library->lib_type,
            // 'code'       => $library->code,
            // 'email'      => $library->email,
            'phone'         => $library->phone,
            'address'       => $library->address,
            'upazila_id'    => $library->upazila_id,
            'upazila_name'  => $library->upazila?->upazila_name ?? '',
            'district_id'   => $library->district_id,
            'district_name' => $library->district?->district_name ?? '',
            'division_id'   => $library->division_id,
            'division_name' => $library->division?->name ?? ($library->division?->bn_name ?? ''),
        ];
    }

    private function normalizePhone(?string $rawPhone): string
    {
        $digits = preg_replace('/[^\d]/', '', trim((string) $rawPhone));
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            return '0' . substr($digits, 3);
        }
        if (str_starts_with($digits, '00880') && strlen($digits) === 15) {
            return '0' . substr($digits, 5);
        }
        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            return '0' . $digits;
        }

        return $digits;
    }
}
