<?php

namespace Modules\QidhaWallet\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * DuePaymentResource
 * 
 * Formats due payment data for API responses
 */
class DuePaymentResource extends JsonResource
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
            'id' => $this['id'],
            'order_id' => $this['order_id'],
            'due_amount' => round($this['due_amount'], 2),
            'original_amount' => round($this['original_amount'], 2),
            'due_date' => $this['due_date'],
            'status' => $this['status'],
            'days_overdue' => $this['days_overdue'],
            'order_details' => $this['order_details'],
            'payment_attempts' => $this['payment_attempts']
        ];
    }
}
