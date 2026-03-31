<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * WalletTransactionLiteResource - Minimal payload for wallet transaction lists
 * 
 * Returns only essential fields:
 * - id, amount, transaction_type, created_at
 */
class WalletTransactionLiteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        $mode = $request->header('X-Response-Mode', 'standard');
        
        if ($mode === 'minimal') {
            return $this->getMinimalData($request);
        }
        
        return $this->getStandardData($request);
    }
    
    /**
     * Minimal mode: Only essential fields
     */
    protected function getMinimalData(Request $request): array
    {
        // Handle both WalletTransaction model and stdClass from raw queries
        $amount = 0.0;
        $transactionType = 'unknown';
        
        if (is_object($this->resource)) {
            // Check if it's a WalletTransaction model
            if (method_exists($this->resource, 'getAttribute')) {
                $amount = (float) round(($this->credit ?? 0.0) - ($this->debit ?? 0.0), 2);
                $transactionType = (string) ($this->transaction_type ?? 'unknown');
            } else {
                // stdClass from raw query
                $amount = (float) round((($this->credit ?? 0) - ($this->debit ?? 0)), 2);
                $transactionType = (string) ($this->transaction_type ?? 'unknown');
            }
        }
        
        return [
            'id' => (int) ($this->id ?? 0),
            'amount' => $amount,
            'transaction_type' => $transactionType,
            'created_at' => $this->created_at ? 
                (is_string($this->created_at) ? $this->created_at : $this->created_at->toDateTimeString()) : 
                null,
        ];
    }
    
    /**
     * Standard mode: Full transaction data (backward compatible)
     */
    protected function getStandardData(Request $request): array
    {
        // Return full transaction data
        if (is_object($this->resource) && method_exists($this->resource, 'toArray')) {
            return $this->resource->toArray();
        }
        
        // For stdClass objects from raw queries
        return (array) $this->resource;
    }
}


