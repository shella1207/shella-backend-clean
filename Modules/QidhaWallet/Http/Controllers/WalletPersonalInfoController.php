<?php

namespace Modules\QidhaWallet\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletPersonalInfo;
use Modules\QidhaWallet\Http\Requests\StoreWalletPersonalInfoRequest;

class WalletPersonalInfoController extends Controller
{
    public function store(StoreWalletPersonalInfoRequest $request): JsonResponse
    {
        $data = $request->validated();

        $existingWallet = Wallet::where('user_id', auth()->id())->exists();
        if ($existingWallet) {
            return response()->json([
                'message' => 'لديك محفظة تم إنشاؤها مسبقًا.',
            ], 409); 
        }

        $result = DB::transaction(function () use ($data) {
            $wallet = Wallet::create([
                'user_id' => auth()->id(),
                'credit_limit' => 0,
                'status' => 'pending',
            ]);

            $data['wallet_id'] = $wallet->id;

            $info = WalletPersonalInfo::create($data);

            return [
                'wallet' => $wallet,
                'WalletPersonalInfo' => $info,
            ];
        });

        return response()->json([
            'message' => 'تم إنشاء المحفظة وحفظ المعلومات الشخصية بنجاح',
            'wallet' => $result['wallet'],
            'personal_info' => $result['WalletPersonalInfo'],
        ], 201);
    }
}
