<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\SpotSaleResource;

class SaleAmountReportResource extends JsonResource
{
    /**
     * Transform the report data array into an API array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'summary' => [
                'total_spot_sale'          => (float) ($this['summary']['total_spot_sale'] ?? 0),
                'sale_amt_transfer'        => (float) ($this['summary']['sale_amt_transfer'] ?? 0),
                'current_spot_sale_amount' => (float) ($this['summary']['current_spot_sale_amount'] ?? 0),
                'expense_fund_balance'     => (float) ($this['summary']['expense_fund_balance'] ?? 0),
                'total_books_sold'         => (int) ($this['summary']['total_books_sold'] ?? 0),
                'total_sales_count'        => (int) ($this['summary']['total_sales_count'] ?? 0),
                'total_discount'           => (float) ($this['summary']['total_discount'] ?? 0),
            ],
            'customer_breakdown' => [
                'teacher' => [
                    'count'  => (int) ($this['customer_breakdown']['teacher']['count'] ?? 0),
                    'amount' => (float) ($this['customer_breakdown']['teacher']['amount'] ?? 0),
                ],
                'library' => [
                    'count'  => (int) ($this['customer_breakdown']['library']['count'] ?? 0),
                    'amount' => (float) ($this['customer_breakdown']['library']['amount'] ?? 0),
                ],
                'student' => [
                    'count'  => (int) ($this['customer_breakdown']['student']['count'] ?? 0),
                    'amount' => (float) ($this['customer_breakdown']['student']['amount'] ?? 0),
                ],
            ],
            'filters'  => $this['filters'] ?? [],
            'products' => $this['products'] ?? [],
            'sales'    => SpotSaleResource::collection($this['sales'] ?? collect()),
        ];
    }
}
