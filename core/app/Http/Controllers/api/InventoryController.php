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
     *  Summary counts
     */
    public function index(Request $request)
    {
        $request->validate([
            'search'         => ['nullable', 'string', 'max:150'],
            'copy_type'      => ['nullable', 'string', 'in:specimen,sale,inv_total_books,inv_pres_copy,inv_spec_copy,inv_sale_copy,inv_low_stc_books'],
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
        $stockCol = self::resolveStockColumn($copyType);
        $lowOnly  = $request->boolean('low_stock_only') || $copyType === 'inv_low_stc_books';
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

        $items = collect($paginated->items());
        $productIds = $items->pluck('product_id')->unique()->filter()->map('intval')->values()->all();

        if (!empty($productIds)) {
            $receivedByProduct = DB::table('product_distributions as pd')
                ->join('product_distribution_items as pdi', 'pdi.product_distribution_id', '=', 'pd.id')
                ->where('pd.user_id', $userId)
                ->where('pd.status', 'delivered')
                ->whereIn('pdi.product_id', $productIds)
                ->groupBy('pdi.product_id')
                ->selectRaw('pdi.product_id as pid, COALESCE(SUM(pdi.quantity), 0) as total_qty')
                ->pluck('total_qty', 'pid');

            $specimenDistByProduct = DB::table('assign_specimens as asp')
                ->join('assign_specimen_items as asi', 'asi.assign_specimen_id', '=', 'asp.id')
                ->where('asp.user_id', $userId)
                ->where('asp.status', 'approved')
                ->whereIn('asi.product_id', $productIds)
                ->groupBy('asi.product_id')
                ->selectRaw('asi.product_id as pid, COALESCE(SUM(asi.quantity), 0) as total_qty')
                ->pluck('total_qty', 'pid');

            $giftDistByProduct = DB::table('spot_sales as ss')
                ->join('spot_sale_items as ssi', 'ssi.spot_sale_id', '=', 'ss.id')
                ->where('ss.user_id', $userId)
                ->where('ss.status', 'approved')
                ->where('ss.is_gift', 1)
                ->whereIn('ssi.product_id', $productIds)
                ->groupBy('ssi.product_id')
                ->selectRaw('ssi.product_id as pid, COALESCE(SUM(ssi.quantity), 0) as total_qty')
                ->pluck('total_qty', 'pid');

            $saleDistByProduct = DB::table('spot_sales as ss')
                ->join('spot_sale_items as ssi', 'ssi.spot_sale_id', '=', 'ss.id')
                ->where('ss.user_id', $userId)
                ->where('ss.status', 'approved')
                ->where('ss.is_gift', 0)
                ->whereIn('ssi.product_id', $productIds)
                ->groupBy('ssi.product_id')
                ->selectRaw('ssi.product_id as pid, COALESCE(SUM(ssi.quantity), 0) as total_qty')
                ->pluck('total_qty', 'pid');

            $mrId = DB::table('marketing_representatives')
                ->where('user_id', $userId)
                ->value('id');

            $returnedByProduct = $mrId
                ? DB::table('book_returns')
                ->where('marketing_representative_id', $mrId)
                ->whereIn('status', ['received', 'partial'])
                ->whereIn('product_id', $productIds)
                ->groupBy('product_id')
                ->selectRaw('product_id as pid, COALESCE(SUM(returned_quantity), 0) as total_qty')
                ->pluck('total_qty', 'pid')
                : collect();

            foreach ($items as $item) {
                $pid = (int) $item->product_id;
                $item->received_stock       = (int) ($receivedByProduct[$pid] ?? 0);
                $item->specimen_distributed = (int) ($specimenDistByProduct[$pid] ?? 0) + (int) ($giftDistByProduct[$pid] ?? 0);
                $item->sale_distributed     = (int) ($saleDistByProduct[$pid] ?? 0);
                $item->returned_stock       = (int) ($returnedByProduct[$pid] ?? 0);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Inventory fetched successfully.',
            'summary' => self::buildSummaryForUser((int) $userId, $copyType, $mrId ?? null),
            'data'    => InventoryResource::collection($items),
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
    public static function buildSummaryForUser(int $userId, ?string $copyType = null, ?int $mrId = null): array
    {
        $stockCol = self::resolveStockColumn($copyType);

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

        $currentTotalPieces     = (int) ($row->total_current_pieces ?? 0);
        $availableSpecimenStock = (int) ($row->total_specimen_pieces ?? 0);
        $availableSaleStock     = (int) ($row->total_sale_pieces ?? 0);

        $totalReceivedStock = (int) DB::table('product_distributions as pd')
            ->join('product_distribution_items as pdi', 'pdi.product_distribution_id', '=', 'pd.id')
            ->where('pd.user_id', $userId)
            ->where('pd.status', 'delivered')
            ->sum('pdi.quantity');

        $totalSpecimenDistributed = (int) DB::table('assign_specimens as asp')
            ->join('assign_specimen_items as asi', 'asi.assign_specimen_id', '=', 'asp.id')
            ->where('asp.user_id', $userId)
            ->where('asp.status', 'approved')
            ->sum('asi.quantity')
            + (int) DB::table('spot_sales as ss')
                ->join('spot_sale_items as ssi', 'ssi.spot_sale_id', '=', 'ss.id')
                ->where('ss.user_id', $userId)
                ->where('ss.status', 'approved')
                ->where('ss.is_gift', 1)
                ->sum('ssi.quantity');

        $totalSaleDistributed = (int) DB::table('spot_sales as ss')
            ->join('spot_sale_items as ssi', 'ssi.spot_sale_id', '=', 'ss.id')
            ->where('ss.user_id', $userId)
            ->where('ss.status', 'approved')
            ->where('ss.is_gift', 0)
            ->sum('ssi.quantity');

        if ($mrId === null) {
            $mrId = DB::table('marketing_representatives')
                ->where('user_id', $userId)
                ->value('id');
        }

        $totalReturnedStock = $mrId
            ? (int) DB::table('book_returns')
                ->where('marketing_representative_id', $mrId)
                ->whereIn('status', ['received', 'partial'])
                ->sum('returned_quantity')
            : 0;

        return [
            'copy_type'                  => $copyType ?: 'all',
            'total_booksItem'            => (int) ($row->total_books ?? 0),
            'total_pieces'               => (int) ($row->total_pieces ?? 0),
            'total_current_pieces'       => $currentTotalPieces,
            'total_specimen_pieces'      => $availableSpecimenStock,
            'total_sale_pieces'          => $availableSaleStock,
            'total_received_stock'       => $totalReceivedStock,
            'total_specimen_distributed' => $totalSpecimenDistributed,
            'total_sale_distributed'     => $totalSaleDistributed,
            'total_returned_stock'       => $totalReturnedStock,
            'current_total_stock'        => $currentTotalPieces,
            'available_specimen_stock'   => $availableSpecimenStock,
            'available_sale_stock'       => $availableSaleStock,
            'low_stock_books'            => (int) ($row->low_stock_books ?? 0),
            'low_stock_threshold'        => self::LOW_STOCK_THRESHOLD,
        ];
    }

    private static function resolveStockColumn(?string $copyType): string
    {
        return match ($copyType) {
            'specimen', 'inv_spec_copy' => 'specimen_stock',
            'sale', 'inv_sale_copy'     => 'sale_stock',
            default                     => 'current_stock',
        };
    }
}
