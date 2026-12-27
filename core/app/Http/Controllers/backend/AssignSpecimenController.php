<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\AssignSpecimen;
use App\Models\backend\AssignSpecimenItem;
use App\Models\backend\CurrentStock;
use App\Models\backend\Institution;
use App\Models\backend\Library;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\StockLedger;
use App\Models\backend\Teacher;
use App\Models\backend\Upazila;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignSpecimenController extends Controller
{
    public function index()
    {
        return view('backend.modules.assign_specimen.index');
    }

    public function listAjax(Request $request)
    {
        $draw      = (int) $request->input('draw');
        $start     = (int) $request->input('start', 0);
        $length    = (int) $request->input('length', 10);
        $orderDir  = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $searchVal = trim($request->input('search.value', ''));

        $base = AssignSpecimen::query()
            ->select(['id', 'user_id', 'teacher_id', 'library_id', 'assign_inst_type', 'upazila_id', 'district_id', 'division_id', 'address', 'visit_type', 'visit_date', 'latitude', 'longitude', 'note', 'attachment', 'status', 'created_at'])
            ->with([
                'user:id,name,phone',
                'upazila',
                'district',
                'division',
                'teacher.institution.upazila',
                'teacher.institution.district',
                'teacher.institution.division',
                'teacher.upazila',
                'teacher.district',
                'teacher.division',
                'library.upazila',
                'library.district',
                'library.division',
                'items.product:id,name',
            ])
            ->withSum('items as items_qty', 'quantity');

        $total = (clone $base)->count();

        if ($searchVal !== '') {
            $base->where(function ($q) use ($searchVal) {
                $q->where('note', 'like', "%{$searchVal}%")
                    ->orWhere('id', $searchVal)
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$searchVal}%"))
                    ->orWhereHas('teacher', fn($t) => $t->where('teacher_name', 'like', "%{$searchVal}%")->orWhere('phone', 'like', "%{$searchVal}%"))
                    ->orWhereHas('library', fn($l) => $l->where('library_name', 'like', "%{$searchVal}%")->orWhere('phone', 'like', "%{$searchVal}%"));
            });
        }

        $filtered = (clone $base)->count();

        $rows = $base->orderBy('id', $orderDir)
            ->skip($start)->take($length)->get();

        $data = [];
        foreach ($rows as $b) {
            //$nameCol = '<strong>' . e(optional($b->user)->name ?? ('#' . $b->user_id)) . '</strong>';
            $instTypeLabel = !empty($b->assign_inst_type) ? ucfirst($b->assign_inst_type) : '—';
            $nameCol = '<div>
                <div><strong>Name:</strong> ' .
                e(optional($b->user)->name ?? ('#' . $b->user_id)) .
                '</div>
                <div class="text-secondary" style="font-size:12px;">
                    <strong>Phone:</strong> ' .
                e(optional($b->user)->phone ?? '—') .
                '</div>
                <div class="text-secondary" style="font-size:12px;">
                    <strong>Institution Type:</strong> ' .
                e($instTypeLabel) .
                '</div>
            </div>';

            $instName = '';
            $locStr = '';

            if ($b->teacher_id) {
                $recipientName = $b->teacher->teacher_name ?? '—';
                $recipientPhone = $b->teacher->phone ?? '—';
                $instName = $b->teacher->institution?->institution_name ?? '';
                $upazilaName = $b->upazila?->upazila_name ?? ($b->teacher->upazila?->upazila_name ?? ($b->teacher->institution?->upazila?->upazila_name ?? ''));
                $districtName = $b->district?->district_name ?? ($b->teacher->district?->district_name ?? ($b->teacher->institution?->district?->district_name ?? ''));
                $locParts = array_filter([$upazilaName, $districtName]);
                $locStr = !empty($locParts) ? implode(', ', $locParts) : '';
            } elseif ($b->library_id) {
                $recipientName = $b->library->library_name ?? '—';
                $recipientPhone = $b->library->phone ?? '—';
                $upazilaName = $b->upazila?->upazila_name ?? ($b->library->upazila?->upazila_name ?? '');
                $districtName = $b->district?->district_name ?? ($b->library->district?->district_name ?? '');
                $locParts = array_filter([$upazilaName, $districtName]);
                $locStr = !empty($locParts) ? implode(', ', $locParts) : '';
            } else {
                $recipientName = '—';
                $recipientPhone = '—';
            }

            $visited = '<div>
                <div><strong>Name:</strong> ' . e($recipientName) . '</div>
                <div class="text-secondary" style="font-size:12px;">
                    <strong>Phone:</strong> ' . e($recipientPhone) . '
                </div>';
            if ($instName) {
                $visited .= '<div class="text-secondary" style="font-size:12px;"><strong>Inst:</strong> ' . e($instName) . '</div>';
            }
            if ($locStr) {
                $visited .= '<div class="text-muted" style="font-size:11px;"><iconify-icon icon="lucide:map-pin" class="align-middle"></iconify-icon> ' . e($locStr) . '</div>';
            }
            $visited .= '</div>';

            $attachmentCol = !empty($b->attachment)
                ? '<a href="' . e(asset($b->attachment)) . '" target="_blank" class="btn btn-sm btn-outline-primary px-10 py-4 radius-4 d-inline-flex align-items-center gap-1"><iconify-icon icon="mdi:paperclip"></iconify-icon> View</a>'
                : '<span class="text-muted">—</span>';


            $visitDateObj = $b->visit_date ? \Illuminate\Support\Carbon::parse($b->visit_date) : ($b->created_at ?? null);
            $whenCol = $visitDateObj ? $visitDateObj->format('d M Y') : '—';
            if ($b->latitude && $b->longitude) {
                $whenCol .= '<div class="text-muted" style="font-size:11px;"><iconify-icon icon="solar:map-point-bold" class="text-danger align-middle"></iconify-icon> GPS</div>';
            }

            $qty = (float) ($b->items_qty ?? 0);
            $qtyDisplay = $b->isVisitOnly()
                ? '<span class="badge text-xs fw-semibold bg-warning-focus text-warning-main px-10 py-4 radius-4">Visit Only</span>'
                : number_format((float) $qty);

            $type = $b->teacher_id ? 'teacher' : ($b->library_id ? 'library' : '—');
            $typeBadge = $type === 'teacher'
                ? '<span class="badge text-sm fw-semibold bg-primary px-12 py-6 radius-4">Teacher</span>'
                : ($type === 'library'
                    ? '<span class="badge text-sm fw-semibold bg-info px-12 py-6 radius-4">Library</span>'
                    : '—');

            //$nameCol = '<strong>' . e($b->user->name ?? '') . '</strong>';

            // $active = $b->is_active
            //     ? '<span class="badge text-sm fw-semibold bg-dark-success-gradient px-20 py-9 radius-4 text-white">Active</span>'
            //     : '<span class="badge text-sm fw-semibold bg-dark-warning-gradient px-20 py-9 radius-4 text-white">Inactive</span>';

            $actions = '<div class="d-inline-flex justify-content-end gap-1 w-100">
                <a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center
                    bg-success-focus text-success-main AjaxModal"
                    data-ajax-modal="' . route('assign-specimen.edit', $b->id) . '"
                    data-size="xl"
                    data-onsuccess="BranchesIndex.onSaved"
                    title="Edit">
                    <iconify-icon icon="lucide:edit"></iconify-icon>
                </a>
                <a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-branch-delete"
                    data-id="' . $b->id . '"
                    data-url="' . route('assign-specimen.destroy', $b->id) . '"
                    title="Delete">
                    <iconify-icon icon="mdi:delete"></iconify-icon>
                </a>
            </div>';

            $statusLabel = match ($b->status) {
                // 'pending'   => '<span class="badge text-sm fw-semibold bg-info-600 px-20 py-9 radius-4 text-white">Pending</span>',
                'approved'  => '<span class="badge text-sm fw-semibold bg-success-600 px-20 py-9 radius-4 text-white">Approved</span>',
                // 'cancel'    => '<span class="badge text-sm fw-semibold bg-danger-600 px-20 py-9 radius-4 text-white">Cancel</span>',
                default     => '<span class="badge text-sm fw-semibold bg-lilac-600 px-20 py-9 radius-4 text-white">' . e(ucfirst($b->status)) . '</span>',
            };

            // All specimens are directly approved; status change modal commented out
            $statusBadge = $statusLabel;
            // $statusBadge = ($b->status === 'approved' || $b->status === 'cancel')
            //     ? $statusLabel
            //     : '<a href="javascript:void(0)" class="AjaxModal" data-ajax-modal="' . route('assign-specimen.statusModal', $b->id) . '" data-onsuccess="BranchesIndex.onSaved" data-size="sm">' . $statusLabel . '</a>';

            $actions = '<div class="d-inline-flex align-items-center gap-1">';
            $actions .= '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-info-focus text-info-main AjaxModal" data-ajax-modal="' . route('assign-specimen.show', $b->id) . '" data-size="lg" title="View Details"><iconify-icon icon="mdi:eye"></iconify-icon></a>';

            // Edit and delete for pending commented out since records are directly auto-approved
            // if ($b->status !== 'approved' && $b->status !== 'cancel') {
            //     $actions .= '<a href="' . route('assign-specimen.edit', $b->id) . '" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-success-focus text-success-main" title="Edit"><iconify-icon icon="lucide:edit"></iconify-icon></a>';
            //     $actions .= '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-branch-delete" data-id="' . $b->id . '" data-url="' . route('assign-specimen.destroy', $b->id) . '" title="Delete"><iconify-icon icon="mdi:delete"></iconify-icon></a>';
            // }

            $actions .= '</div>';

            $data[] = [
                $b->id,
                $nameCol,
                $typeBadge,
                $visited,
                $attachmentCol,
                $whenCol,
                $qtyDisplay,
                e($b->note ?? '—'),
                $statusBadge,
                $actions,
            ];
        }

        return response()->json([
            'draw'                 => $draw,
            'iTotalRecords'        => $total,
            'iTotalDisplayRecords' => $filtered,
            'aaData'               => $data,
        ]);
    }

    public function create()
    {
        return view('backend.modules.assign_specimen.create');
    }

    public function createModal()
    {
        return $this->create();
    }

    public function store(Request $req)
    {
        $visitType = $req->input('visit_type') === AssignSpecimen::VISIT_TYPE_VISIT_ONLY
            ? AssignSpecimen::VISIT_TYPE_VISIT_ONLY
            : AssignSpecimen::VISIT_TYPE_SPECIMEN;

        $itemsRules = $visitType === AssignSpecimen::VISIT_TYPE_SPECIMEN
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        $data = $req->validate([
            'visit_type'          => ['nullable', 'string', 'in:' . AssignSpecimen::VISIT_TYPE_SPECIMEN . ',' . AssignSpecimen::VISIT_TYPE_VISIT_ONLY],
            'user_id'             => ['required', 'integer', 'exists:users,id'],
            'customer_type'       => ['required', 'in:teacher,library'],
            'teacher_id'          => ['nullable', 'integer', 'exists:teachers,id', 'required_if:customer_type,teacher'],
            'library_id'          => ['nullable', 'integer', 'exists:libraries,id', 'required_if:customer_type,library'],
            'assign_inst_type'    => ['nullable', 'string', 'in:school,college,coaching,batch', 'required_if:customer_type,teacher'],
            'upazila_id'          => ['nullable', 'integer', 'exists:upazilas,id'],
            'district_id'         => ['nullable', 'integer', 'exists:districts,district_id'],
            'division_id'         => ['nullable', 'integer', 'exists:divisions,id'],
            'address'             => ['nullable', 'string', 'max:255'],
            'visit_date'          => ['nullable', 'date'],
            'latitude'            => ['nullable', 'numeric'],
            'longitude'           => ['nullable', 'numeric'],
            'note'                => ['nullable', 'string', 'max:255'],
            // 'attachment'       => ['nullable', 'required_if:customer_type,library', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'attachment'          => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'items'               => $itemsRules,
            'items.*.product_id'  => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.quantity'    => ['required_with:items', 'integer', 'min:1'],
        // ], [
        //     'attachment.required_if' => 'Attachment is required when recipient type is library.',
        ]);

        $data = $this->validateAndResolveLibraryLocation($data);

        $merged = [];
        if ($visitType === AssignSpecimen::VISIT_TYPE_SPECIMEN && !empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $pid = (int) $item['product_id'];
                $merged[$pid] = ($merged[$pid] ?? 0) + (int) $item['quantity'];
            }
        }

        DB::beginTransaction();
        try {
            // 1. Verify MR has sufficient specimen stock in hand before assigning (when giving products)
            if (!empty($merged)) {
                foreach ($merged as $productId => $qty) {
                    $stock = CurrentStock::where('user_id', $data['user_id'])
                        ->where('product_id', $productId)
                        ->lockForUpdate()
                        ->first();

                    $available = $stock ? (int) $stock->specimen_stock : 0;
                    if ($available < $qty) {
                        $prod = \App\Models\backend\Product::find($productId);
                        $productName = $prod?->name ?? ("Product #" . $productId);
                        throw new \Exception("Insufficient specimen stock for '{$productName}' (Available: {$available}, Requested: {$qty})");
                    }
                }
            }

            // 2. Create AssignSpecimen directly with approved status
            $specimen = AssignSpecimen::create([
                'user_id'          => $data['user_id'],
                'teacher_id'       => $data['customer_type'] === 'teacher' ? $data['teacher_id'] : null,
                'library_id'       => $data['customer_type'] === 'library' ? $data['library_id'] : null,
                'assign_inst_type' => $data['customer_type'] === 'teacher' ? ($data['assign_inst_type'] ?? null) : null,
                'upazila_id'       => $data['upazila_id'] ?? null,
                'district_id'      => $data['district_id'] ?? null,
                'division_id'      => $data['division_id'] ?? null,
                'address'          => $data['address'] ?? null,
                'visit_type'       => $visitType,
                'visit_date'       => !empty($data['visit_date']) ? $data['visit_date'] : now()->toDateString(),
                'latitude'         => $data['latitude'] ?? null,
                'longitude'        => $data['longitude'] ?? null,
                'note'             => $data['note'] ?? null,
                'attachment'       => $req->hasFile('attachment') ? uploadFile($req->file('attachment'), 'assign_specimen/attachments') : null,
                'status'           => 'approved',
            ]);

            // 3. Create items, decrement CurrentStock, and record StockLedger OUT (when giving products)
            if (!empty($merged)) {
                foreach ($merged as $productId => $qty) {
                    AssignSpecimenItem::create([
                        'assign_specimen_id' => $specimen->id,
                        'product_id'         => $productId,
                        'quantity'           => $qty,
                    ]);

                    $stock = CurrentStock::where('user_id', $data['user_id'])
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

            DB::commit();

            $successMsg = $visitType === AssignSpecimen::VISIT_TYPE_VISIT_ONLY
                ? 'Visit recorded successfully'
                : 'Specimen assigned and approved successfully';

            if ($req->ajax() || $req->wantsJson()) {
                return response()->json([
                    'ok'       => true,
                    'msg'      => $successMsg,
                    'redirect' => route('assign-specimen.index'),
                    'data'     => ['id' => $specimen->id]
                ]);
            }

            return redirect()->route('assign-specimen.index')->with('success', $successMsg);
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($req->ajax() || $req->wantsJson()) {
                return response()->json(['ok' => false, 'msg' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(AssignSpecimen $assignSpecimen)
    {
        $assignSpecimen->load([
            'items.product:id,name,thumbnail_image',
            'user:id,name,phone',
            'teacher.institution.upazila',
            'teacher.institution.district',
            'teacher.institution.division',
            'teacher.upazila',
            'teacher.district',
            'teacher.division',
            'library.upazila',
            'library.district',
            'library.division',
        ]);

        return view('backend.modules.assign_specimen.show', compact('assignSpecimen'));
    }

    public function edit(AssignSpecimen $assignSpecimen)
    {
        if ($assignSpecimen->status !== 'pending') {
            abort(403, 'Only pending records can be edited');
        }

        $assignSpecimen->load([
            'items.product:id,name,category_id,subcategory_id,thumbnail_image',
            'items.product.category:id,name',
            'items.product.subcategory:id,name',
            'user:id,name',
            'teacher.institution.upazila',
            'teacher.institution.district',
            'teacher.institution.division',
            'teacher.upazila',
            'teacher.district',
            'teacher.division',
            'library.upazila',
            'library.district',
            'library.division',
        ]);

        return view('backend.modules.assign_specimen.edit', compact('assignSpecimen'));
    }

    public function editModal(AssignSpecimen $assignSpecimen)
    {
        return $this->edit($assignSpecimen);
    }

    public function update(AssignSpecimen $assignSpecimen, Request $req)
    {
        // Pending check commented out - all assign specimens are auto-approved on creation
        // if ($assignSpecimen->status !== 'pending') {
        //     if ($req->ajax() || $req->wantsJson()) {
        //         return response()->json(['ok' => false, 'msg' => 'Only pending records can be updated'], 422);
        //     }
        //     return back()->with('error', 'Only pending records can be updated');
        // }

        $visitType = $req->input('visit_type') === AssignSpecimen::VISIT_TYPE_VISIT_ONLY
            ? AssignSpecimen::VISIT_TYPE_VISIT_ONLY
            : AssignSpecimen::VISIT_TYPE_SPECIMEN;

        $itemsRules = $visitType === AssignSpecimen::VISIT_TYPE_SPECIMEN
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        $data = $req->validate([
            'visit_type'          => ['nullable', 'string', 'in:' . AssignSpecimen::VISIT_TYPE_SPECIMEN . ',' . AssignSpecimen::VISIT_TYPE_VISIT_ONLY],
            'user_id'             => ['required', 'integer', 'exists:users,id'],
            'customer_type'       => ['required', 'in:teacher,library'],
            'teacher_id'          => ['nullable', 'integer', 'exists:teachers,id', 'required_if:customer_type,teacher'],
            'library_id'          => ['nullable', 'integer', 'exists:libraries,id', 'required_if:customer_type,library'],
            'assign_inst_type'    => ['nullable', 'string', 'in:school,college,coaching,batch', 'required_if:customer_type,teacher'],
            'upazila_id'          => ['nullable', 'integer', 'exists:upazilas,id'],
            'district_id'         => ['nullable', 'integer', 'exists:districts,district_id'],
            'division_id'         => ['nullable', 'integer', 'exists:divisions,id'],
            'address'             => ['nullable', 'string', 'max:255'],
            'visit_date'          => ['nullable', 'date'],
            'latitude'            => ['nullable', 'numeric'],
            'longitude'           => ['nullable', 'numeric'],
            'note'                => ['nullable', 'string', 'max:255'],
            // 'attachment'       => [$assignSpecimen->attachment ? 'nullable' : 'required_if:customer_type,library', 'nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'attachment'          => [$assignSpecimen->attachment ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt', 'max:10240'],
            'items'               => $itemsRules,
            'items.*.product_id'  => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.quantity'    => ['required_with:items', 'integer', 'min:1'],
        // ], [
        //     'attachment.required_if' => 'Attachment is required when recipient type is library.',
        ]);

        $data = $this->validateAndResolveLibraryLocation($data);

        $merged = [];
        if ($visitType === AssignSpecimen::VISIT_TYPE_SPECIMEN && !empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $pid = (int) $item['product_id'];
                $merged[$pid] = ($merged[$pid] ?? 0) + (int) $item['quantity'];
            }
        }

        DB::beginTransaction();
        try {
            $assignSpecimen->update([
                'user_id'          => $data['user_id'],
                'teacher_id'       => $data['customer_type'] === 'teacher' ? $data['teacher_id'] : null,
                'library_id'       => $data['customer_type'] === 'library' ? $data['library_id'] : null,
                'assign_inst_type' => $data['customer_type'] === 'teacher' ? ($data['assign_inst_type'] ?? null) : null,
                'upazila_id'       => $data['upazila_id'] ?? null,
                'district_id'      => $data['district_id'] ?? null,
                'division_id'      => $data['division_id'] ?? null,
                'address'          => $data['address'] ?? null,
                'visit_type'       => $visitType,
                'visit_date'       => !empty($data['visit_date']) ? $data['visit_date'] : now()->toDateString(),
                'latitude'         => $data['latitude'] ?? null,
                'longitude'        => $data['longitude'] ?? null,
                'note'             => $data['note'] ?? null,
                'attachment'       => $req->hasFile('attachment') ? uploadFile($req->file('attachment'), 'assign_specimen/attachments') : $assignSpecimen->attachment,
            ]);

            $assignSpecimen->items()->delete();

            if (!empty($merged)) {
                foreach ($merged as $productId => $qty) {
                    $assignSpecimen->items()->create([
                        'product_id' => $productId,
                        'quantity'   => $qty,
                    ]);
                }
            }

            DB::commit();

            if ($req->ajax() || $req->wantsJson()) {
                return response()->json([
                    'ok'       => true,
                    'msg'      => 'Assignment updated successfully',
                    'redirect' => route('assign-specimen.index')
                ]);
            }

            return redirect()->route('assign-specimen.index')->with('success', 'Assignment updated successfully');
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($req->ajax() || $req->wantsJson()) {
                return response()->json(['ok' => false, 'msg' => $e->getMessage()], 500);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function upazilasSelect2(Request $request)
    {
        $term   = trim($request->input('q', ''));
        $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
        $repId  = $request->filled('marketing_representative_id') ? (int) $request->input('marketing_representative_id') : null;

        $query = Upazila::query()->with('upazila_district.district_division');

        if ($userId || $repId) {
            $upazilaIds = $this->resolveMrUpazilaIds($userId, $repId);
            if (!empty($upazilaIds)) {
                $query->whereIn('id', $upazilaIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('upazila_name', 'like', "%{$term}%")
                  ->orWhere('upazila_bn_name', 'like', "%{$term}%");
            });
        }

        $upazilas = $query->orderBy('upazila_name')->limit(50)->get();

        return response()->json([
            'results' => $upazilas->map(function ($u) {
                $dist = $u->upazila_district;
                $div = $dist?->district_division;
                return [
                    'id'            => $u->id,
                    'text'          => $u->upazila_name . ($dist ? " ({$dist->district_name})" : ''),
                    'upazila_id'    => $u->id,
                    'upazila_name'  => $u->upazila_name,
                    'district_id'   => $dist?->district_id,
                    'district_name' => $dist?->district_name ?? '',
                    'division_id'   => $div?->id,
                    'division_name' => $div?->name ?? ($div?->bn_name ?? ''),
                ];
            })->values(),
        ]);
    }

    
    public function librariesSelect2(Request $request)
    {
        $term      = trim($request->input('q', ''));
        $userId    = $request->filled('user_id') ? (int) $request->input('user_id') : null;
        $repId     = $request->filled('marketing_representative_id') ? (int) $request->input('marketing_representative_id') : null;
        $upazilaId = $request->filled('upazila_id') ? (int) $request->input('upazila_id') : null;

        $assignedUpazilaIds = $this->resolveMrUpazilaIds($userId, $repId);
        if (empty($assignedUpazilaIds)) {
            return response()->json(['results' => []]);
        }

        $targetUpazilaIds = $assignedUpazilaIds;
        if ($upazilaId) {
            if (!in_array($upazilaId, $assignedUpazilaIds, true)) {
                return response()->json(['results' => []]);
            }
            $targetUpazilaIds = [$upazilaId];
        }

        $libraries = Library::query()
            ->with(['upazila', 'district', 'division'])
            ->where('status', 1)
            ->whereIn('upazila_id', $targetUpazilaIds)
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($b) use ($term) {
                    $b->where('library_name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->orderBy('library_name')
            ->limit(50)
            ->get();

        return response()->json([
            'results' => $libraries->map(function ($lib) {
                $upzName = $lib->upazila?->upazila_name ?? '';
                $text    = $lib->library_name;
                if ($lib->code) {
                    $text .= " ({$lib->code})";
                }
                if ($upzName) {
                    $text .= " - {$upzName}";
                }

                return [
                    'id'            => $lib->id,
                    'text'          => $text,
                    'library_name'  => $lib->library_name,
                    'phone'         => $lib->phone ?? '',
                    'upazila_id'    => $lib->upazila_id,
                    'upazila_name'  => $upzName,
                    'district_id'   => $lib->district_id,
                    'district_name' => $lib->district?->district_name ?? '',
                    'division_id'   => $lib->division_id,
                    'division_name' => $lib->division?->name ?? ($lib->division?->bn_name ?? ''),
                    'address'       => $lib->address ?? '',
                ];
            })->values(),
        ]);
    }

    /**
     * Collect all unique upazila IDs assigned to the representative via territories and primary upazila.
     *
     * @return int[]
     */
    private function resolveMrUpazilaIds(?int $userId, ?int $repId = null): array
    {
        if (!$userId && !$repId) {
            return [];
        }

        $repQuery = MarketingRepresentative::with('territories');
        if ($repId) {
            $repQuery->where('id', $repId);
        } else {
            $repQuery->where('user_id', $userId);
        }

        $upazilaIds = [];
        foreach ($repQuery->get() as $rep) {
            $territoryIds = $rep->territories->pluck('upazila_id')->filter()->all();
            $upazilaIds   = array_merge($upazilaIds, $territoryIds);
            if ($rep->upazila_id) {
                $upazilaIds[] = $rep->upazila_id;
            }
        }

        return array_values(array_unique(array_map('intval', array_filter($upazilaIds))));
    }

    
    private function validateAndResolveLibraryLocation(array $data): array
    {
        if (($data['customer_type'] ?? null) !== 'library' || empty($data['library_id'])) {
            return $data;
        }

        $library            = Library::find($data['library_id']);
        $assignedUpazilaIds = $this->resolveMrUpazilaIds((int) $data['user_id']);

        if (!$library || empty($assignedUpazilaIds) || !in_array((int) $library->upazila_id, $assignedUpazilaIds, true)) {
            throw ValidationException::withMessages([
                'library_id' => ['Selected library does not belong to this representative\'s assigned upazilas.'],
            ]);
        }

        $data['upazila_id']  = $data['upazila_id'] ?? $library->upazila_id;
        $data['district_id'] = $data['district_id'] ?? $library->district_id;
        $data['division_id'] = $data['division_id'] ?? $library->division_id;
        $data['address']     = $data['address'] ?? $library->address;

        return $data;
    }

    public function teachersByPhoneSelect2(Request $request)
    {
        $term = trim($request->input('q', ''));
        $upazilaId = $request->input('upazila_id');
        $institutionId = $request->input('institution_id');

        $query = Teacher::query()
            ->with(['institution.upazila', 'institution.district', 'institution.division', 'upazila', 'district', 'division'])
            ->when($institutionId, function ($q) use ($institutionId) {
                $q->where('institution_id', $institutionId);
            })
            ->when(!$institutionId && $upazilaId, function ($q) use ($upazilaId) {
                $q->where(function ($sub) use ($upazilaId) {
                    $sub->where('upazila_id', $upazilaId)
                        ->orWhereHas('institution', fn($inst) => $inst->where('upazila_id', $upazilaId));
                });
            })
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($b) use ($term) {
                    $b->where('phone', 'like', "%{$term}%")
                        ->orWhere('teacher_name', 'like', "%{$term}%");
                });
            })
            ->orderByRaw("CASE WHEN phone IS NOT NULL AND phone != '' THEN 0 ELSE 1 END")
            ->orderBy('phone')
            ->limit(30);

        $teachers = $query->get();

        return response()->json([
            'results' => $teachers->map(function ($teacher) {
                $inst = $teacher->institution;
                $instName = $inst?->institution_name ?? '';
                $upazila = $teacher->upazila ?? ($inst?->upazila);
                $district = $teacher->district ?? ($inst?->district);
                $division = $teacher->division ?? ($inst?->division);

                $text = $teacher->phone ?: 'No Phone';
                if ($teacher->teacher_name) {
                    $text .= ' (' . $teacher->teacher_name . ')';
                }
                if ($instName) {
                    $text .= ' - ' . $instName;
                }

                return [
                    'id'               => $teacher->id,
                    'text'             => $text,
                    'teacher_name'     => $teacher->teacher_name ?? '',
                    'phone'            => $teacher->phone ?? '',
                    'institution_id'   => $teacher->institution_id,
                    'institution_name' => $instName,
                    'upazila_id'       => $upazila?->id,
                    'upazila_name'     => $upazila?->upazila_name ?? '',
                    'district_id'      => $district?->district_id,
                    'district_name'    => $district?->district_name ?? '',
                    'division_id'      => $division?->id,
                    'division_name'    => $division?->name ?? ($division?->bn_name ?? ''),
                    'address'          => $teacher->address ?: ($inst?->address ?? ''),
                ];
            })->values(),
        ]);
    }

    public function institutionsSelect2(Request $request)
    {
        $term = trim($request->input('q', ''));
        $upazilaId = $request->input('upazila_id');

        // Strictly enforce that if upazila_id is not given, return empty results!
        if (!$upazilaId) {
            return response()->json(['results' => []]);
        }

        $query = Institution::query()
            ->with(['upazila', 'district', 'division'])
            ->where(function ($q) use ($upazilaId) {
                $q->where('upazila_id', $upazilaId)
                  ->orWhereHas('teachers', fn($t) => $t->where('upazila_id', $upazilaId));
            })
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($b) use ($term) {
                    $b->where('institution_name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
            })
            ->orderBy('institution_name')
            ->limit(50);

        $institutions = $query->get();

        return response()->json([
            'results' => $institutions->map(function ($inst) {
                $name = $inst->institution_name ?: $inst->name;
                return [
                    'id'            => $inst->id,
                    'text'          => $name . ($inst->code ? " ({$inst->code})" : ''),
                    'upazila_id'    => $inst->upazila_id,
                    'upazila_name'  => $inst->upazila?->upazila_name ?? '',
                    'district_id'   => $inst->district_id,
                    'district_name' => $inst->district?->district_name ?? '',
                    'division_id'   => $inst->division_id,
                    'division_name' => $inst->division?->name ?? ($inst->division?->bn_name ?? ''),
                    'address'       => $inst->address ?? '',
                ];
            })->values(),
        ]);
    }

    public function destroy(AssignSpecimen $assignSpecimen)
    {
        // Pending check commented out - all assign specimens are auto-approved on creation
        // if ($assignSpecimen->status !== 'pending') {
        //     return response()->json(['ok' => false, 'msg' => 'Only pending records can be deleted.'], 422);
        // }

        $assignSpecimen->items()->delete();
        $assignSpecimen->delete();

        return response()->json(['ok' => true, 'msg' => 'Deleted Successfully']);
    }

    public function statusModal(AssignSpecimen $assignSpecimen)
    {
        $assignSpecimen->load(['items.product:id,name', 'user:id,name', 'teacher:id,teacher_name', 'library:id,library_name']);

        return view('backend.modules.assign_specimen.statusModal', compact('assignSpecimen'));
    }

    public function updateStatus(AssignSpecimen $assignSpecimen, Request $req)
    {
        // Direct auto-approval is now active on creation; manual pending/cancel status transitions commented out
        /*
        $data = $req->validate([
            'status' => ['required', 'string', 'in:pending,approved,cancel'],
        ]);

        if ($assignSpecimen->status === 'approved') {
            return response()->json(['ok' => false, 'msg' => 'Approved record cannot be updated'], 422);
        }

        if ($assignSpecimen->status === 'cancel') {
            return response()->json(['ok' => false, 'msg' => 'Cancelled record cannot be updated'], 422);
        }

        if ($data['status'] === 'pending') {
            return response()->json(['ok' => true, 'msg' => 'Status is already pending']);
        }

        if ($data['status'] === 'cancel') {
            $assignSpecimen->status = 'cancel';
            $assignSpecimen->save();

            return response()->json(['ok' => true, 'msg' => 'Specimen assignment cancelled successfully.']);
        }
        */

        if ($assignSpecimen->status === 'approved') {
            return response()->json(['ok' => true, 'msg' => 'Specimen is already approved.']);
        }

        $assignSpecimen->load('items.product');

        if ($assignSpecimen->items->isEmpty() && !$assignSpecimen->isVisitOnly()) {
            return response()->json(['ok' => false, 'msg' => 'No items to approve'], 422);
        }

        try {
            DB::transaction(function () use ($assignSpecimen) {
                foreach ($assignSpecimen->items as $item) {
                    $stock = CurrentStock::where('user_id', $assignSpecimen->user_id)
                        ->where('product_id', $item->product_id)
                        ->lockForUpdate()
                        ->first();

                    $available = $stock ? (int) $stock->specimen_stock : 0;
                    $requested = (int) $item->quantity;

                    if ($available < $requested) {
                        $productName = $item->product?->name ?? ('Product #' . $item->product_id);
                        throw new \Exception("Insufficient specimen stock for {$productName} (Available: {$available}, Requested: {$requested})");
                    }

                    $stock->decrement('specimen_stock', $item->quantity);
                    $stock->current_stock = (int) $stock->specimen_stock + (int) $stock->sale_stock;
                    $stock->save();

                    StockLedger::create([
                        'ref_type'   => 'Assign',
                        'ref_id'     => $assignSpecimen->id,
                        'product_id' => $item->product_id,
                        'stock_type' => 'specimen',
                        'quantity'   => $item->quantity,
                        'direction'  => 'OUT',
                        'note'       => $assignSpecimen->note ?? '',
                    ]);
                }

                $assignSpecimen->status = 'approved';
                $assignSpecimen->save();
            });

            return response()->json(['ok' => true, 'msg' => 'Specimen approved successfully.']);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'msg' => $e->getMessage()], 409);
        }
    }
}
