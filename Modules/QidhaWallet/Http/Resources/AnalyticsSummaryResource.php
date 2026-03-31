<?php

namespace Modules\QidhaWallet\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * AnalyticsSummaryResource
 * 
 * Formats analytics summary data for API responses
 */
class AnalyticsSummaryResource extends JsonResource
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
            'wallet_info' => $this->resource['wallet_info'],
            'spending_analytics' => $this->resource['spending_analytics'],
            'payment_frequency' => $this->resource['payment_frequency'],
            'due_payments' => $this->resource['due_payments'],
            'refund_analytics' => $this->resource['refund_analytics'],
            'salary_day_info' => $this->resource['salary_day_info'] ?? null
        ];
    }
}
