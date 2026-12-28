<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\District;
use App\Models\backend\Division;
use App\Models\backend\Library;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class LibraryController extends Controller
{
    public function index()
    {
        $districts = District::when(Schema::hasColumn('districts', 'is_trash'), fn($q) => $q->where('is_trash', 0))
            ->orderBy('district_name')
            ->get(['district_id', 'district_name', 'district_division_id']);
        $divisions = Division::orderBy('name')->get(['id', 'name', 'bn_name']);
        $upazilas  = Upazila::with(['upazila_district:district_id,district_name,district_division_id'])
            ->orderBy('upazila_name')
            ->get(['id', 'upazila_name', 'upazila_district_id']);

        return view('backend.modules.libraries.index', compact('districts', 'divisions', 'upazilas'));
    }

    public function createModal()
    {
        return view('backend.modules.libraries.create_modal');
    }

    public function editModal(Library $library)
    {
        $library->loadMissing(['upazila', 'district', 'division']);

        return view('backend.modules.libraries.edit_modal', compact('library'));
    }

    public function importModal()
    {
        return view('backend.modules.libraries.import_modal');
    }

    public function importChunk(Request $request)
    {
        if (!Schema::hasTable('libraries')) {
            return response()->json(['ok' => false, 'msg' => 'Libraries table not found.'], 422);
        }

        $rows = $request->input('rows', []);
        if (!is_array($rows) || empty($rows)) {
            return response()->json([
                'ok'             => true,
                'inserted'       => 0,
                'skipped'        => 0,
                'inserted_items' => [],
                'skipped_items'  => [],
                'errors'         => [],
            ]);
        }

        $inserted      = 0;
        $skipped       = 0;
        $insertedItems = [];
        $skippedItems  = [];
        $errors        = [];

        foreach ($rows as $index => $row) {
            $rowNum      = $row['row_num'] ?? ($index + 1);
            $libraryName = trim((string) ($row['library_name'] ?? ''));
            $ownerName   = trim((string) ($row['owner_name'] ?? ''));
            $rawLibType  = strtolower(trim((string) ($row['lib_type'] ?? '')));
            if ($rawLibType === 'wholesaller') {
                $rawLibType = 'wholesaler';
            }
            $libType     = in_array($rawLibType, ['wholesaler', 'retailer', 'agent'], true) ? $rawLibType : null;
            $rawPhone    = trim((string) ($row['phone'] ?? ''));
            $phone       = $this->normalizePhone($rawPhone);

            $districtName = trim((string) ($row['district'] ?? ''));
            $upazilaName  = trim((string) ($row['upazila'] ?? $row['upazilla'] ?? ''));
            $divisionName = trim((string) ($row['division'] ?? ''));
            $address      = trim((string) ($row['address'] ?? ''));
            $statusRaw    = trim((string) ($row['status'] ?? 'Active'));
            $status       = in_array(strtolower($statusRaw), ['1', 'active', 'true', 'সক্রিয়'], true) ? 1 : 0;

            if ($libraryName === '' && $rawPhone === '') {
                continue;
            }

            if ($libraryName === '') {
                $skipped++;
                $skippedItems[] = [
                    'row'          => $rowNum,
                    'library_name' => '-',
                    'owner_name'   => $ownerName ?: '-',
                    'phone'        => $phone ?: ($rawPhone ?: '-'),
                    'upazila'      => $upazilaName ?: '-',
                    'district'     => $districtName ?: '-',
                    'address'      => $address ?: '-',
                    'reason'       => 'Library name is required',
                ];
                continue;
            }

            if ($phone === '') {
                $skipped++;
                $skippedItems[] = [
                    'row'          => $rowNum,
                    'library_name' => $libraryName,
                    'owner_name'   => $ownerName ?: '-',
                    'phone'        => '-',
                    'upazila'      => $upazilaName ?: '-',
                    'district'     => $districtName ?: '-',
                    'address'      => $address ?: '-',
                    'reason'       => 'Valid phone number is required',
                ];
                continue;
            }

            // 1. Resolve District
            $district   = $districtName !== '' && function_exists('resolve_district_by_name')
                ? resolve_district_by_name($districtName)
                : null;
            $districtId = $district ? $district->district_id : null;
            $divisionId = $district ? $district->district_division_id : null;

            if ($districtName !== '' && !$districtId) {
                $skipped++;
                $skippedItems[] = [
                    'row'          => $rowNum,
                    'library_name' => $libraryName,
                    'owner_name'   => $ownerName ?: '-',
                    'phone'        => $phone,
                    'upazila'      => $upazilaName ?: '-',
                    'district'     => $districtName,
                    'address'      => $address ?: '-',
                    'reason'       => "District '{$districtName}' not recognized in database. Please check spelling.",
                ];
                continue;
            }

            // 2. Resolve Upazila (strictly scoped by districtId when district is known)
            $upazila   = $upazilaName !== '' && function_exists('resolve_upazila_by_name')
                ? resolve_upazila_by_name($upazilaName, $districtId)
                : null;
            $upazilaId = $upazila ? $upazila->id : null;

            if ($upazilaName !== '') {
                $locText = $district ? ($district->district_bn_name ?: $district->district_name) : $districtName;

                if ($districtId && !$upazilaId) {
                    $skipped++;
                    $skippedItems[] = [
                        'row'          => $rowNum,
                        'library_name' => $libraryName,
                        'owner_name'   => $ownerName ?: '-',
                        'phone'        => $phone,
                        'upazila'      => $upazilaName,
                        'district'     => $locText ?: '-',
                        'address'      => $address ?: '-',
                        'reason'       => "Upazila '{$upazilaName}' not found under District '{$locText}'.",
                    ];
                    continue;
                }

                if (!$districtId && !$upazilaId) {
                    $skipped++;
                    $skippedItems[] = [
                        'row'          => $rowNum,
                        'library_name' => $libraryName,
                        'owner_name'   => $ownerName ?: '-',
                        'phone'        => $phone,
                        'upazila'      => $upazilaName,
                        'district'     => $districtName ?: '-',
                        'address'      => $address ?: '-',
                        'reason'       => "Upazila '{$upazilaName}' exists in multiple districts. District name is required.",
                    ];
                    continue;
                }
            }

            if (!$districtId && $upazila && $upazila->upazila_district) {
                $districtId = $upazila->upazila_district->district_id;
                $divisionId = $upazila->upazila_district->district_division_id;
            }

            if (!$divisionId && $divisionName !== '') {
                $div = \App\Models\backend\Division::where('name', 'like', "%{$divisionName}%")
                    ->orWhere('bn_name', 'like', "%{$divisionName}%")
                    ->first();
                if ($div) {
                    $divisionId = $div->id;
                }
            }

            try {
                // 3. Duplicate check by unique phone number
                $existing = Library::where('phone', $phone)->first();

                if ($existing) {
                    $updateData = [];
                    if (empty($existing->owner_name) && $ownerName !== '') {
                        $updateData['owner_name'] = $ownerName;
                    }
                    if (empty($existing->lib_type) && $libType !== null) {
                        $updateData['lib_type'] = $libType;
                    }
                    if (empty($existing->upazila_id) && $upazilaId) {
                        $updateData['upazila_id'] = $upazilaId;
                    }
                    if (empty($existing->district_id) && $districtId) {
                        $updateData['district_id'] = $districtId;
                    }
                    if (empty($existing->division_id) && $divisionId) {
                        $updateData['division_id'] = $divisionId;
                    }
                    if (empty($existing->address) && $address !== '') {
                        $updateData['address'] = $address;
                    }

                    if (!empty($updateData)) {
                        $existing->update($updateData);
                        $inserted++;
                        $insertedItems[] = [
                            'row'          => $rowNum,
                            'library_name' => $existing->library_name,
                            'owner_name'   => $existing->owner_name ?: ($ownerName ?: '-'),
                            'phone'        => $phone,
                            'upazila'      => $upazila ? $upazila->upazila_name : ($upazilaName ?: '-'),
                            'district'     => $district ? $district->district_name : ($districtName ?: '-'),
                            'action'       => 'updated',
                        ];
                    } else {
                        $skipped++;
                        $skippedItems[] = [
                            'row'          => $rowNum,
                            'library_name' => $libraryName,
                            'owner_name'   => $ownerName ?: '-',
                            'phone'        => $phone,
                            'upazila'      => $upazila ? $upazila->upazila_name : ($upazilaName ?: '-'),
                            'district'     => $district ? $district->district_name : ($districtName ?: '-'),
                            'address'      => $address ?: '-',
                            'reason'       => "Phone '{$phone}' already exists for Library '{$existing->library_name}'",
                        ];
                    }
                    continue;
                }

                Library::create([
                    'library_name' => $libraryName,
                    'owner_name'   => $ownerName !== '' ? $ownerName : null,
                    'lib_type'     => $libType,
                    'phone'        => $phone,
                    'upazila_id'   => $upazilaId,
                    'district_id'  => $districtId,
                    'division_id'  => $divisionId,
                    'address'      => $address !== '' ? $address : null,
                    'status'       => $status,
                ]);

                $inserted++;
                $insertedItems[] = [
                    'row'          => $rowNum,
                    'library_name' => $libraryName,
                    'owner_name'   => $ownerName ?: '-',
                    'phone'        => $phone,
                    'upazila'      => $upazila ? $upazila->upazila_name : ($upazilaName ?: '-'),
                    'district'     => $district ? $district->district_name : ($districtName ?: '-'),
                    'action'       => 'inserted',
                ];
            } catch (\Throwable $e) {
                $errors[] = [
                    'row'          => $rowNum,
                    'library_name' => $libraryName,
                    'owner_name'   => $ownerName ?: '-',
                    'phone'        => $phone,
                    'upazila'      => $upazilaName ?: '-',
                    'district'     => $districtName ?: '-',
                    'address'      => $address ?: '-',
                    'message'      => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'ok'             => true,
            'inserted'       => $inserted,
            'skipped'        => $skipped,
            'inserted_items' => $insertedItems,
            'skipped_items'  => $skippedItems,
            'errors'         => $errors,
        ]);
    }

    public function listAjax(Request $request)
    {
        if (!Schema::hasTable('libraries')) {
            return response()->json([
                'draw' => (int) $request->input('draw'),
                'iTotalRecords' => 0,
                'iTotalDisplayRecords' => 0,
                'aaData' => [],
            ]);
        }

        $columns = ['id', 'library_name', 'owner_name', 'lib_type', /* 'code', 'email', */ 'phone', 'upazila_name', 'district_name', 'division_name', 'address', 'status'];
        $draw = (int) $request->input('draw');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $orderIndex = (int) $request->input('order.0.column', 0);
        $orderDirection = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $search = trim($request->input('search.value', ''));

        $query = Library::query()
            ->leftJoin('upazilas as u', 'u.id', '=', 'libraries.upazila_id')
            ->leftJoin('districts as d', 'd.district_id', '=', 'libraries.district_id')
            ->leftJoin('divisions as div', 'div.id', '=', 'libraries.division_id')
            ->leftJoin('districts as ud', 'ud.district_id', '=', 'u.upazila_district_id')
            ->leftJoin('divisions as ddiv', 'ddiv.id', '=', DB::raw('COALESCE(d.district_division_id, ud.district_division_id)'))
            ->select(
                'libraries.*',
                'u.upazila_name',
                DB::raw('COALESCE(d.district_name, ud.district_name) as district_name'),
                DB::raw('COALESCE(div.name, div.bn_name, ddiv.name, ddiv.bn_name) as division_name')
            );

        $total = (clone $query)->count('libraries.id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('libraries.library_name', 'like', "%{$search}%")
                    ->orWhere('libraries.owner_name', 'like', "%{$search}%")
                    ->orWhere('libraries.lib_type', 'like', "%{$search}%")
                    // ->orWhere('libraries.code', 'like', "%{$search}%")
                    // ->orWhere('libraries.email', 'like', "%{$search}%")
                    ->orWhere('libraries.phone', 'like', "%{$search}%")
                    ->orWhere('libraries.address', 'like', "%{$search}%")
                    ->orWhere('u.upazila_name', 'like', "%{$search}%")
                    ->orWhere(DB::raw('COALESCE(d.district_name, ud.district_name)'), 'like', "%{$search}%")
                    ->orWhere(DB::raw('COALESCE(div.name, ddiv.name)'), 'like', "%{$search}%")
                    ->orWhere(DB::raw('COALESCE(div.bn_name, ddiv.bn_name)'), 'like', "%{$search}%");
            });
        }

        // Column-wise filters (Upazila, District, Division, Status)
        $filterUpazila    = trim((string) ($request->input('filter_upazila') ?: $request->input('columns.4.search.value', '')));
        $filterUpazilaId  = $request->input('filter_upazila_id');
        $filterDistrict   = trim((string) ($request->input('filter_district') ?: $request->input('columns.5.search.value', '')));
        $filterDistrictId = $request->input('filter_district_id');
        $filterDivision   = trim((string) ($request->input('filter_division') ?: $request->input('columns.6.search.value', '')));
        $filterDivisionId = $request->input('filter_division_id');
        $filterLibType    = strtolower(trim((string) $request->input('filter_lib_type', '')));
        $filterStatus     = $request->input('filter_status');

        if (!empty($filterUpazilaId)) {
            $query->where('libraries.upazila_id', $filterUpazilaId);
        } elseif ($filterUpazila !== '') {
            $query->where('u.upazila_name', 'like', "%{$filterUpazila}%");
        } elseif (!empty($filterDistrictId)) {
            $query->where(function ($q) use ($filterDistrictId, $filterDistrict) {
                $q->whereRaw('COALESCE(d.district_id, ud.district_id) = ?', [$filterDistrictId]);
                if ($filterDistrict !== '') {
                    $q->orWhereRaw('COALESCE(d.district_name, ud.district_name) = ?', [$filterDistrict]);
                }
            });
        } elseif ($filterDistrict !== '') {
            $query->where(DB::raw('COALESCE(d.district_name, ud.district_name)'), 'like', "%{$filterDistrict}%");
        } elseif (!empty($filterDivisionId)) {
            $query->whereRaw('COALESCE(div.id, d.district_division_id, ud.district_division_id) = ?', [$filterDivisionId]);
        } elseif ($filterDivision !== '') {
            $query->where(function ($q) use ($filterDivision) {
                $q->where(DB::raw('COALESCE(div.name, ddiv.name)'), 'like', "%{$filterDivision}%")
                    ->orWhere(DB::raw('COALESCE(div.bn_name, ddiv.bn_name)'), 'like', "%{$filterDivision}%");
            });
        }

        if ($filterLibType !== '' && in_array($filterLibType, ['wholesaler', 'retailer', 'agent'], true)) {
            $query->where('libraries.lib_type', $filterLibType);
        }

        if ($filterStatus !== null && $filterStatus !== '' && in_array((string) $filterStatus, ['0', '1'], true)) {
            $query->where('libraries.status', (int) $filterStatus);
        }

        $filtered = (clone $query)->count('libraries.id');
        $orderColumn = $columns[$orderIndex] ?? 'id';
        $orderMap = [
            'upazila_name'  => 'u.upazila_name',
            'district_name' => 'district_name',
            'division_name' => 'division_name',
            'library_name'  => 'libraries.library_name',
            'owner_name'    => 'libraries.owner_name',
        ];
        $orderBy = $orderMap[$orderColumn] ?? 'libraries.' . $orderColumn;
        if ($orderColumn === 'library_name') $orderBy = 'libraries.library_name';
        $query->orderBy($orderBy, $orderDirection);

        $rows = $query->skip($start)->take($length)->get();
        $ratingMap = \App\Models\backend\MrRating::summaryMapFor(
            \App\Models\backend\MrRating::TYPE_LIBRARY,
            $rows->pluck('id')->all()
        );

        $data = $rows->map(function ($library) use ($ratingMap) {
            $status = $library->status
                ? '<span class="bg-success-focus text-success-600 border border-success-main px-12 py-4 radius-4 fw-medium text-sm">Active</span>'
                : '<span class="bg-danger-focus text-danger-600 border border-danger-main px-12 py-4 radius-4 fw-medium text-sm">Inactive</span>';

            $editUrl = \Illuminate\Support\Facades\Route::has('library.libraries.editModal')
                ? route('library.libraries.editModal', $library->id)
                : '#';
            $deleteUrl = \Illuminate\Support\Facades\Route::has('library.libraries.destroy')
                ? route('library.libraries.destroy', $library->id)
                : '#';

            $actions = '<div class="d-inline-flex align-items-center justify-content-end gap-1 w-100">'
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-success-focus text-success-main AjaxModal" data-ajax-modal="' . $editUrl . '" data-size="lg" data-onload="LibrariesIndex.onLoad" data-onsuccess="LibrariesIndex.onSaved" title="Edit"><iconify-icon icon="lucide:edit"></iconify-icon></a>'
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-library-delete" data-url="' . $deleteUrl . '" title="Delete"><iconify-icon icon="mdi:delete"></iconify-icon></a>'
                . '</div>';

            $libraryName = $library->library_name;
            $ratingCell = \App\Models\backend\MrRating::columnHtmlFor((int) $library->id, $ratingMap);

            $libTypeBadge = match ($library->lib_type) {
                'wholesaler' => '<span class="badge bg-primary-50 text-primary-600 border border-primary-200 px-8 py-4 radius-4 text-xs">Wholesaler</span>',
                'retailer'   => '<span class="badge bg-info-focus text-info-main px-8 py-4 radius-4 text-xs">Retailer</span>',
                'agent'      => '<span class="badge bg-warning-focus text-warning-main px-8 py-4 radius-4 text-xs">Agent</span>',
                default      => '-',
            };

            return [
                (int) $library->id,
                e($libraryName ?: '-'),
                e($library->owner_name ?: '-'),
                $libTypeBadge,
                // e($library->code ?: '-'),
                // e($library->email ?: '-'),
                e($library->phone ?: '-'),
                e($library->upazila_name ?: '-'),
                e($library->district_name ?: '-'),
                e($library->division_name ?: '-'),
                e($library->address ? \Illuminate\Support\Str::limit($library->address, 25) : '-'),
                $ratingCell,
                $status,
                $actions,
            ];
        })->values();

        return response()->json([
            'draw' => $draw,
            'iTotalRecords' => $total,
            'iTotalDisplayRecords' => $filtered,
            'aaData' => $data,
        ]);
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('libraries')) {
            return response()->json(['ok' => false, 'msg' => 'Libraries table not migrated yet.'], 422);
        }
        $library = Library::create($this->validated($request));

        //return response()->json(['ok' => true, 'id' => $library->id, 'msg' => 'Library created.']);
        return response()->json([
            'ok'           => true,
            'id'           => $library->id,
            'library_name' => $library->library_name,
            'lib_type'     => $library->lib_type,
            'code'         => $library->code,
            'upazila_id'   => $library->upazila_id,
            'district_id'  => $library->district_id,
            'division_id'  => $library->division_id,
            'address'      => $library->address ?? '',
            'msg'          => 'Library created successfully.',
        ]);
    }

    public function update(Request $request, Library $library)
    {
        $library->update($this->validated($request, $library));

        return response()->json(['ok' => true, 'msg' => 'Library updated.']);
    }

    public function destroy(Library $library)
    {
        $library->delete();

        return response()->json(['ok' => true, 'msg' => 'Library deleted.']);
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $deleted = 0;
        DB::transaction(function () use ($validated, &$deleted) {
            $items = Library::whereIn('id', $validated['ids'])->get();
            foreach ($items as $item) {
                $item->delete();
                $deleted++;
            }
        });

        return response()->json([
            'ok'  => true,
            'msg' => $deleted . ' library(s) deleted.',
        ]);
    }

    public function upazilasSelect2(Request $request)
    {
        $term = trim($request->input('q', ''));
        $districtId = $request->input('district_id');
        $divisionId = $request->input('division_id');
        $upazilas = Upazila::with('upazila_district.district_division')
            ->when($term !== '', fn($query) => $query->where('upazila_name', 'like', "%{$term}%"))
            ->when($districtId, fn($query) => $query->where('upazila_district_id', $districtId))
            ->when($divisionId && !$districtId, function ($query) use ($divisionId) {
                $query->whereHas('upazila_district', fn($q) => $q->where('district_division_id', $divisionId));
            })
            ->orderBy('upazila_name')
            ->limit(30)
            ->get();

        return response()->json(['results' => $upazilas->map(function ($upazila) {
            $district = $upazila->upazila_district;
            $division = $district?->district_division;

            return [
                'id' => $upazila->id,
                'text' => $upazila->upazila_name,
                'district_id' => $district?->district_id,
                'district_name' => $district?->district_name,
                'division_id' => $division?->id,
                'division_name' => $division?->name,
            ];
        })->values()]);
    }

    public function librariesSelect2(Request $request)
    {
        $term = trim($request->input('q', ''));
        $libraries = Library::query()
            ->with(['upazila', 'district', 'division'])
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($b) use ($term) {
                    $b->where('library_name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
            })
            ->orderBy('library_name')
            ->limit(30)
            ->get();

        return response()->json(['results' => $libraries->map(function ($lib) {
            $name = $lib->library_name;
            return [
                'id'            => $lib->id,
                'text'          => $name . ($lib->code ? " ({$lib->code})" : ''),
                'upazila_id'    => $lib->upazila_id,
                'district_id'   => $lib->district_id,
                'division_id'   => $lib->division_id,
                'address'       => $lib->address ?? '',
            ];
        })->values()]);
    }

    private function validated(Request $request, ?Library $library = null): array
    {
        if ($request->filled('phone')) {
            $normalizedPhone = $this->normalizePhone((string) $request->input('phone'));
            if ($normalizedPhone !== '') {
                $request->merge(['phone' => $normalizedPhone]);
            }
        }

        $data = $request->validate([
            'library_name' => ['required', 'string', 'max:191'],
            'owner_name'   => ['nullable', 'string', 'max:191'],
            'lib_type'     => ['nullable', Rule::in(['wholesaler', 'retailer', 'agent'])],
            // 'code'         => ['nullable', 'string', 'max:100', Rule::unique('libraries', 'code')->ignore($library?->id)],
            // 'email'        => ['nullable', 'email', 'max:191'],
            'phone'        => ['required', 'string', 'max:50', Rule::unique('libraries', 'phone')->whereNull('deleted_at')->ignore($library?->id)],
            'upazila_id'   => ['nullable', 'integer', 'exists:upazilas,id'],
            'district_id'  => ['nullable', 'integer', 'exists:districts,district_id'],
            'division_id'  => ['nullable', 'integer', 'exists:divisions,id'],
            'address'      => ['nullable', 'string', 'max:1000'],
            'status'       => ['required', 'boolean'],
        ], [
            'phone.unique' => 'This phone number already exists for another library.',
        ]);

        return $data;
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
