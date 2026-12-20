<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\backend\BookReturn;
use App\Models\backend\CurrentStock;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookReturnController extends Controller
{
    public function index()
    {
        return view('backend.modules.book_returns.index');
    }

    public function createModal()
    {
        return view('backend.modules.book_returns.create_modal');
    }

    public function editModal(BookReturn $bookReturn)
    {
        if ($bookReturn->status === 'received') {
            return response()->json([
                'ok'  => false,
                'msg' => 'Received book returns cannot be edited.',
            ], 422);
        }

        $bookReturn->load(['representative.user', 'product']);

        $returnItems = $bookReturn->return_group_id
            ? BookReturn::with('product')
                ->where('return_group_id', $bookReturn->return_group_id)
                ->orderBy('id')
                ->get()
            : collect([$bookReturn]);

        $stockMap = [];
        $repUserId = $bookReturn->representative?->user_id;
        if ($repUserId) {
            $productIds = $returnItems->pluck('product_id')->unique()->filter()->all();
            if (!empty($productIds)) {
                $stocks = CurrentStock::where('user_id', $repUserId)
                    ->whereIn('product_id', $productIds)
                    ->get()
                    ->keyBy('product_id');

                foreach ($stocks as $pid => $st) {
                    $stockMap[(int) $pid] = [
                        'specimen' => (int) $st->specimen_stock,
                        'sale'     => (int) $st->sale_stock,
                    ];
                }
            }
        }

        return view('backend.modules.book_returns.edit_modal', compact('bookReturn', 'returnItems', 'stockMap'));
    }

    public function show(BookReturn $bookReturn)
    {
        $bookReturn->load(['representative.user', 'product']);

        $returnItems = $bookReturn->return_group_id
            ? BookReturn::with('product:id,name,sku,slug')
                ->where('return_group_id', $bookReturn->return_group_id)
                ->orderBy('id')
                ->get()
            : collect([$bookReturn]);

        return view('backend.modules.book_returns.show', compact('bookReturn', 'returnItems'));
    }

    public function listAjax(Request $request)
    {
        $columns = [
            'id',
            'representative_name',
            'product_name',
            'return_type',
            'returned_quantity',
            'note',
            'status',
            'received_by',
            'received_date',
        ];
        $sortable = [
            'id' => 'book_returns.id',
            'representative_name' => 'us.name',
            'product_name' => 'p.name',
            'return_type' => 'book_returns.return_type',
            'returned_quantity' => 'book_returns.returned_quantity',
            'note' => 'book_returns.note',
            'status' => 'book_returns.status',
            'received_by' => 'book_returns.received_by',
            'received_date' => 'book_returns.received_date',
        ];

        $draw = (int) $request->input('draw');
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $orderIndex = (int) $request->input('order.0.column', 0);
        $orderDirection = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $search = trim($request->input('search.value', ''));

        $query = BookReturn::query()
            ->leftJoin('marketing_representatives as mr', 'mr.id', '=', 'book_returns.marketing_representative_id')
            ->leftJoin('users as us', 'us.id', '=', 'mr.user_id')
            ->leftJoin('products as p', 'p.id', '=', 'book_returns.product_id')
            ->selectRaw('
                MIN(book_returns.id) as id,
                MAX(book_returns.marketing_representative_id) as marketing_representative_id,
                MAX(us.name) as representative_name,
                MAX(mr.employee_id) as representative_employee_id,
                GROUP_CONCAT(DISTINCT p.name ORDER BY book_returns.id SEPARATOR "|||") as product_name,
                COUNT(book_returns.id) as product_count,
                GROUP_CONCAT(DISTINCT book_returns.return_type ORDER BY book_returns.id SEPARATOR ",") as return_types,
                SUM(book_returns.returned_quantity) as returned_quantity,
                MAX(book_returns.note) as note,
                MAX(book_returns.status) as status,
                MAX(book_returns.received_by) as received_by,
                MAX(book_returns.received_date) as received_date
            ')
            ->groupByRaw('COALESCE(book_returns.return_group_id, CAST(book_returns.id AS CHAR))');

        $total = DB::query()->fromSub(clone $query, 'br_total')->count();

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('us.name', 'like', "%{$search}%")
                    ->orWhere('mr.employee_id', 'like', "%{$search}%")
                    ->orWhere('p.name', 'like', "%{$search}%")
                    ->orWhere('book_returns.note', 'like', "%{$search}%")
                    ->orWhere('book_returns.status', 'like', "%{$search}%")
                    ->orWhere('book_returns.received_by', 'like', "%{$search}%")
                    ->orWhere('book_returns.received_date', 'like', "%{$search}%")
                    ->orWhere('book_returns.returned_quantity', 'like', "%{$search}%");
            });
        }

        $filtered = DB::query()->fromSub(clone $query, 'br_filtered')->count();

        $orderColumn = $columns[$orderIndex] ?? 'id';
        $groupSortable = [
            'id' => 'id',
            'representative_name' => 'representative_name',
            'product_name' => 'product_name',
            'return_type' => 'return_types',
            'returned_quantity' => 'returned_quantity',
            'note' => 'note',
            'status' => 'status',
            'received_by' => 'received_by',
            'received_date' => 'received_date',
        ];
        $query->orderBy($groupSortable[$orderColumn] ?? 'id', $orderDirection);

        $data = $query->skip($start)->take($length)->get()->map(function ($bookReturn) {
            $status = match ($bookReturn->status) {
                'received' => '<span class="bg-success-focus text-success-600 border border-success-main px-12 py-4 radius-4 fw-medium text-sm">Received</span>',
                'partial' => '<span class="bg-info-focus text-info-600 border border-info-main px-12 py-4 radius-4 fw-medium text-sm">Partially Returned</span>',
                'rejected' => '<span class="bg-danger-focus text-danger-600 border border-danger-main px-12 py-4 radius-4 fw-medium text-sm">Rejected</span>',
                default => '<span class="bg-warning-focus text-warning-600 border border-warning-main px-12 py-4 radius-4 fw-medium text-sm">Pending</span>',
            };

            $showUrl = route('book-return.book-returns.show', $bookReturn->id);
            $editUrl = route('book-return.book-returns.editModal', $bookReturn->id);
            $deleteUrl = route('book-return.book-returns.destroy', $bookReturn->id);

            $editBtn = $bookReturn->status !== 'received'
                ? '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-success-focus text-success-main AjaxModal" data-ajax-modal="' . $editUrl . '" data-size="xl" data-onload="BookReturnsIndex.onLoad" data-onsuccess="BookReturnsIndex.onSaved" title="Edit"><iconify-icon icon="lucide:edit"></iconify-icon></a>'
                : '';

            $actions = '<div class="d-inline-flex align-items-center justify-content-end gap-1 w-100">'
                . '<a href="' . $showUrl . '" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-info-focus text-info-main" title="View"><iconify-icon icon="lucide:eye"></iconify-icon></a>'
                . $editBtn
                . '<a href="#" class="w-32-px h-32-px rounded-circle d-inline-flex align-items-center justify-content-center bg-danger-focus text-danger-main btn-book-return-delete" data-url="' . $deleteUrl . '" title="Delete"><iconify-icon icon="mdi:delete"></iconify-icon></a>'
                . '</div>';

            $types = array_filter(explode(',', (string) $bookReturn->return_types));
            $typeBadges = [];
            foreach ($types as $t) {
                if ($t === 'sale') {
                    $typeBadges[] = '<span class="badge bg-primary-subtle text-primary-700 border border-primary-subtle text-xs px-8 py-3">Sale Copy</span>';
                } else {
                    $typeBadges[] = '<span class="badge bg-info-subtle text-info-700 border border-info-subtle text-xs px-8 py-3">Specimen</span>';
                }
            }
            $typeBadge = !empty($typeBadges)
                ? implode(' ', $typeBadges)
                : '<span class="badge bg-info-subtle text-info-700 border border-info-subtle text-xs px-8 py-3">Specimen</span>';

            $productNames = array_filter(explode('|||', (string) $bookReturn->product_name));
            $visibleNames = array_slice($productNames, 0, 3);
            $moreCount = max(0, count($productNames) - count($visibleNames));
            $productDisplay = implode(', ', $visibleNames);
            if ($moreCount > 0) {
                $productDisplay .= ' +' . $moreCount . ' more';
            }

            return [
                (int) $bookReturn->id,
                e($bookReturn->representative_name ?: '-'),
                e($productDisplay ?: '-'),
                $typeBadge,
                (int) $bookReturn->returned_quantity,
                e($bookReturn->note ?: '-'),
                $status,
                e($bookReturn->received_by ?: '-'),
                $bookReturn->received_date ? \Illuminate\Support\Carbon::parse($bookReturn->received_date)->format('d M, Y') : '-',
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
        if ($request->has('items') && is_array($request->input('items'))) {
            $header = $request->validate([
                'marketing_representative_id' => ['required', 'integer', Rule::exists('marketing_representatives', 'id')],
                'note'                        => ['nullable', 'string', 'max:1000'],
                'status'                      => ['required', Rule::in(array_keys(BookReturn::STATUSES))],
                'received_by'                 => ['nullable', 'string', 'max:191'],
                'received_date'               => ['nullable', 'date'],
                'items'                       => ['required', 'array', 'min:1'],
                'items.*.product_id'          => ['required', 'integer', Rule::exists('products', 'id')],
                'items.*.return_type'         => ['required', 'string', Rule::in(['specimen', 'sale'])],
                'items.*.returned_quantity'   => ['required', 'integer', 'min:1', 'max:1000000'],
            ]);

            if (empty($header['received_date'])) {
                $header['received_date'] = null;
            }

            // Merge duplicate (product_id, return_type) rows so stock check is accurate
            $mergedItems = [];
            foreach ($header['items'] as $item) {
                $pid = (int) $item['product_id'];
                $type = $item['return_type'];
                $key = $pid . '_' . $type;
                if (!isset($mergedItems[$key])) {
                    $mergedItems[$key] = [
                        'product_id'        => $pid,
                        'return_type'       => $type,
                        'returned_quantity' => 0,
                    ];
                }
                $mergedItems[$key]['returned_quantity'] += (int) $item['returned_quantity'];
            }

            try {
                $groupId = (string) Str::uuid();
                return DB::transaction(function () use ($header, $mergedItems, $groupId) {
                    $createdIds = [];

                    foreach ($mergedItems as $item) {
                        $bookReturn = BookReturn::create([
                            'return_group_id'             => $groupId,
                            'marketing_representative_id' => $header['marketing_representative_id'],
                            'product_id'                  => $item['product_id'],
                            'return_type'                 => $item['return_type'],
                            'issued_quantity'             => (int) $item['returned_quantity'],
                            'returned_quantity'           => (int) $item['returned_quantity'],
                            'note'                        => $header['note'] ?? null,
                            'status'                      => $header['status'],
                            'received_by'                 => $header['received_by'] ?? null,
                            'received_date'               => $header['received_date'],
                        ]);

                        if (in_array($bookReturn->status, ['received', 'partial'], true) && (int) $bookReturn->returned_quantity > 0) {
                            $this->adjustStockForReturn($bookReturn, 0, (int) $bookReturn->returned_quantity);
                        }

                        $createdIds[] = $bookReturn->id;
                    }

                    $count = count($createdIds);

                    return response()->json([
                        'ok'    => true,
                        'id'    => $createdIds[0] ?? null,
                        'ids'   => $createdIds,
                        'count' => $count,
                        'msg'   => $count > 1 ? "{$count} book returns created." : 'Book return created.',
                    ]);
                });
            } catch (\Throwable $e) {
                return response()->json([
                    'ok'  => false,
                    'msg' => $e->getMessage(),
                ], 422);
            }
        }

        $data = $this->validated($request);
        $data['return_group_id'] = (string) Str::uuid();

        try {
            return DB::transaction(function () use ($data) {
                $bookReturn = BookReturn::create($data);

                if (in_array($bookReturn->status, ['received', 'partial'], true) && (int) $bookReturn->returned_quantity > 0) {
                    $this->adjustStockForReturn($bookReturn, 0, (int) $bookReturn->returned_quantity);
                }

                return response()->json([
                    'ok' => true,
                    'id' => $bookReturn->id,
                    'msg' => 'Book return created.',
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'msg' => $e->getMessage(),
            ], 422);
        }
    }

    public function update(Request $request, BookReturn $bookReturn)
    {
        if ($bookReturn->status === 'received') {
            return response()->json([
                'ok'  => false,
                'msg' => 'Received book returns cannot be edited.',
            ], 422);
        }

        if ($request->has('items') && is_array($request->input('items'))) {
            $header = $request->validate([
                'marketing_representative_id' => ['required', 'integer', Rule::exists('marketing_representatives', 'id')],
                'note'                        => ['nullable', 'string', 'max:1000'],
                'status'                      => ['required', Rule::in(array_keys(BookReturn::STATUSES))],
                'received_by'                 => ['nullable', 'string', 'max:191'],
                'received_date'               => ['nullable', 'date'],
                'items'                       => ['required', 'array', 'min:1'],
                'items.*.product_id'          => ['required', 'integer', Rule::exists('products', 'id')],
                'items.*.return_type'         => ['required', 'string', Rule::in(['specimen', 'sale'])],
                'items.*.returned_quantity'   => ['required', 'integer', 'min:1', 'max:1000000'],
            ]);

            if (empty($header['received_date'])) {
                $header['received_date'] = null;
            }

            $mergedItems = [];
            foreach ($header['items'] as $item) {
                $pid = (int) $item['product_id'];
                $type = $item['return_type'];
                $key = $pid . '_' . $type;
                if (!isset($mergedItems[$key])) {
                    $mergedItems[$key] = [
                        'product_id'        => $pid,
                        'return_type'       => $type,
                        'returned_quantity' => 0,
                    ];
                }
                $mergedItems[$key]['returned_quantity'] += (int) $item['returned_quantity'];
            }

            try {
                return DB::transaction(function () use ($bookReturn, $header, $mergedItems) {
                    $groupId = $bookReturn->return_group_id ?: (string) Str::uuid();
                    $existingRows = $bookReturn->return_group_id
                        ? BookReturn::where('return_group_id', $bookReturn->return_group_id)->orderBy('id')->get()
                        : collect([$bookReturn]);

                    $newRepId = (int) $header['marketing_representative_id'];
                    $newIsEffective = in_array($header['status'], ['received', 'partial'], true);

                    $existingByKey = [];
                    foreach ($existingRows as $row) {
                        $oldIsEffective = in_array($row->status, ['received', 'partial'], true);
                        $oldEffQty = $oldIsEffective ? (int) $row->returned_quantity : 0;
                        $oldType = $row->return_type ?: 'specimen';
                        $key = ((int) $row->product_id) . '_' . $oldType;

                        $keepInNew = ((int) $row->marketing_representative_id === $newRepId) && isset($mergedItems[$key]) && $newIsEffective;
                        if ($oldEffQty > 0 && !$keepInNew) {
                            $this->restoreStock(
                                (int) $row->marketing_representative_id,
                                (int) $row->product_id,
                                $oldEffQty,
                                $row->id,
                                'Book Return #' . $row->id . ' updated - Stock restored',
                                $oldType
                            );
                            $oldEffQty = 0;
                        }

                        if (!isset($existingByKey[$key])) {
                            $existingByKey[$key] = ['row' => $row, 'oldEffQty' => $oldEffQty];
                        } else {
                            if ($oldEffQty > 0) {
                                $this->restoreStock(
                                    (int) $row->marketing_representative_id,
                                    (int) $row->product_id,
                                    $oldEffQty,
                                    $row->id,
                                    'Book Return #' . $row->id . ' merged - Stock restored',
                                    $oldType
                                );
                            }
                            $row->delete();
                        }
                    }

                    foreach ($mergedItems as $key => $item) {
                        $newQty = (int) $item['returned_quantity'];
                        if (isset($existingByKey[$key])) {
                            $row = $existingByKey[$key]['row'];
                            $oldEffQty = $existingByKey[$key]['oldEffQty'];
                            unset($existingByKey[$key]);

                            $row->update([
                                'return_group_id'             => $groupId,
                                'marketing_representative_id' => $newRepId,
                                'product_id'                  => $item['product_id'],
                                'return_type'                 => $item['return_type'],
                                'issued_quantity'             => $newQty,
                                'returned_quantity'           => $newQty,
                                'note'                        => $header['note'] ?? null,
                                'status'                      => $header['status'],
                                'received_by'                 => $header['received_by'] ?? null,
                                'received_date'               => $header['received_date'],
                            ]);
                        } else {
                            $oldEffQty = 0;
                            $row = BookReturn::create([
                                'return_group_id'             => $groupId,
                                'marketing_representative_id' => $newRepId,
                                'product_id'                  => $item['product_id'],
                                'return_type'                 => $item['return_type'],
                                'issued_quantity'             => $newQty,
                                'returned_quantity'           => $newQty,
                                'note'                        => $header['note'] ?? null,
                                'status'                      => $header['status'],
                                'received_by'                 => $header['received_by'] ?? null,
                                'received_date'               => $header['received_date'],
                            ]);
                        }

                        $newEffQty = $newIsEffective ? $newQty : 0;
                        $diff = $newEffQty - $oldEffQty;
                        if ($diff > 0) {
                            $this->adjustStockForReturn($row, $oldEffQty, $newEffQty);
                        } elseif ($diff < 0) {
                            $this->restoreStock(
                                (int) $row->marketing_representative_id,
                                (int) $row->product_id,
                                abs($diff),
                                $row->id,
                                'Book Return #' . $row->id . ' adjusted - Stock restored',
                                $row->return_type ?: 'specimen'
                            );
                        }
                    }

                    // Delete any leftover old rows that were removed
                    foreach ($existingByKey as $leftover) {
                        $leftover['row']->delete();
                    }

                    $mrUserId = $bookReturn->marketingRepresentative?->user_id;
                    $newStatus = $bookReturn->fresh()?->status;
                    if ($mrUserId && in_array($newStatus, ['received', 'partial', 'cancelled'], true)) {
                        \App\Services\NotificationService::notifyMr(
                            (int) $mrUserId,
                            'Book Return ' . ucfirst($newStatus),
                            'Your book return #' . $bookReturn->id . ' status is now ' . $newStatus . '.',
                            'book_return',
                            (int) $bookReturn->id
                        );
                    }

                    return response()->json([
                        'ok'  => true,
                        'msg' => 'Book return updated.',
                    ]);
                });
            } catch (\Throwable $e) {
                return response()->json([
                    'ok'  => false,
                    'msg' => $e->getMessage(),
                ], 422);
            }
        }

        $data = $this->validated($request);

        try {
            return DB::transaction(function () use ($bookReturn, $data) {
                $oldStatus = $bookReturn->status;
                $oldReturnedQty = (int) $bookReturn->returned_quantity;
                $oldRepresentativeId = (int) $bookReturn->marketing_representative_id;
                $oldProductId = (int) $bookReturn->product_id;
                $oldReturnType = $bookReturn->return_type ?: 'specimen';
                $newReturnType = $data['return_type'] ?? 'specimen';

                $oldEffectiveQty = in_array($oldStatus, ['received', 'partial'], true) ? $oldReturnedQty : 0;
                $newEffectiveQty = in_array($data['status'], ['received', 'partial'], true) ? (int) $data['returned_quantity'] : 0;

                // If representative, product, or return_type changed while previously deducted, restore old stock first
                if ($oldEffectiveQty > 0 && (
                    $oldRepresentativeId !== (int) $data['marketing_representative_id'] ||
                    $oldProductId !== (int) $data['product_id'] ||
                    $oldReturnType !== $newReturnType
                )) {
                    $this->restoreStock($oldRepresentativeId, $oldProductId, $oldEffectiveQty, $bookReturn->id, 'Book Return #' . $bookReturn->id . ' updated (Target/Type changed) - Stock restored', $oldReturnType);
                    $oldEffectiveQty = 0;
                }

                $bookReturn->update($data);

                $diff = $newEffectiveQty - $oldEffectiveQty;
                if ($diff !== 0) {
                    if ($diff > 0) {
                        $this->adjustStockForReturn($bookReturn, $oldEffectiveQty, $newEffectiveQty);
                    } else {
                        $restoreQty = abs($diff);
                        $this->restoreStock((int) $bookReturn->marketing_representative_id, (int) $bookReturn->product_id, $restoreQty, $bookReturn->id, 'Book Return #' . $bookReturn->id . ' adjusted - Stock restored', $bookReturn->return_type ?: 'specimen');
                    }
                }

                $mrUserId = $bookReturn->marketingRepresentative?->user_id;
                if ($mrUserId && in_array($bookReturn->status, ['received', 'partial', 'cancelled'], true)) {
                    \App\Services\NotificationService::notifyMr(
                        (int) $mrUserId,
                        'Book Return ' . ucfirst($bookReturn->status),
                        'Your book return #' . $bookReturn->id . ' status is now ' . $bookReturn->status . '.',
                        'book_return',
                        (int) $bookReturn->id
                    );
                }

                return response()->json([
                    'ok' => true,
                    'msg' => 'Book return updated.',
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'msg' => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy(BookReturn $bookReturn)
    {
        try {
            return DB::transaction(function () use ($bookReturn) {
                $rows = $bookReturn->return_group_id
                    ? BookReturn::where('return_group_id', $bookReturn->return_group_id)->get()
                    : collect([$bookReturn]);

                foreach ($rows as $row) {
                    if (in_array($row->status, ['received', 'partial'], true) && (int) $row->returned_quantity > 0) {
                        $this->restoreStock(
                            (int) $row->marketing_representative_id,
                            (int) $row->product_id,
                            (int) $row->returned_quantity,
                            $row->id,
                            'Book Return #' . $row->id . ' deleted - Stock restored',
                            $row->return_type ?: 'specimen'
                        );
                    }

                    $row->delete();
                }

                return response()->json(['ok' => true, 'msg' => 'Book return deleted.']);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'msg' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Deduct returned books from Marketing Representative's CurrentStock and record StockLedger.
     */
    protected function adjustStockForReturn(BookReturn $bookReturn, int $alreadyDeducted, int $targetDeduction): void
    {
        $netToDeduct = $targetDeduction - $alreadyDeducted;
        if ($netToDeduct <= 0) {
            return;
        }

        $rep = MarketingRepresentative::find($bookReturn->marketing_representative_id);
        $userId = $rep?->user_id;

        if (!$userId) {
            return;
        }

        $stock = CurrentStock::where('user_id', $userId)
            ->where('product_id', $bookReturn->product_id)
            ->lockForUpdate()
            ->first();

        $returnType = $bookReturn->return_type ?: 'specimen';
        $stockCol = ($returnType === 'sale') ? 'sale_stock' : 'specimen_stock';
        $stockColLabel = ($returnType === 'sale') ? 'Sale' : 'Specimen';

        if ($stock) {
            $poolStock = (int) $stock->{$stockCol};
            if ($poolStock < $netToDeduct) {
                throw new \Exception("Representative has insufficient {$stockColLabel} stock for this product (Available: {$poolStock}, Attempted return: {$netToDeduct})");
            }
            $stock->{$stockCol} = max(0, $poolStock - $netToDeduct);
            $stock->current_stock = (int) $stock->specimen_stock + (int) $stock->sale_stock;
            $stock->save();
        } else {
            throw new \Exception('Representative has no allocated stock for product #' . $bookReturn->product_id);
        }

        StockLedger::create([
            'ref_type'   => 'Return',
            'ref_id'     => $bookReturn->id,
            'product_id' => $bookReturn->product_id,
            'quantity'   => $netToDeduct,
            'direction'  => 'OUT',
            'stock_type' => $returnType,
            'note'       => 'Book Return #' . $bookReturn->id . ($bookReturn->note ? ': ' . $bookReturn->note : ''),
        ]);
    }

    /**
     * Restore books back to Marketing Representative's CurrentStock and record compensating StockLedger.
     */
    protected function restoreStock(int $representativeId, int $productId, int $quantity, int $refId, string $note, string $returnType = 'specimen'): void
    {
        if ($quantity <= 0) {
            return;
        }

        $rep = MarketingRepresentative::find($representativeId);
        $userId = $rep?->user_id;

        if (!$userId) {
            return;
        }

        $stock = CurrentStock::where('user_id', $userId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        $stockCol = ($returnType === 'sale') ? 'sale_stock' : 'specimen_stock';

        if ($stock) {
            $stock->{$stockCol} = (int) $stock->{$stockCol} + $quantity;
            $stock->current_stock = (int) $stock->specimen_stock + (int) $stock->sale_stock;
            $stock->save();
        } else {
            CurrentStock::create([
                'user_id'       => $userId,
                'product_id'    => $productId,
                $stockCol       => $quantity,
                'current_stock' => $quantity,
            ]);
        }

        StockLedger::create([
            'ref_type'   => 'Return',
            'ref_id'     => $refId,
            'product_id' => $productId,
            'quantity'   => $quantity,
            'direction'  => 'IN',
            'stock_type' => $returnType,
            'note'       => $note,
        ]);
    }

    public function representativesSelect2(Request $request)
    {
        $term = trim($request->input('q', ''));

        $representatives = MarketingRepresentative::with('user')
            ->where('status', 1)
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($builder) use ($term) {
                    $builder->where('employee_id', 'like', "%{$term}%")
                        ->orWhereHas('user', fn($q) => $q->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        return response()->json([
            'results' => $representatives->map(fn($representative) => [
                'id' => $representative->id,
                'text' => trim($representative->user?->name ?: ($representative->employee_id ?: '#' . $representative->id)),
            ])->values(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'marketing_representative_id' => ['required', 'integer', Rule::exists('marketing_representatives', 'id')],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'return_type' => ['required', 'string', Rule::in(['specimen', 'sale'])],
            'returned_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(array_keys(BookReturn::STATUSES))],
            'received_by' => ['nullable', 'string', 'max:191'],
            'received_date' => ['nullable', 'date'],
        ]);

        $data['issued_quantity'] = (int) $data['returned_quantity'];

        if (empty($data['received_date'])) {
            $data['received_date'] = null;
        }

        return $data;
    }
}
