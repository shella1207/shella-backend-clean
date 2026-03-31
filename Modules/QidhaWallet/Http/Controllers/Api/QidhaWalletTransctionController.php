<?php

namespace Modules\QidhaWallet\Http\Controllers\api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\QidhaWallet\Services\Transactions\DebitTransactionService;
use Modules\QidhaWallet\Services\Transactions\CreditTransactionService;
use Carbon\Carbon;
class QidhaWalletTransctionController extends Controller
{
    protected $DebitTransactionService;
    protected $CreditTransactionService;

    public function __construct(
    CreditTransactionService $CreditTransactionService
    ,DebitTransactionService $DebitTransactionService)
    {
        $this->CreditTransactionService = $CreditTransactionService;
        $this->DebitTransactionService = $DebitTransactionService;
    }


    public function debit(Request $request){
        $validated = $request->validate([
            'order_id' => 'required', 
            'amount' => 'required|numeric|min:0.01',
            ], [
                'order_id.required' => 'رقم الطلب مطلوب.',
                'amount.required' => 'المبلغ مطلوب.',
                'amount.numeric' => 'المبلغ يجب أن يكون رقم.',
                'amount.min' => 'المبلغ يجب أن يكون أكبر من 0.',
            ]);
        //  if (BusinessSetting::where('key', 'wallet_qidha_status')->first()->value != 1) 
        //         return response()->json(['message' => 'حدمة قيدها غير مفعلة'], 500);

        $wallet = auth()->user()->walletQidha;

        if (!$wallet || $wallet->status != "Active") {
            return response()->json([
                'message' => 'لا تملك محفظة مفعلة.'
            ], 403);
        }

        if ($wallet->purchase_limit < $request->amount) {
            return response()->json([
                'message' => ' لقد تجاوزت الحد الاعلى المسموح للفاتورة الواحدة علما ان الحد الاعلى يساوي' .$wallet->purchase_limit . ' ريال سعودي '
            ], 403);
        }

        $totalAvailable = $wallet->coupon_discount_amount + $wallet->available_balance;

        if ($totalAvailable <  $request->amount) {
            return response()->json([
                'message' => 'الرصيد غير كافي'
            ], 403);
        }

         $dailyLimit = $wallet->purchase_limit;

        $debitTransactions = $wallet->transactions()
            ->where('type', 'Debit')
            ->where('created_at', '>=', Carbon::now()->subHours(24))
            ->orderBy('created_at', 'asc')
            ->get();

        $totalSpent = $debitTransactions->sum('amount');

        if (($totalSpent + $request->amount) > $dailyLimit) {
            $firstTransactionTime = $debitTransactions->first()?->created_at;

            if (!$firstTransactionTime || $firstTransactionTime->gt(Carbon::now()->subHours(24))) {
                return response()->json([
                    'message' => "لقد تجاوزت الحد المسموح به {$wallet->purchase_limit} ريال خلال 24 ساعة. الرجاء الانتظار حتى مرور 24 ساعة من أول عملية شراء."
                ], 429);
            }
        }

        $wallet_transaction =  $this->DebitTransactionService->handle($wallet , $request->amount  ,'تم خصم من محفظة قيدها',$request->order_id);

        if($wallet_transaction)
        {
            try{
                // Helpers::add_fund_push_notification($request->customer_id);
                // if(config('mail.status') && Helpers::get_mail_status('add_fund_mail_status_user') == '1' &&  Helpers::getNotificationStatusData('customer','customer_add_fund_to_wallet','mail_status') ) {
                //     Mail::to($wallet->user->email)->send(new \App\Mail\AddFundToWallet($wallet_transaction));
                // }
            }catch(\Exception $ex)
            {
                info($ex->getMessage());
            }

            return response()->json(['message' => 'تم االدفع بنجاح '], 200);
        }

        return response()->json(['errors'=>[
            'message'=>trans('messages.failed_to_create_transaction')
        ]], 200);


    }

    public function credit(Request $request){

        //  if (BusinessSetting::where('key', 'wallet_qidha_status')->first()->value != 1) 
        //         return response()->json(['message' => 'حدمة قيدها غير مفعلة'], 500);

            $amount = $request->input('amount');

            if ($amount <= 0) {
                return response()->json([
                    'errors' => [
                        'message' => 'المبلغ يجب أن يكون أكبر من صفر.'
                    ]
                ], 422);
            }
        $wallet = auth()->user()->walletQidha;
            
            $message = 'تم شحن المحفظة بنجاح.';

            if ($wallet->used_balance < $request->amount) {
                $message .= " تم تحويل " .  $request->amount - $wallet->used_balance ." ريال إلى محفظتك العادية.";
            }



        $wallet_transaction =  $this->CreditTransactionService->handle($wallet , $request->amount  ,'تم شحن المحفظة من قبل العميل');

        if($wallet_transaction)
        {
            try{
               
            }catch(\Exception $ex)
            {
            }

            
            return response()->json(['message' => $message], 200);
        }

        return response()->json(['errors'=>[
            'message'=>trans('messages.failed_to_create_transaction')
        ]], 200);


    }

    
}