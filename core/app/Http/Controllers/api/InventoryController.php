<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryResource;
use App\Models\backend\CurrentStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public const LOW_STOCK_THRESHOLD = 5;

    /**
     * Authenticated MR's available books inventory:
     * - Summary counts (total books, total pieces, specimen/sale pieces, low stock <= 5)
     * - Ordered sequentially highest stock to lowest (DESC)
     * - Red mark flags for items with <= 5 pieces
     *
     * Route: GET /api/mr/inventory
     */
    public function index(Request $request)
    {
        $request->validate([
            'search'         => ['nullable', 'string', 'max:150'],
            'copy_type'      => ['nullable', 'string', 'in:specimen,sale'],
            'low_stock_only' => ['nullable', 'in:0,1,true,false'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $userId = auth('sanctum')->id() ?: auth()->id();
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $copyType = $request->input('copy_type');
        $stockCol = $this->resolveStockColumn($copyType);
        $lowOnly  = $request->boolean('low_stock_only');
        $search   = trim((string) $request->input('search', ''));

        $query = CurrentStock::query()
            ->join('products', 'products.id', '=', 'current_stocks.product_id')
            ->with([
                'product:id,name,product_code,edition,price,thumbnail_image,category_id,subcategory_id,brand_id',
                'product.category:id,name',
                'product.subcategory:id,name',
                'product.brand:id,name',
            ])
            ->where('current_stocks.user_id', $userId)
            ->where('products.is_active', 1)
            ->whereNull('products.deleted_at')
            ->where("current_stocks.{$stockCol}", '>', 0);

        if ($lowOnly) {
            $query->where("current_stocks.{$stockCol}", '<=', self::LOW_STOCK_THRESHOLD);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.product_code', 'like', "%{$search}%")
                    ->orWhere('products.edition', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->input('per_page', 50), 1), 200);

        $paginated = $query
            ->select(
                'current_stocks.*',
                DB::raw("COALESCE(current_stocks.{$stockCol}, 0) as available_stock")
            )
            ->orderByDesc(DB::raw("COALESCE(current_stocks.{$stockCol}, 0)"))
            ->orderBy('products.name', 'asc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Inventory fetched successfully.',
            'summary' => self::buildSummaryForUser((int) $userId, $copyType),
            'data'    => InventoryResource::collection($paginated->items()),
            'pagination' => [
                'current_page'  => $paginated->currentPage(),
                'per_page'      => $paginated->perPage(),
                'total'         => $paginated->total(),
                'last_page'     => $paginated->lastPage(),
                'from'          => $paginated->firstItem(),
                'to'            => $paginated->lastItem(),
                'next_page_url' => $paginated->nextPageUrl(),
                'prev_page_url' => $paginated->previousPageUrl(),
            ],
        ]);
    }

    /**
     * Compute aggregate book & piece counts for an MR user.
     */
    public static function buildSummaryForUser(int $userId, ?string $copyType = null): array
    {
        $stockCol = match ($copyType) {
            'specimen' => 'specimen_stock',
            'sale'     => 'sale_stock',
            default    => 'current_stock',
        };

        $row = DB::table('current_stocks as cs')
            ->join('products as p', 'p.id', '=', 'cs.product_id')
            ->where('cs.user_id', $userId)
            ->where('p.is_active', 1)
            ->whereNull('p.deleted_at')
            ->selectRaw("
                SUM(CASE WHEN COALESCE(cs.{$stockCol}, 0) > 0 THEN 1 ELSE 0 END) as total_books,
                COALESCE(SUM(GREATEST(COALESCE(cs.{$stockCol}, 0), 0)), 0) as total_pieces,
                COALESCE(SUM(GREATEST(COALESCE(cs.current_stock, 0), 0)), 0) as total_current_pieces,
                COALESCE(SUM(GREATEST(COALESCE(cs.specimen_stock, 0), 0)), 0) as total_specimen_pieces,
                COALESCE(SUM(GREATEST(COALESCE(cs.sale_stock, 0), 0)), 0) as total_sale_pieces,
                SUM(CASE WHEN COALESCE(cs.{$stockCol}, 0) > 0 AND COALESCE(cs.{$stockCol}, 0) <= ? THEN 1 ELSE 0 END) as low_stock_books
            ", [self::LOW_STOCK_THRESHOLD])
            ->first();

        return [
            'copy_type'             => $copyType ?: 'all',
            'total_books'           => (int) ($row->total_books ?? 0),
            'total_pieces'          => (int) ($row->total_pieces ?? 0),
            'total_current_pieces'  => (int) ($row->total_current_pieces ?? 0),
            'total_specimen_pieces' => (int) ($row->total_specimen_pieces ?? 0),
            'total_sale_pieces'     => (int) ($row->total_sale_pieces ?? 0),
            'low_stock_books'       => (int) ($row->low_stock_books ?? 0),
            'low_stock_threshold'   => self::LOW_STOCK_THRESHOLD,
        ];
    }

    private function resolveStockColumn(?string $copyType): string
    {
        return match ($copyType) {
            'specimen' => 'specimen_stock',
            'sale'     => 'sale_stock',
            default    => 'current_stock',
        };
    }
}
