<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\backend\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()
            ->whereNull('parent_id')
            ->where('is_active', 1)
            ->with(['category', 'subcategory', 'brand']);

        // Filter by fields added in create blade
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->filled('edition')) {
            $query->where('edition', $request->edition);
        }

        if ($request->filled('product_publish_year')) {
            $query->where('product_publish_year', $request->product_publish_year);
        }

        if ($request->filled('product_exam_year')) {
            $query->where('product_exam_year', $request->product_exam_year);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%")
                    ->orWhere('edition', 'like', "%{$search}%")
                    ->orWhere('product_publish_year', 'like', "%{$search}%")
                    ->orWhere('product_exam_year', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $products = $query->latest('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Products fetched successfully.',
            'data' => ProductResource::collection(
                $products->items()
            ),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'next_page_url' => $products->nextPageUrl(),
                'prev_page_url' => $products->previousPageUrl(),
            ],
        ]);
    }

    /**
     * Search products by name, code, edition, year.
     * Supports optional category_id and subcategory_id filters.
     * Example: /api/products/search?q=book&category_id=1&subcategory_id=2
     */
    public function search(Request $request)
    {
        $validated = $request->validate([
            'q'              => ['nullable', 'string', 'max:100'],
            'category_id'    => ['nullable', 'integer'],
            'subcategory_id' => ['nullable', 'integer'],
        ]);

        $keyword = isset($validated['q']) ? trim($validated['q']) : '';

        $query = Product::query()
            ->whereNull('parent_id')
            ->where('is_active', 1)
            ->with(['category', 'subcategory', 'brand']);

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'LIKE', "%{$keyword}%")
                    ->orWhere('slug', 'LIKE', "%{$keyword}%")
                    ->orWhere('product_code', 'LIKE', "%{$keyword}%")
                    ->orWhere('edition', 'LIKE', "%{$keyword}%")
                    ->orWhere('product_publish_year', 'LIKE', "%{$keyword}%")
                    ->orWhere('product_exam_year', 'LIKE', "%{$keyword}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $products = $query->orderBy('id', 'desc')
            ->paginate($perPage)
            ->appends($request->only(['q', 'category_id', 'subcategory_id', 'per_page']));

        return response()->json([
            'success' => true,
            'message' => 'Products fetched successfully.',
            'data' => ProductResource::collection(
                $products->items()
            ),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'next_page_url' => $products->nextPageUrl(),
                'prev_page_url' => $products->previousPageUrl(),
            ],
        ]);
    }

    /**
     * Display products by category.
     */
    public function byCategory($category, Request $request)
    {
        $query = Product::query()
            ->whereNull('parent_id')
            ->where('category_id', $category)
            ->where('is_active', 1)
            ->with(['category', 'subcategory', 'brand']);

        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $products = $query->latest('id')->paginate($perPage);

        return ProductResource::collection($products);
    }

    /**
     * Display products by subcategory.
     */
    public function bySubcategory($subcategory, Request $request)
    {
        $query = Product::query()
            ->whereNull('parent_id')
            ->where('subcategory_id', $subcategory)
            ->where('is_active', 1)
            ->with(['category', 'subcategory', 'brand']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $products = $query->latest('id')->paginate($perPage);

        return ProductResource::collection($products);
    }

    /**
     * Display a single product. id=65
     */
    public function show(Product $product)
    {
        $product->load(['category', 'brand', 'subcategory']);

        return new ProductResource($product);
    }

    /**
     * Dropdown list for MR specimen delivery.
     * Route: /api/mr/delivery-products
     */
    public function dropdown(Request $request)
    {
        $userId = auth('sanctum')->id() ?? auth()->id();

        $query = Product::query()
            ->whereNull('products.parent_id')
            ->where('products.is_active', 1)
            ->with(['category:id,name', 'subcategory:id,name', 'brand:id,name']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.product_code', 'like', "%{$search}%")
                    ->orWhere('products.edition', 'like', "%{$search}%")
                    ->orWhere('products.product_publish_year', 'like', "%{$search}%")
                    ->orWhere('products.product_exam_year', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('products.category_id', $request->category_id);
        }

        if ($request->filled('subcategory_id')) {
            $query->where('products.subcategory_id', $request->subcategory_id);
        }

        // If in_stock_only or copy_type filter is requested
        $copyType = $request->input('stock_type') ?: $request->input('copy_type');
        $stockCol = match ($copyType) {
            'specimen' => 'specimen_stock',
            'sale'     => 'sale_stock',
            default    => 'current_stock',
        };

        if ($userId) {
            $query->leftJoin('current_stocks as mr_cs', function ($join) use ($userId) {
                $join->on('mr_cs.product_id', '=', 'products.id')
                    ->where('mr_cs.user_id', '=', $userId);
            })
            ->select(
                'products.*',
                \Illuminate\Support\Facades\DB::raw("COALESCE(mr_cs.current_stock, 0) as current_stock"),
                \Illuminate\Support\Facades\DB::raw("COALESCE(mr_cs.specimen_stock, 0) as specimen_stock"),
                \Illuminate\Support\Facades\DB::raw("COALESCE(mr_cs.sale_stock, 0) as sale_stock"),
                \Illuminate\Support\Facades\DB::raw("COALESCE(mr_cs.{$stockCol}, 0) as available_stock")
            );

            if ($request->boolean('in_stock_only') || $request->boolean('in_stock') || $copyType) {
                $query->where("mr_cs.{$stockCol}", '>', 0);
            }

            if ($request->boolean('low_stock_only')) {
                $query->where("mr_cs.{$stockCol}", '>', 0)
                    ->where("mr_cs.{$stockCol}", '<=', InventoryController::LOW_STOCK_THRESHOLD);
            }

            $query->orderByDesc(\Illuminate\Support\Facades\DB::raw("COALESCE(mr_cs.{$stockCol}, 0)"))
                ->orderBy('products.name');
        } else {
            $query->orderBy('products.name');
        }

        $perPage = min(max((int) $request->input('per_page', 50), 1), 100);
        $products = $query->paginate($perPage);

        $collection = ProductResource::collection($products);

        if ($userId) {
            $collection->additional([
                'summary' => InventoryController::buildSummaryForUser((int) $userId, $copyType),
            ]);
        }

        return $collection;
    }
}
