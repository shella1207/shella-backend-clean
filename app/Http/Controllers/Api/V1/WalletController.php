<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use App\Models\WalletBonus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WalletController extends Controller
{
    public function transactions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'limit' => 'required|integer|min:1|max:100',
            'offset' => 'required|integer|min:0',
            'type' => 'nullable|string|in:all,order,loyalty_point,add_fund,referrer,CashBack',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()->map(function($errors) {
                    return ['code' => 'validation', 'message' => $errors[0]];
                })->values()->toArray()
            ], 403);
        }

        $page = floor($request->offset / $request->limit) + 1;
        
        $query = WalletTransaction::where('user_id', $request->user()->id);
        
        // Filter by transaction type if provided and not 'all'
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('transaction_type', $request->type);
        }
        
        $paginator = $query->latest()
            ->paginate($request->limit, ['*'], 'page', $page);

        return response()->json([
            'total_size' => $paginator->total(),
            'limit' => (int)$request->limit,
            'offset' => (int)$request->offset,
            'transactions' => $paginator->items()
        ], 200);
    }

    public function bonuses(Request $request)
    {
        try {
            $bonuses = WalletBonus::active()
                ->running()
                ->orderBy('minimum_add_amount', 'asc')
                ->get();

            return response()->json([
                'total_size' => $bonuses->count(),
                'data' => $bonuses->map(function($bonus) {
                    return [
                        'id' => $bonus->id,
                        'title' => $bonus->title ?? '',
                        'description' => $bonus->description ?? '',
                        'bonus_type' => $bonus->bonus_type,
                        'bonus_amount' => (float) $bonus->bonus_amount,
                        'minimum_add_amount' => (float) $bonus->minimum_add_amount,
                        'maximum_bonus_amount' => (float) $bonus->maximum_bonus_amount,
                        'start_date' => $bonus->start_date ? $bonus->start_date->format('Y-m-d') : null,
                        'end_date' => $bonus->end_date ? $bonus->end_date->format('Y-m-d') : null,
                        'status' => $bonus->status
                    ];
                })->toArray()
            ], 200);
        } catch (\Exception $e) {
            \Log::error('WalletBonuses error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return response()->json([
                'total_size' => 0,
                'data' => []
            ], 200);
        }
    }

    public function addFund(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()->map(function($errors) {
                    return ['code' => 'validation', 'message' => $errors[0]];
                })->values()->toArray()
            ], 403);
        }

        try {
            $wallet_transaction = \App\CentralLogics\CustomerLogic::create_wallet_transaction(
                $request->user()->id,
                $request->amount,
                'add_fund',
                null
            );

            if ($wallet_transaction) {
                return response()->json([
                    'message' => translate('messages.fund_added_successfully'),
                    'transaction' => $wallet_transaction
                ], 200);
            }

            return response()->json([
                'errors' => [
                    ['code' => 'failed', 'message' => translate('messages.failed_to_create_transaction')]
                ]
            ], 400);
        } catch (\Exception $ex) {
            return response()->json([
                'errors' => [
                    ['code' => 'error', 'message' => $ex->getMessage()]
                ]
            ], 500);
        }
    }
}
