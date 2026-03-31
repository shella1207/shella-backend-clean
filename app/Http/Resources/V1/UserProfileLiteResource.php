<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserProfileLiteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Includes user profile data + Qidha wallet flags (matches login endpoint structure)
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        // Safe image URL access
        $imageFullUrl = null;
        try {
            $imageFullUrl = $this->image_full_url ?? null;
        } catch (\Exception $e) {
            $imageFullUrl = $this->image ? asset('storage/app/public/profile/' . $this->image) : null;
        }

        // Get Qidha wallet (eager loaded by controller)
        $qidhaWallet = $this->walletQidha;

        return [
            'id' => $this->id,
            'f_name' => $this->f_name ?? '',
            'l_name' => $this->l_name ?? '',
            'image' => $imageFullUrl,
            'wallet_balance' => (float) ($this->wallet_balance ?? 0.0),
            'loyalty_point' => (int) ($this->loyalty_point ?? 0),
            'order_count' => (int) ($this->order_count ?? 0),
            
            // Qidha wallet metadata (matches login endpoint structure)
            // Allows menu to render correctly immediately (no separate API call needed)
            'has_qidha_wallet' => $qidhaWallet !== null,
            'qidha_wallet_signed' => $qidhaWallet && $qidhaWallet->signature_status == 1,
            'qidha_wallet_active' => $qidhaWallet && $qidhaWallet->status === 'Active',
            // Only include balance if wallet is active (save bytes for inactive wallets)
            'qidha_wallet_balance' => ($qidhaWallet && $qidhaWallet->status === 'Active') 
                ? (float) $qidhaWallet->available_balance 
                : null,
        ];
    }
}





