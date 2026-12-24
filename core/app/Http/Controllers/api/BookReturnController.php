<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookReturnResource;
use App\Models\backend\BookReturn;
use App\Models\backend\CurrentStock;
use App\Models\backend\MarketingRepresentative;
use App\Models\backend\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookReturnController extends Controller
{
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

        $bookReturns = BookReturn::with([
            'product:id,name,slug,brand_id',
        ])
            ->where('marketing_representative_id', $mr->id)
            ->when($request->filled('return_type'), function ($q) use ($request) {
                $q->where('return_type', $request->return_type);
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->status);
            })
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Book returns fetched successfully.',
            'data' => BookReturnResource::collection($bookReturns),
        ]);
    }

    public function store(Request $request)
    {
        $mr = MarketingRepresentative::where('user_id', auth()->id())
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $isMulti = $request->has('items') && is_array($request->input('items'));

        if ($isMulti) {
            $validated = $request->validate([
                'note'                      => ['nullable', 'string', 'max:1000'],
                'items'                     => ['required', 'array', 'min:1'],
                'items.*.product_id'        => ['required', 'integer', 'exists:products,id'],
                'items.*.return_type'       => ['required', 'string', 'in:specimen,sale'],
                'items.*.returned_quantity' => ['required', 'integer', 'min:1'],
            ]);

            $mergedItems = [];
            foreach ($validated['items'] as $item) {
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

            foreach ($mergedItems as $item) {
                $stockRecord = CurrentStock::where('user_id', auth()->id())
                    ->where('product_id', $item['product_id'])
                    ->first();
                $stockCol = $item['return_type'] === 'sale' ? 'sale_stock' : 'specimen_stock';
                $stockLabel = $item['return_type'] === 'sale' ? 'sale' : 'specimen';
                $availableStock = $stockRecord ? (int) $stockRecord->{$stockCol} : 0;

                if ($availableStock < $item['returned_quantity']) {
                    $product = Product::find($item['product_id']);
                    $pName = $product?->name ?? ('Product #' . $item['product_id']);
                    return response()->json([
                        'success' => false,
                        'message' => "Insufficient {$stockLabel} stock for '{$pName}'. Available in hand: {$availableStock}, requested: {$item['returned_quantity']}.",
                    ], 422);
                }
            }

            $created = DB::transaction(function () use ($mr, $mergedItems, $validated) {
                $groupId = (string) Str::uuid();
                $rows = collect();
                foreach ($mergedItems as $item) {
                    $br = BookReturn::create([
                        'return_group_id'             => $groupId,
                        'marketing_representative_id' => $mr->id,
                        'institution_id'              => null,
                        'product_id'                  => $item['product_id'],
                        'return_type'                 => $item['return_type'],
                        'issued_quantity'             => (int) $item['returned_quantity'],
                        'returned_quantity'           => (int) $item['returned_quantity'],
                        'note'                        => $validated['note'] ?? null,
                        'status'                      => 'pending',
                        'received_by'                 => null,
                        'received_date'               => null,
                    ]);
                    $br->load(['product:id,name,slug,brand_id']);
                    $rows->push($br);
                }
                return $rows;
            });

            \App\Services\NotificationService::notifyAdmins(
                'New Book Return',
                trim(($request->user()?->name ?: 'MR') . ' submitted ' . $created->count() . ' book return item(s).'),
                'book_return',
                (int) ($created->first()?->id ?? 0),
                route('book-return.book-returns.index')
            );

            return response()->json([
                'success' => true,
                'message' => $created->count() > 1
                    ? $created->count() . ' book returns created successfully.'
                    : 'Book return created successfully.',
                'data'    => BookReturnResource::collection($created),
            ], 201);
        }

        $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'return_type' => ['required', 'string', 'in:specimen,sale'],
            'returned_quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        // Validate available stock in MR's hand for this return type
        $stockRecord = CurrentStock::where('user_id', auth()->id())
            ->where('product_id', $request->product_id)
            ->first();

        $stockCol = $request->return_type === 'sale' ? 'sale_stock' : 'specimen_stock';
        $stockLabel = $request->return_type === 'sale' ? 'sale' : 'specimen';
        $availableStock = $stockRecord ? (int) $stockRecord->{$stockCol} : 0;

        if ($availableStock < (int) $request->returned_quantity) {
            $product = Product::find($request->product_id);
            $pName = $product?->name ?? ('Product #' . $request->product_id);
            return response()->json([
                'success' => false,
                'message' => "Insufficient {$stockLabel} stock for '{$pName}'. Available in hand: {$availableStock}, requested: {$request->returned_quantity}.",
            ], 422);
        }

        $bookReturn = BookReturn::create([
            'marketing_representative_id' => $mr->id,
            'institution_id' => null,
            'product_id' => $request->product_id,
            'return_type' => $request->return_type,
            'issued_quantity' => (int) $request->returned_quantity,
            'returned_quantity' => (int) $request->returned_quantity,
            'note' => $request->note,
            'status' => 'pending',
            'received_by' => null,
            'received_date' => null,
        ]);

        $bookReturn->load([
            'product:id,name,slug,brand_id',
        ]);

        \App\Services\NotificationService::notifyAdmins(
            'New Book Return',
            trim(($request->user()?->name ?: 'MR') . ' submitted book return #' . $bookReturn->id . '.'),
            'book_return',
            (int) $bookReturn->id,
            route('book-return.book-returns.index')
        );

        return response()->json([
            'success' => true,
            'message' => 'Book return created successfully.',
            'data' => new BookReturnResource($bookReturn),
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

        $bookReturn = BookReturn::with([
            'product:id,name,slug,brand_id',
        ])
            ->where('id', $id)
            ->where('marketing_representative_id', $mr->id)
            ->first();

        if (!$bookReturn) {
            return response()->json([
                'success' => false,
                'message' => 'Book return not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Book return fetched successfully.',
            'data' => new BookReturnResource($bookReturn),
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'return_type' => ['required', 'string', 'in:specimen,sale'],
            'returned_quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $mr = MarketingRepresentative::where('user_id', auth()->id())
            ->first();

        if (!$mr) {
            return response()->json([
                'success' => false,
                'message' => 'Marketing representative profile not found.',
            ], 404);
        }

        $bookReturn = BookReturn::where('id', $id)
            ->where('marketing_representative_id', $mr->id)
            ->first();

        if (!$bookReturn) {
            return response()->json([
                'success' => false,
                'message' => 'Book return not found.',
            ], 404);
        }

        // Only pending returns can be edited.
        if ($bookReturn->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending book returns can be edited.',
            ], 403);
        }

        // Validate available stock in MR's hand for this return type
        $stockRecord = CurrentStock::where('user_id', auth()->id())
            ->where('product_id', $request->product_id)
            ->first();

        $stockCol = $request->return_type === 'sale' ? 'sale_stock' : 'specimen_stock';
        $stockLabel = $request->return_type === 'sale' ? 'sale' : 'specimen';
        $availableStock = $stockRecord ? (int) $stockRecord->{$stockCol} : 0;

        if ($availableStock < (int) $request->returned_quantity) {
            $product = Product::find($request->product_id);
            $pName = $product?->name ?? ('Product #' . $request->product_id);
            return response()->json([
                'success' => false,
                'message' => "Insufficient {$stockLabel} stock for '{$pName}'. Available in hand: {$availableStock}, requested: {$request->returned_quantity}.",
            ], 422);
        }

        $bookReturn->update([
            'product_id' => $request->product_id,
            'return_type' => $request->return_type,
            'issued_quantity' => (int) $request->returned_quantity,
            'returned_quantity' => (int) $request->returned_quantity,
            'note' => $request->note,
        ]);

        $bookReturn->fresh()->load([
            'product:id,name,slug,brand_id',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Book return updated successfully.',
            'data' => new BookReturnResource($bookReturn),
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

        $bookReturn = BookReturn::where('id', $id)
            ->where('marketing_representative_id', $mr->id)
            ->first();

        if (!$bookReturn) {
            return response()->json([
                'success' => false,
                'message' => 'Book return not found.',
            ], 404);
        }

        // Only pending returns can be deleted.
        if ($bookReturn->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending book returns can be deleted.',
            ], 403);
        }

        $bookReturn->delete();

        return response()->json([
            'success' => true,
            'message' => 'Book return deleted successfully.',
        ]);
    }
}
