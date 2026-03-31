<?php

namespace Modules\QidhaWallet\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletIncomeSource;
use Modules\QidhaWallet\Entities\WalletIncomeSourceAttachments;
use Modules\QidhaWallet\Http\Requests\StoreWalletIncomeSourceRequest;

class WalletIncomeSourceController extends Controller
{
    public function store(StoreWalletIncomeSourceRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {

            $wallet = Wallet::where('user_id', auth()->id())->latest()->first();

            if (!$wallet) {
                return response()->json([
                    'message' => 'لم يتم العثور على محفظة للمستخدم الحالي.',
                ], 404);
            }

            $incomeSource = WalletIncomeSource::create([
                'wallet_id' => $wallet->id,
                'source_of_income' => $request->source_of_income,
                'monthly_amount' => $request->monthly_amount,
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('wallet_income_attachments', 'public');

                    WalletIncomeSourceAttachments::create([
                        'wallet_income_source_id' => $incomeSource->id,
                        'file_path' => $path,
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'تم حفظ مصدر الدخل والمرفقات بنجاح.',
                'data' => $incomeSource->load('attachments')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'حدث خطأ أثناء الحفظ.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
