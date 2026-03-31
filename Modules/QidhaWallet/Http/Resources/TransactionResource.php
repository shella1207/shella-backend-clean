<?php

namespace Modules\QidhaWallet\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * TransactionResource
 * 
 * Formats wallet transaction data for API responses
 */
class TransactionResource extends JsonResource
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
            'id' => $this->id,
            'transaction_id' => $this->transaction_id,
            'type' => strtolower($this->type),
            'amount' => round($this->amount, 2),
            'balance_before' => $this->balance_before ?? null,
            'balance_after' => $this->balance_after ?? null,
            'description' => $this->description,
            'order_id' => $this->order_id,
            'payment_method' => 'wallet_qidha',
            'status' => $this->getTransactionStatus(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            'metadata' => $this->getMetadata()
        ];
    }

    /**
     * Get transaction status based on type
     */
    private function getTransactionStatus()
    {
        return match ($this->type) {
            'Refund' => 'refunded',
            default => 'completed'
        };
    }

    /**
     * Get additional metadata for the transaction
     */
    private function getMetadata()
    {
        $metadata = [];

        if ($this->order_id && $this->order) {
            $metadata = [
                'store_name' => $this->order->store->name ?? 'Unknown Store',
                'order_total' => round($this->order->order_amount, 2),
                'delivery_charge' => round($this->order->delivery_charge, 2),
                'discount' => round($this->order->coupon_discount_amount + $this->order->store_discount_amount, 2)
            ];
        }

        return $metadata;
    }
}
