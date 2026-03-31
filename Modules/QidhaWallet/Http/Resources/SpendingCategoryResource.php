<?php

namespace Modules\QidhaWallet\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * SpendingCategoryResource
 * 
 * Formats spending category data for API responses
 */
class SpendingCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'category_id' => $this['category_id'],
            'category_name' => $this['category_name'],
            'category_name_ar' => $this['category_name_ar'],
            'total_spent' => round($this['total_spent'], 2),
            'transaction_count' => $this['transaction_count'],
            'percentage' => round($this['percentage'], 1),
            'average_order_value' => round($this['average_order_value'], 2),
            'last_purchase' => $this['last_purchase']
        ];
    }
}
