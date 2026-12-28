<?php

namespace App\Http\Resources;

use App\Http\Controllers\api\InventoryController;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryResource extends JsonResource
{
    /**
     * Transform an MR inventory stock row into a clean API array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product   = $this->relationLoaded('product') ? $this->product : null;
        $available = (int) ($this->available_stock ?? $this->current_stock ?? 0);
        $isLow     = $available <= InventoryController::LOW_STOCK_THRESHOLD;

        return [
            'product_id'       => (int) $this->product_id,
            'name'             => $product?->name,
            'product_code'     => $product?->product_code,
            'edition'          => $product?->edition,
            'price'            => $product?->price !== null ? (float) $product->price : null,
            'thumbnail_url'    => $product?->thumbnail_image ? image($product->thumbnail_image) : null,
            'category_name'    => $product?->category?->name,
            'subcategory_name' => $product?->subcategory?->name,
            'brand_name'       => $product?->brand?->name,
            
            'available_stock'      => $available,
            'current_stock'        => (int) ($this->current_stock ?? 0),
            'specimen_stock'       => (int) ($this->specimen_stock ?? 0),
            'sale_stock'           => (int) ($this->sale_stock ?? 0),
            'received_stock'       => (int) ($this->received_stock ?? 0),
            'specimen_distributed' => (int) ($this->specimen_distributed ?? 0),
            'sale_distributed'     => (int) ($this->sale_distributed ?? 0),
            'returned_stock'       => (int) ($this->returned_stock ?? 0),
            'is_low_stock'         => $isLow,
            'stock_color'      => $isLow ? 'red' : 'green',
            'stock_status'     => $available <= 0 ? 'out_of_stock' : ($isLow ? 'low_stock' : 'available'),
        ];
    }
}
