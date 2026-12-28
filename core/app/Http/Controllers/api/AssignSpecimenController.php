<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssignSpecimenResource;
use App\Models\backend\AssignSpecimen;
use App\Models\backend\CourseClass;
use App\Models\backend\CurrentStock;
use App\Models\backend\Department;
use App\Models\backend\Institution;
use App\Models\backend\Library;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\Product;
use App\Models\backend\StockLedger;
use App\Models\backend\Subject;
use App\Models\backend\Teacher;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AssignSpecimenController extends Controller
{
    /**
     * Return all specimen/product deliveries made by the authenticated MR
     * with pagination and optional filters.
     */
    public function index(Request $request)
    {
        $mr = MarketingRepresentative::where('user_id', auth()->id())
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $query = AssignSpecimen::with($this->relations())
            ->where('user_id', auth()->id());

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('visit_type')) {
            if ($request->visit_type === AssignSpecimen::VISIT_TYPE_VISIT_ONLY) {
                $query->where('visit_type', AssignSpecimen::VISIT_TYPE_VISIT_ONLY);
            } elseif ($request->visit_type === AssignSpecimen::VISIT_TYPE_SPECIMEN) {
                $query->where(function ($vq) {
                    $vq->where('visit_type', AssignSpecimen::VISIT_TYPE_SPECIMEN)
                        ->orWhereNull('visit_type');
                });
            }
        }

        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->filled('library_id')) {
            $query->where('library_id', $request->library_id);
        }

        if ($request->filled('institution_id') && Schema::hasColumn('assign_specimens', 'institution_id')) {
            $query->where('institution_id', $request->institution_id);
        }

        if ($request->filled('assign_inst_type')) {
            $query->where('assign_inst_type', $request->assign_inst_type);
        }

        if ($request->filled('visit_date')) {
            $query->whereDate(DB::raw('COALESCE(visit_date, DATE(created_at))'), $request->visit_date);
        }

        if ($request->filled('from_date')) {
            $query->whereDate(DB::raw('COALESCE(visit_date, DATE(created_at))'), '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate(DB::raw('COALESCE(visit_date, DATE(created_at))'), '<=', $request->to_date);
        }

        if ($request->filled('upazila_id')) {
            $query->where('upazila_id', $request->upazila_id);
        }

        if ($request->filled('district_id')) {
            $query->where('district_id', $request->district_id);
        }

        if ($request->filled('division_id')) {
            $query->where('division_id', $request->division_id);
        }

        if ($request->filled('category_id')) {
            $query->whereHas('items.product', function ($pq) use ($request) {
                $pq->where('category_id', $request->category_id);
            });
        }

        if ($request->filled('subcategory_id')) {
            $query->whereHas('items.product', function ($pq) use ($request) {
                $pq->where('subcategory_id', $request->subcategory_id);
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('note', 'like', "%{$search}%")
                    ->orWhere('id', $search)
                    ->orWhereHas('items.product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('product_code', 'like', "%{$search}%")
                            ->orWhere('edition', 'like', "%{$search}%");
                    })
                    ->orWhereHas('teacher', function ($tq) use ($search) {
                        $tq->where('teacher_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('library', function ($lq) use ($search) {
                        $lq->where('library_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $specimens = $query
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Assign specimens fetched successfully.',
            'data' => AssignSpecimenResource::collection($specimens->items()),
            'pagination' => [
                'current_page' => $specimens->currentPage(),
                'per_page' => $specimens->perPage(),
                'total' => $specimens->total(),
                'last_page' => $specimens->lastPage(),
                'from' => $specimens->firstItem(),
                'to' => $specimens->lastItem(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $mr = MarketingRepresentative::with('territories')
            ->where('user_id', auth()->id())
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $this->normalizeStorePayload($request);

        $visitType  = $this->resolveVisitType($request);
        $itemsRules = $visitType === AssignSpecimen::VISIT_TYPE_SPECIMEN
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        $data = $request->validate([
            'visit_type'                     => ['nullable', 'string', 'in:' . AssignSpecimen::VISIT_TYPE_SPECIMEN . ',' . AssignSpecimen::VISIT_TYPE_VISIT_ONLY],
            'customer_type'                  => ['nullable', 'string', 'in:teacher,library,institution'],
            'teacher_id'                     => ['nullable', 'integer', Rule::exists('teachers', 'id')->whereNull('deleted_at')],
            'library_id'                     => ['nullable', 'integer', Rule::exists('libraries', 'id')->whereNull('deleted_at')],
            'institution_id'                 => ['nullable', 'integer', Rule::exists('institutions', 'id')->whereNull('deleted_at')],

            // Inline New Institution (when institution does not exist yet)
            'new_institution'                    => ['nullable', 'array'],
            'new_institution.institution_name'   => ['required_with:new_institution', 'string', 'max:191'],
            'new_institution.code'               => ['nullable', 'string', 'max:100', 'unique:institutions,code'],
            'new_institution.email'              => ['nullable', 'email', 'max:191'],
            'new_institution.upazila_id'         => ['nullable', 'integer', 'exists:upazilas,id'],
            'new_institution.district_id'        => ['nullable', 'integer', 'exists:districts,district_id'],
            'new_institution.division_id'        => ['nullable', 'integer', 'exists:divisions,id'],
            'new_institution.address'            => ['nullable', 'string', 'max:1000'],

            // Inline New Teacher (can reference existing institution_id or newly created new_institution)
            'new_teacher'                    => ['nullable', 'array'],
            'new_teacher.teacher_name'       => ['required_with:new_teacher', 'string', 'max:191'],
            'new_teacher.phone'              => ['nullable', 'string', 'max:20'],
            'new_teacher.institution_id'     => ['nullable', 'integer', Rule::exists('institutions', 'id')->whereNull('deleted_at')],
            'new_teacher.designation'        => ['nullable', 'string', 'max:100'],
            'new_teacher.department'         => ['nullable', 'string', 'max:100'],
            'new_teacher.subject'            => ['nullable'],
            'new_teacher.class_name'         => ['nullable'],
            'new_teacher.upazila_id'         => ['nullable', 'integer', 'exists:upazilas,id'],
            'new_teacher.district_id'        => ['nullable', 'integer', 'exists:districts,district_id'],
            'new_teacher.division_id'        => ['nullable', 'integer', 'exists:divisions,id'],
            'new_teacher.address'            => ['nullable', 'string', 'max:255'],

            // Inline New Library
            'new_library'                    => ['nullable', 'array'],
            'new_library.library_name'       => ['required_with:new_library', 'string', 'max:191'],
            'new_library.owner_name'         => ['nullable', 'string', 'max:191'],
            'new_library.lib_type'           => ['nullable', Rule::in(['wholesaler', 'retailer', 'agent'])],
            // 'new_library.code'               => ['nullable', 'string', 'max:100', 'unique:libraries,code'],
            // 'new_library.email'              => ['nullable', 'email', 'max:191'],
            'new_library.phone'              => ['required_with:new_library', 'string', 'max:50', Rule::unique('libraries', 'phone')->whereNull('deleted_at')],
            'new_library.upazila_id'         => ['nullable', 'integer', 'exists:upazilas,id'],
            'new_library.district_id'        => ['nullable', 'integer', 'exists:districts,district_id'],
            'new_library.division_id'        => ['nullable', 'integer', 'exists:divisions,id'],
            'new_library.address'            => ['nullable', 'string', 'max:1000'],

            'assign_inst_type'   => ['nullable', 'string', 'in:school,college,coaching,batch'],
            'upazila_id'         => ['nullable', 'integer', 'exists:upazilas,id'],
            'district_id'        => ['nullable', 'integer', 'exists:districts,district_id'],
            'division_id'        => ['nullable', 'integer', 'exists:divisions,id'],
            'address'            => ['nullable', 'string', 'max:255'],
            'visit_date'         => ['nullable', 'date_format:Y-m-d'],
            'latitude'           => ['nullable', 'numeric'],
            'longitude'          => ['nullable', 'numeric'],
            'note'               => ['nullable', 'string', 'max:255'],
            // 'attachment'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'attachment'         => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'items'              => $itemsRules,
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['required_with:items', 'integer', 'min:1'],
        ]);

        $hasTeacherId     = !empty($data['teacher_id']);
        $hasNewTeacher    = !empty($data['new_teacher']);
        $hasLibraryId     = !empty($data['library_id']);
        $hasNewLibrary    = !empty($data['new_library']);
        $hasInstitutionId = !empty($data['institution_id']);
        $hasNewInst       = !empty($data['new_institution']);

        if ($hasTeacherId && $hasNewTeacher) {
            return $this->recipientError('Provide either teacher_id or new_teacher, not both.');
        }
        if ($hasLibraryId && $hasNewLibrary) {
            return $this->recipientError('Provide either library_id or new_library, not both.');
        }
        if ($hasInstitutionId && $hasNewInst) {
            return $this->recipientError('Provide either institution_id or new_institution, not both.');
        }

        $hasTeacher     = $hasTeacherId || $hasNewTeacher;
        $hasLibrary     = $hasLibraryId || $hasNewLibrary;
        $hasInstitution = $hasInstitutionId || $hasNewInst;

        if ($hasLibrary && ($hasTeacher || $hasInstitution)) {
            return $this->recipientError('Please select or create either a library or a teacher/institution, not both.');
        }
        if ($hasTeacherId && $hasInstitution) {
            return $this->recipientError('Do not provide institution details alongside an existing teacher_id.');
        }
        if (!$hasTeacher && !$hasLibrary && !$hasInstitution) {
            return $this->recipientError('Exactly one recipient is required: existing ID (teacher_id, library_id, institution_id) or new customer details (new_teacher, new_library, new_institution).');
        }

        // if ($hasLibrary && !$request->hasFile('attachment')) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Attachment is required when recipient type is library.',
        //         'errors'  => [
        //             'attachment' => ['Attachment is required when recipient type is library.'],
        //         ],
        //     ], 422);
        // }

        if ($territoryError = $this->validateTerritoryAccess($data, $mr)) {
            return $territoryError;
        }

        // Merge duplicate product items by summing quantity (only when giving specimens)
        $merged = [];
        if ($visitType === AssignSpecimen::VISIT_TYPE_SPECIMEN && !empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $pid = (int) $item['product_id'];
                $merged[$pid] = ($merged[$pid] ?? 0) + (int) $item['quantity'];
            }
        }

        // Verify MR has sufficient stock in hand BEFORE creating any new records
        $userId = auth()->id();
        if ($stockError = $this->validateSpecimenStock($merged, $userId)) {
            return $stockError;
        }

        $assignedUpazilaIds = $this->resolveAssignedUpazilaIds($mr);
        $defaultUpazilaId   = $mr->upazila_id ? (int) $mr->upazila_id : ($assignedUpazilaIds[0] ?? null);

        $specimen = DB::transaction(function () use ($request, $data, $merged, $userId, $visitType, $defaultUpazilaId) {
            $teacherId     = !empty($data['teacher_id']) ? (int) $data['teacher_id'] : null;
            $libraryId     = !empty($data['library_id']) ? (int) $data['library_id'] : null;
            $institutionId = !empty($data['institution_id']) ? (int) $data['institution_id'] : null;

            $topLocation = [
                'upazila_id'  => $data['upazila_id'] ?? $defaultUpazilaId,
                'district_id' => $data['district_id'] ?? null,
                'division_id' => $data['division_id'] ?? null,
                'address'     => $data['address'] ?? null,
            ];

            // 1) Create new institution first if provided
            if (!empty($data['new_institution'])) {
                $createdInstitution = $this->createInlineInstitution($data['new_institution'], $topLocation);
                $institutionId      = $createdInstitution->id;
            }

            // 2) Create new teacher if provided (linking new/selected institution_id when present)
            if (!empty($data['new_teacher'])) {
                $createdTeacher = $this->createInlineTeacher($data['new_teacher'], $institutionId, $topLocation);
                $teacherId      = $createdTeacher->id;
                // When assigning to a teacher, specimen links to teacher_id (matching existing store contract)
                $institutionId  = null;
            }

            // 3) Create new library if provided
            if (!empty($data['new_library'])) {
                $createdLibrary = $this->createInlineLibrary($data['new_library'], $topLocation);
                $libraryId      = $createdLibrary->id;
            }

            $assignInstType = $teacherId ? ($data['assign_inst_type'] ?? null) : null;

            if ($teacherId && empty($assignInstType)) {
                $t              = Teacher::with('institution')->find($teacherId);
                $assignInstType = $this->autoDetectInstType($t?->institution?->institution_name);
            }

            $upazilaId  = $data['upazila_id'] ?? null;
            $districtId = $data['district_id'] ?? null;
            $divisionId = $data['division_id'] ?? null;
            $address    = $data['address'] ?? null;

            // Auto-resolve location from recipient if not provided at top level
            if ($teacherId && (!$upazilaId || !$districtId || !$divisionId || !$address)) {
                $teacher = Teacher::with('institution')->find($teacherId);
                if ($teacher) {
                    $upazilaId  = $upazilaId ?? ($teacher->upazila_id ?? $teacher->institution?->upazila_id);
                    $districtId = $districtId ?? ($teacher->district_id ?? $teacher->institution?->district_id);
                    $divisionId = $divisionId ?? ($teacher->division_id ?? $teacher->institution?->division_id);
                    $address    = $address ?? ($teacher->address ?: $teacher->institution?->address);
                }
            } elseif ($libraryId && (!$upazilaId || !$districtId || !$divisionId || !$address)) {
                $library = Library::find($libraryId);
                if ($library) {
                    $upazilaId  = $upazilaId ?? $library->upazila_id;
                    $districtId = $districtId ?? $library->district_id;
                    $divisionId = $divisionId ?? $library->division_id;
                    $address    = $address ?? $library->address;
                }
            } elseif ($institutionId && (!$upazilaId || !$districtId || !$divisionId || !$address)) {
                $institution = Institution::find($institutionId);
                if ($institution) {
                    $upazilaId  = $upazilaId ?? $institution->upazila_id;
                    $districtId = $districtId ?? $institution->district_id;
                    $divisionId = $divisionId ?? $institution->division_id;
                    $address    = $address ?? $institution->address;
                }
            }

            $payload = [
                'user_id'          => $userId,
                'teacher_id'       => $teacherId,
                'library_id'       => $libraryId,
                'assign_inst_type' => $assignInstType,
                'upazila_id'       => $upazilaId,
                'district_id'      => $districtId,
                'division_id'      => $divisionId,
                'address'          => $address,
                'visit_date'       => $data['visit_date'] ?? now()->toDateString(),
                'latitude'         => $data['latitude'] ?? null,
                'longitude'        => $data['longitude'] ?? null,
                'note'             => $data['note'] ?? null,
                'status'           => 'approved',
            ];

            if ($request->hasFile('attachment') && Schema::hasColumn('assign_specimens', 'attachment')) {
                $payload['attachment'] = uploadFile($request->file('attachment'), 'assign_specimen/attachments');
            }

            if (Schema::hasColumn('assign_specimens', 'visit_type')) {
                $payload['visit_type'] = $visitType;
            }

            if ($institutionId && Schema::hasColumn('assign_specimens', 'institution_id')) {
                $payload['institution_id'] = $institutionId;
            }

            $specimen = AssignSpecimen::create($payload);

            if (!empty($merged)) {
                foreach ($merged as $productId => $qty) {
                    $specimen->items()->create([
                        'product_id' => $productId,
                        'quantity'   => $qty,
                    ]);

                    $stock = CurrentStock::where('user_id', $userId)
                        ->where('product_id', $productId)
                        ->first();

                    if ($stock) {
                        $stock->decrement('specimen_stock', $qty);
                        $stock->current_stock = (int) $stock->specimen_stock + (int) $stock->sale_stock;
                        $stock->save();
                    }

                    StockLedger::create([
                        'ref_type'   => 'Assign',
                        'ref_id'     => $specimen->id,
                        'product_id' => $productId,
                        'stock_type' => 'specimen',
                        'quantity'   => $qty,
                        'direction'  => 'OUT',
                        'note'       => $specimen->note ?? '',
                    ]);
                }
            }

            return $specimen;
        });

        $specimen->load($this->relations());

        return response()->json([
            'success' => true,
            'message' => $visitType === AssignSpecimen::VISIT_TYPE_VISIT_ONLY
                ? 'Visit recorded successfully.'
                : 'Assign specimen created successfully.',
            'data' => new AssignSpecimenResource($specimen),
        ], 201);
    }

    public function show($id)
    {
        $mr = MarketingRepresentative::where('user_id', auth()->id())
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $specimen = AssignSpecimen::with($this->relations())
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$specimen) {
            return response()->json([
                'success' => false,
                'message' => 'Assign specimen not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Assign specimen fetched successfully.',
            'data' => new AssignSpecimenResource($specimen),
        ]);
    }

    public function update(Request $request, $id)
    {
        $mr = MarketingRepresentative::with('territories')
            ->where('user_id', auth()->id())
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        // Backward-compatible input normalization for items
        if (!$request->has('items') && $request->has('product_items')) {
            $request->merge(['items' => $request->input('product_items')]);
        } elseif (!$request->has('items') && $request->filled('product_id')) {
            $request->merge([
                'items' => [
                    [
                        'product_id' => $request->input('product_id'),
                        'quantity'   => $request->input('quantity', 1),
                    ],
                ],
            ]);
        }

        // Normalize 0, "0", or empty string IDs to null for smooth mobile integration
        $idFields = ['teacher_id', 'library_id', 'institution_id', 'upazila_id', 'district_id', 'division_id'];
        foreach ($idFields as $field) {
            if ($request->has($field)) {
                $val = $request->input($field);
                if ($val === 0 || $val === '0' || $val === '' || $val === null) {
                    $request->merge([$field => null]);
                }
            }
        }

        $visitType  = $this->resolveVisitType($request);
        $itemsRules = $visitType === AssignSpecimen::VISIT_TYPE_SPECIMEN
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        $data = $request->validate([
            'visit_type'         => ['nullable', 'string', 'in:' . AssignSpecimen::VISIT_TYPE_SPECIMEN . ',' . AssignSpecimen::VISIT_TYPE_VISIT_ONLY],
            'customer_type'      => ['nullable', 'string', 'in:teacher,library,institution'],
            'teacher_id'         => ['nullable', 'integer', Rule::exists('teachers', 'id')->whereNull('deleted_at')],
            'library_id'         => ['nullable', 'integer', Rule::exists('libraries', 'id')->whereNull('deleted_at')],
            'institution_id'     => ['nullable', 'integer', Rule::exists('institutions', 'id')->whereNull('deleted_at')],
            'assign_inst_type'   => ['nullable', 'string', 'in:school,college,coaching,batch'],
            'upazila_id'         => ['nullable', 'integer', 'exists:upazilas,id'],
            'district_id'        => ['nullable', 'integer', 'exists:districts,district_id'],
            'division_id'        => ['nullable', 'integer', 'exists:divisions,id'],
            'address'            => ['nullable', 'string', 'max:255'],
            'visit_date'         => ['nullable', 'date_format:Y-m-d'],
            'latitude'           => ['nullable', 'numeric'],
            'longitude'          => ['nullable', 'numeric'],
            'note'               => ['nullable', 'string', 'max:255'],
            // 'attachment'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'attachment'         => [!empty($specimen->attachment) ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'items'              => $itemsRules,
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['required_with:items', 'integer', 'min:1'],
        ]);

        $recipientCount = count(array_filter([
            $data['teacher_id'] ?? null,
            $data['library_id'] ?? null,
            $data['institution_id'] ?? null,
        ]));

        if ($recipientCount !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Exactly one recipient is required: teacher_id, library_id or institution_id.',
                'errors' => [
                    'recipient' => [
                        'Provide exactly one recipient ID.',
                    ],
                ],
            ], 422);
        }

        $specimen = AssignSpecimen::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$specimen) {
            return response()->json([
                'success' => false,
                'message' => 'Assign specimen not found.',
            ], 404);
        }

        // Approved assign specimens cannot be edited once assigned and stock is deducted
        if ($specimen->status === 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Approved assign specimens cannot be edited.',
            ], 403);
        }

        if ($territoryError = $this->validateTerritoryAccess($data, $mr)) {
            return $territoryError;
        }

        $teacherId = !empty($data['teacher_id']) ? $data['teacher_id'] : null;
        $libraryId = !empty($data['library_id']) ? $data['library_id'] : null;
        $institutionId = !empty($data['institution_id']) ? $data['institution_id'] : null;
        $assignInstType = $teacherId ? ($data['assign_inst_type'] ?? null) : null;

        if ($teacherId && empty($assignInstType)) {
            $t = Teacher::with('institution')->find($teacherId);
            $assignInstType = $this->autoDetectInstType($t?->institution?->institution_name);
        }

        $upazilaId = $data['upazila_id'] ?? null;
        $districtId = $data['district_id'] ?? null;
        $divisionId = $data['division_id'] ?? null;
        $address = $data['address'] ?? null;

        // Auto-resolve location from recipient if not provided
        if ($teacherId && (!$upazilaId || !$districtId || !$divisionId || !$address)) {
            $teacher = Teacher::with('institution')->find($teacherId);
            if ($teacher) {
                $upazilaId = $upazilaId ?? ($teacher->upazila_id ?? $teacher->institution?->upazila_id);
                $districtId = $districtId ?? ($teacher->district_id ?? $teacher->institution?->district_id);
                $divisionId = $divisionId ?? ($teacher->division_id ?? $teacher->institution?->division_id);
                $address = $address ?? ($teacher->address ?: $teacher->institution?->address);
            }
        } elseif ($libraryId && (!$upazilaId || !$districtId || !$divisionId || !$address)) {
            $library = Library::find($libraryId);
            if ($library) {
                $upazilaId = $upazilaId ?? $library->upazila_id;
                $districtId = $districtId ?? $library->district_id;
                $divisionId = $divisionId ?? $library->division_id;
                $address = $address ?? $library->address;
            }
        } elseif ($institutionId && (!$upazilaId || !$districtId || !$divisionId || !$address)) {
            $institution = Institution::find($institutionId);
            if ($institution) {
                $upazilaId = $upazilaId ?? $institution->upazila_id;
                $districtId = $districtId ?? $institution->district_id;
                $divisionId = $divisionId ?? $institution->division_id;
                $address = $address ?? $institution->address;
            }
        }

        // Merge duplicate product items by summing quantity (only when giving specimens)
        $merged = [];
        if ($visitType === AssignSpecimen::VISIT_TYPE_SPECIMEN && !empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $pid = (int) $item['product_id'];
                $merged[$pid] = ($merged[$pid] ?? 0) + (int) $item['quantity'];
            }
        }

        // if ($libraryId && !$request->hasFile('attachment') && empty($specimen->attachment)) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Attachment is required when recipient type is library.',
        //         'errors'  => [
        //             'attachment' => ['Attachment is required when recipient type is library.'],
        //         ],
        //     ], 422);
        // }

        // Verify MR has sufficient stock in hand
        $userId = auth()->id();
        if ($stockError = $this->validateSpecimenStock($merged, $userId)) {
            return $stockError;
        }

        DB::transaction(function () use ($request, $specimen, $data, $merged, $teacherId, $libraryId, $institutionId, $assignInstType, $upazilaId, $districtId, $divisionId, $address, $visitType) {
            $updatePayload = [
                'teacher_id'       => $teacherId,
                'library_id'       => $libraryId,
                'assign_inst_type' => $assignInstType,
                'upazila_id'       => $upazilaId,
                'district_id'      => $districtId,
                'division_id'      => $divisionId,
                'address'          => $address,
                'visit_date'       => $data['visit_date'] ?? now()->toDateString(),
                'latitude'         => $data['latitude'] ?? null,
                'longitude'        => $data['longitude'] ?? null,
                'note'             => $data['note'] ?? null,
            ];

            if ($request->hasFile('attachment') && Schema::hasColumn('assign_specimens', 'attachment')) {
                $updatePayload['attachment'] = uploadFile($request->file('attachment'), 'assign_specimen/attachments');
            }

            if (Schema::hasColumn('assign_specimens', 'visit_type')) {
                $updatePayload['visit_type'] = $visitType;
            }

            if (Schema::hasColumn('assign_specimens', 'institution_id')) {
                $updatePayload['institution_id'] = $institutionId;
            }

            $specimen->update($updatePayload);

            $specimen->items()->delete();

            if (!empty($merged)) {
                foreach ($merged as $productId => $qty) {
                    $specimen->items()->create([
                        'product_id' => $productId,
                        'quantity'   => $qty,
                    ]);
                }
            }
        });

        $specimen->load($this->relations());

        return response()->json([
            'success' => true,
            'message' => 'Assign specimen updated successfully.',
            'data' => new AssignSpecimenResource($specimen),
        ]);
    }

    public function destroy($id)
    {
        $mr = MarketingRepresentative::where('user_id', auth()->id())
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $specimen = AssignSpecimen::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$specimen) {
            return response()->json([
                'success' => false,
                'message' => 'Assign specimen not found.',
            ], 404);
        }

        // Approved assign specimens cannot be deleted once assigned and stock is deducted
        if ($specimen->status === 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Approved assign specimens cannot be deleted.',
            ], 403);
        }

        DB::transaction(function () use ($specimen) {
            $specimen->items()->delete();
            $specimen->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Assign specimen deleted successfully.',
        ]);
    }

    private function relations(): array
    {
        $relations = [
            'items.product:id,name,slug,product_code,edition,price,thumbnail_image,brand_id,category_id,subcategory_id',
            'items.product.category:id,name,slug',
            'items.product.subcategory:id,name,slug',
            'items.product.brand:id,name',
            'teacher.institution',
            'teacher.institution.upazila',
            'teacher.institution.district',
            'teacher.institution.division',
            'teacher.upazila',
            'teacher.district',
            'teacher.division',
            'library.upazila',
            'library.district',
            'library.division',
            'upazila',
            'district',
            'division',
        ];

        if (Schema::hasColumn('assign_specimens', 'institution_id')) {
            $relations[] = 'institution.upazila';
            $relations[] = 'institution.district';
            $relations[] = 'institution.division';
        }

        return $relations;
    }

    private function autoDetectInstType(?string $name): string
    {
        if (!$name) {
            return 'school';
        }

        $lower = mb_strtolower($name);
        if (str_contains($lower, 'college') || str_contains($lower, 'কলেজ')) {
            return 'college';
        }
        if (str_contains($lower, 'school') || str_contains($lower, 'স্কুল') || str_contains($lower, 'বিদ্যালয়') || str_contains($lower, 'মাদ্রাসা') || str_contains($lower, 'madrasah')) {
            return 'school';
        }
        if (str_contains($lower, 'coaching') || str_contains($lower, 'কোচিং')) {
            return 'coaching';
        }
        if (str_contains($lower, 'batch') || str_contains($lower, 'ব্যাচ')) {
            return 'batch';
        }

        return 'school';
    }

    /**
     * Normalize legacy item aliases, zero/empty IDs, and empty nested new_* objects.
     */
    private function normalizeStorePayload(Request $request): void
    {
        if (!$request->has('items') && $request->has('product_items')) {
            $request->merge(['items' => $request->input('product_items')]);
        } elseif (!$request->has('items') && $request->filled('product_id')) {
            $request->merge([
                'items' => [
                    [
                        'product_id' => $request->input('product_id'),
                        'quantity'   => $request->input('quantity', 1),
                    ],
                ],
            ]);
        }

        $idFields = ['teacher_id', 'library_id', 'institution_id', 'upazila_id', 'district_id', 'division_id'];
        foreach ($idFields as $field) {
            if ($request->has($field)) {
                $val = $request->input($field);
                if ($val === 0 || $val === '0' || $val === '' || $val === null) {
                    $request->merge([$field => null]);
                }
            }
        }

        foreach (['new_institution', 'new_teacher', 'new_library'] as $nestedKey) {
            if (!$request->has($nestedKey)) {
                continue;
            }

            $nested = $request->input($nestedKey);
            if (!is_array($nested)) {
                continue;
            }

            foreach (['institution_id', 'upazila_id', 'district_id', 'division_id'] as $nestedIdKey) {
                if (array_key_exists($nestedIdKey, $nested)) {
                    $v = $nested[$nestedIdKey];
                    if ($v === 0 || $v === '0' || $v === '' || $v === null) {
                        $nested[$nestedIdKey] = null;
                    }
                }
            }

            if ($nestedKey === 'new_teacher' && isset($nested['department']) && is_numeric($nested['department'])) {
                $nested['department'] = (string) $nested['department'];
            }

            if ($nestedKey === 'new_library' && !empty($nested['phone'])) {
                $normalizedLibPhone = $this->normalizePhone((string) $nested['phone']);
                if ($normalizedLibPhone !== '') {
                    $nested['phone'] = $normalizedLibPhone;
                }
            }

            $hasMeaningfulValue = collect($nested)->contains(fn ($v) => $v !== null && $v !== '' && $v !== []);
            $request->merge([$nestedKey => $hasMeaningfulValue ? $nested : null]);
        }
    }

    /**
     * Determine whether this entry includes specimen products or is a visit-only record.
     */
    private function resolveVisitType(Request $request): string
    {
        $requestedVisitType = $request->input('visit_type');
        $rawItems           = $request->input('items');
        $hasNonEmptyItems   = is_array($rawItems) && count($rawItems) > 0;

        if ($requestedVisitType === AssignSpecimen::VISIT_TYPE_VISIT_ONLY) {
            return AssignSpecimen::VISIT_TYPE_VISIT_ONLY;
        }

        if ($requestedVisitType === AssignSpecimen::VISIT_TYPE_SPECIMEN || $hasNonEmptyItems) {
            return AssignSpecimen::VISIT_TYPE_SPECIMEN;
        }

        return AssignSpecimen::VISIT_TYPE_VISIT_ONLY;
    }

    /**
     * Validate that the MR has enough specimen stock in hand for all requested products.
     */
    private function validateSpecimenStock(array $merged, int $userId)
    {
        if (empty($merged)) {
            return null;
        }

        $products = Product::whereIn('id', array_keys($merged))->get()->keyBy('id');

        foreach ($merged as $productId => $quantity) {
            $product     = $products->get($productId);
            $productName = $product?->name ?? "Product #{$productId}";

            $stockRecord    = CurrentStock::where('user_id', $userId)
                ->where('product_id', $productId)
                ->first();
            $availableStock = $stockRecord ? (int) $stockRecord->specimen_stock : 0;

            if ($availableStock < $quantity) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient specimen stock for '{$productName}'. Available in hand: {$availableStock}, requested: {$quantity}.",
                    'errors'  => [
                        'quantity' => ["Insufficient specimen stock for '{$productName}' (Available: {$availableStock})."],
                    ],
                ], 422);
            }
        }

        return null;
    }

    /**
     * Collect all unique upazila IDs assigned to the MR via territories and primary upazila.
     *
     * @return int[]
     */
    private function resolveAssignedUpazilaIds(MarketingRepresentative $mr): array
    {
        $mr->loadMissing('territories');
        $ids = $mr->territories->pluck('upazila_id')->filter()->all();
        if ($mr->upazila_id) {
            $ids[] = $mr->upazila_id;
        }

        return array_values(array_unique(array_map('intval', array_filter($ids))));
    }

    /**
     * Ensure recipients and upazila inputs belong strictly to the authenticated MR's assigned upazilas.
     */
    private function validateTerritoryAccess(array $data, MarketingRepresentative $mr)
    {
        $assignedUpazilaIds = $this->resolveAssignedUpazilaIds($mr);

        if (empty($assignedUpazilaIds)) {
            return $this->recipientError('No territory upazila is assigned to your representative profile.');
        }

        if (!empty($data['upazila_id']) && !in_array((int) $data['upazila_id'], $assignedUpazilaIds, true)) {
            return $this->recipientError('Selected upazila does not belong to your assigned territories.');
        }

        if (!empty($data['library_id'])) {
            $library = Library::find((int) $data['library_id']);
            if (!$library || !in_array((int) $library->upazila_id, $assignedUpazilaIds, true)) {
                return $this->recipientError('Selected library does not belong to your assigned upazilas.');
            }
        }

        if (!empty($data['teacher_id'])) {
            $teacher       = Teacher::with('institution')->find((int) $data['teacher_id']);
            $teacherUpzId  = $teacher?->upazila_id ? (int) $teacher->upazila_id : null;
            $instUpzId     = $teacher?->institution?->upazila_id ? (int) $teacher->institution->upazila_id : null;
            $inMrTerritory = ($teacherUpzId && in_array($teacherUpzId, $assignedUpazilaIds, true))
                || ($instUpzId && in_array($instUpzId, $assignedUpazilaIds, true));

            if (!$teacher || !$inMrTerritory) {
                return $this->recipientError('Selected teacher does not belong to your assigned upazilas.');
            }
        }

        $instIdsToCheck = array_filter([
            !empty($data['institution_id']) ? (int) $data['institution_id'] : null,
            !empty($data['new_teacher']['institution_id']) ? (int) $data['new_teacher']['institution_id'] : null,
        ]);

        foreach (array_unique($instIdsToCheck) as $instId) {
            $instInTerritory = Institution::query()
                ->where('id', $instId)
                ->where(function ($q) use ($assignedUpazilaIds) {
                    $q->whereIn('upazila_id', $assignedUpazilaIds)
                        ->orWhereHas('teachers', fn ($t) => $t->whereIn('upazila_id', $assignedUpazilaIds));
                })
                ->exists();

            if (!$instInTerritory) {
                return $this->recipientError('Selected institution does not belong to your assigned upazilas.');
            }
        }

        foreach (['new_institution', 'new_teacher', 'new_library'] as $nestedKey) {
            if (!empty($data[$nestedKey]['upazila_id']) && !in_array((int) $data[$nestedKey]['upazila_id'], $assignedUpazilaIds, true)) {
                return $this->recipientError('Selected upazila does not belong to your assigned territories.');
            }
        }

        return null;
    }

    private function recipientError(string $message)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => [
                'recipient' => [$message],
            ],
        ], 422);
    }

    private function createInlineInstitution(array $instData, array $fallbackLocation): Institution
    {
        $instData['upazila_id']  = $instData['upazila_id'] ?? $fallbackLocation['upazila_id'];
        $instData['district_id'] = $instData['district_id'] ?? $fallbackLocation['district_id'];
        $instData['division_id'] = $instData['division_id'] ?? $fallbackLocation['division_id'];
        $instData['address']     = $instData['address'] ?? $fallbackLocation['address'];

        [$instData['district_id'], $instData['division_id']] = $this->resolveDistrictDivisionFromUpazila(
            $instData['upazila_id'] ?? null,
            $instData['district_id'] ?? null,
            $instData['division_id'] ?? null
        );

        $instData['status'] = 1;

        return Institution::create($instData);
    }

    private function createInlineTeacher(array $teacherData, ?int $fallbackInstitutionId, array $fallbackLocation): Teacher
    {
        if (empty($teacherData['institution_id']) && $fallbackInstitutionId) {
            $teacherData['institution_id'] = $fallbackInstitutionId;
        }

        if (!empty($teacherData['phone']) && function_exists('clean_phone_number')) {
            $teacherData['phone'] = clean_phone_number($teacherData['phone']);
        }

        if (!empty($teacherData['department']) && is_numeric($teacherData['department'])) {
            $department = Department::find((int) $teacherData['department']);
            if ($department) {
                $teacherData['department'] = $department->department_name;
            }
        }

        if (array_key_exists('subject', $teacherData)) {
            $teacherData['subject'] = $this->resolveTeacherMultiValue(
                $teacherData['subject'],
                fn (int $id) => Subject::find($id)?->subject_name
            );
        }

        if (array_key_exists('class_name', $teacherData)) {
            $teacherData['class_name'] = $this->resolveTeacherMultiValue(
                $teacherData['class_name'],
                fn (int $id) => CourseClass::find($id)?->name
            );
        }

        if (!empty($teacherData['institution_id'])) {
            $inst = Institution::find($teacherData['institution_id']);
            if ($inst) {
                $teacherData['upazila_id']  = $teacherData['upazila_id'] ?? $inst->upazila_id;
                $teacherData['district_id'] = $teacherData['district_id'] ?? $inst->district_id;
                $teacherData['division_id'] = $teacherData['division_id'] ?? $inst->division_id;
                $teacherData['address']     = $teacherData['address'] ?? $inst->address;
            }
        }

        $teacherData['upazila_id']  = $teacherData['upazila_id'] ?? $fallbackLocation['upazila_id'];
        $teacherData['district_id'] = $teacherData['district_id'] ?? $fallbackLocation['district_id'];
        $teacherData['division_id'] = $teacherData['division_id'] ?? $fallbackLocation['division_id'];
        $teacherData['address']     = $teacherData['address'] ?? $fallbackLocation['address'];

        [$teacherData['district_id'], $teacherData['division_id']] = $this->resolveDistrictDivisionFromUpazila(
            $teacherData['upazila_id'] ?? null,
            $teacherData['district_id'] ?? null,
            $teacherData['division_id'] ?? null
        );

        $teacherData['status'] = 1;

        return Teacher::create($teacherData);
    }

    private function createInlineLibrary(array $libraryData, array $fallbackLocation): Library
    {
        $libraryData['upazila_id']  = $libraryData['upazila_id'] ?? $fallbackLocation['upazila_id'];
        $libraryData['district_id'] = $libraryData['district_id'] ?? $fallbackLocation['district_id'];
        $libraryData['division_id'] = $libraryData['division_id'] ?? $fallbackLocation['division_id'];
        $libraryData['address']     = $libraryData['address'] ?? $fallbackLocation['address'];

        [$libraryData['district_id'], $libraryData['division_id']] = $this->resolveDistrictDivisionFromUpazila(
            $libraryData['upazila_id'] ?? null,
            $libraryData['district_id'] ?? null,
            $libraryData['division_id'] ?? null
        );

        $libraryData['status'] = 1;

        return Library::create($libraryData);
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

    private function resolveDistrictDivisionFromUpazila(?int $upazilaId, ?int $districtId, ?int $divisionId): array
    {
        if ($upazilaId && (!$districtId || !$divisionId)) {
            $upazila = Upazila::with('upazila_district')->find($upazilaId);
            if ($upazila && $upazila->upazila_district) {
                $districtId = $districtId ?? $upazila->upazila_district->district_id;
                $divisionId = $divisionId ?? $upazila->upazila_district->district_division_id;
            }
        }

        return [$districtId, $divisionId];
    }

    private function resolveTeacherMultiValue(mixed $raw, callable $resolver): ?string
    {
        if (is_array($raw)) {
            $values = [];
            foreach ($raw as $item) {
                if (!is_scalar($item)) {
                    continue;
                }
                $val = trim((string) $item);
                if ($val === '') {
                    continue;
                }
                if (ctype_digit($val)) {
                    $values[] = $resolver((int) $val) ?: $val;
                } else {
                    $values[] = $val;
                }
            }

            return !empty($values) ? mb_substr(implode(', ', array_unique($values)), 0, 255) : null;
        }

        if (!is_scalar($raw)) {
            return null;
        }

        $val = trim((string) $raw);
        if ($val === '') {
            return null;
        }

        if (ctype_digit($val)) {
            $val = $resolver((int) $val) ?: $val;
        }

        return mb_substr($val, 0, 255);
    }
}
