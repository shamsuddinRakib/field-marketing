<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $userId = auth('sanctum')->id() ?? auth()->id();

        if (isset($this->current_stock) && isset($this->specimen_stock) && isset($this->sale_stock)) {
            $currentStock  = (int) $this->current_stock;
            $specimenStock = (int) $this->specimen_stock;
            $saleStock     = (int) $this->sale_stock;
        } elseif ($userId) {
            $stockRow = \App\Models\backend\CurrentStock::where('user_id', $userId)
                ->where('product_id', $this->id)
                ->first(['current_stock', 'specimen_stock', 'sale_stock']);
            $currentStock  = (int) ($stockRow?->current_stock ?? 0);
            $specimenStock = (int) ($stockRow?->specimen_stock ?? 0);
            $saleStock     = (int) ($stockRow?->sale_stock ?? 0);
        } else {
            $currentStock  = 0;
            $specimenStock = 0;
            $saleStock     = 0;
        }

        $availableStock = isset($this->available_stock) ? (int) $this->available_stock : $currentStock;
        $isRedMarked    = $availableStock <= 5;

        return [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'slug'                 => $this->slug,
            'product_code'         => $this->product_code,
            'edition'              => $this->edition,
            'product_publish_year' => $this->product_publish_year,
            'product_exam_year'    => $this->product_exam_year,
            'cost_price'           => $this->cost_price !== null ? (float) $this->cost_price : null,
            'mrp'                  => $this->mrp !== null ? (float) $this->mrp : null,
            'discount_type'        => $this->discount_type,
            'discount_value'       => $this->discount_value !== null ? (float) $this->discount_value : null,
            'price'                => $this->price !== null ? (float) $this->price : null,
            'short_description'    => $this->short_description,
            'description'          => $this->description,
            'image'                => $this->thumbnail_image,
            'thumbnail_url'        => $this->thumbnail_image ? image($this->thumbnail_image) : null,
            'available_stock'      => $availableStock,
            'current_stock'        => $currentStock,
            'specimen_stock'       => $specimenStock,
            'sale_stock'           => $saleStock,
            'is_low_stock'         => $availableStock > 0 && $availableStock <= 5,
            'is_out_of_stock'      => $availableStock <= 0,
            'is_red_marked'        => $isRedMarked,
            'stock_alert'          => $isRedMarked ? 'red' : 'normal',
            'stock_color'          => $isRedMarked ? 'red' : 'green',
            'low_stock_threshold'  => 5,
            'is_active'            => (bool) $this->is_active,
            'category_id'          => $this->category_id,
            'category'             => new CategoryResource($this->whenLoaded('category')),
            'brand_id'             => $this->brand_id,
            'brand'                => $this->whenLoaded('brand', function () {
                return $this->brand ? [
                    'id'   => $this->brand->id,
                    'name' => $this->brand->name,
                ] : null;
            }),
            'subcategory_id'       => $this->subcategory_id,
            'subcategory'          => $this->whenLoaded('subcategory', function () {
                return $this->subcategory ? [
                    'id'   => $this->subcategory->id,
                    'name' => $this->subcategory->name,
                    'slug' => $this->subcategory->slug,
                ] : null;
            }),
        ];
    }
}
