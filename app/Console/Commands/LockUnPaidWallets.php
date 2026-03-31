<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\QidhaWallet\Entities\Wallet;
use Carbon\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class LockUnPaidWallets extends Command
{
    protected $signature = 'wallets:lock-unpaid';
    protected $description = 'قفل المحافظ التي لم تسدد الحد الأدنى أو كامل الرصيد عند موعد الراتب';
    public function handle()
    {
        $today = now()->day;

        $wallets = Wallet::with(['incomeSource', 'transactions'])
            ->whereHas('incomeSource', function ($q) use ($today) {
                $q->where('salary_day', $today);
            })
            ->where('used_balance', '>', 0)
            ->get();

       

        foreach ($wallets as $wallet) {
            // حساب إجمالي المبالغ المدفوعة والمستحقة
            $totalCredit = $wallet->transactions->where('type', 'Credit')->sum('amount');
            $totalDebit  = $wallet->transactions->where('type', 'Debit')->sum('amount');
            $due = $totalDebit - $totalCredit; // المبلغ المتبقي للسداد

            $minimumDueLimit = $wallet->minimum_due_limit; // الحد الأدنى للسداد

            // التحقق من المبلغ المتبقي للسداد وتحديد حالة المحفظة
            if ($due <= 0) {
                // تم دفع المبلغ بالكامل
                if ($wallet->status === 'Locked') {
                    $wallet->status = 'Active'; // فتح المحفظة
                    $wallet->save();

                    activity('wallet')
                        ->performedOn($wallet)
                        ->causedBy(optional($wallet->user))
                         ->withProperties([
                            'attributes' => ['status' => 'Locked'],
                            'old' => ['status' => 'Locked'],
                        ])
                        ->event('Reactivate by system')
                        ->log('تم فتح المحفظة بعد سداد المبلغ بالكامل');

                }
            } elseif ($due > 0 && $due <= $minimumDueLimit) {
                // تم دفع جزء من المبلغ ولكن أقل من الحد الأدنى للسداد
                if ($wallet->status !== 'Locked') {
                    $wallet->status = 'Locked'; // قفل المحفظة
                    $wallet->save();

                  activity('wallet')
                        ->performedOn($wallet)
                        ->causedBy(optional($wallet->user))
                         ->withProperties([
                            'attributes' => ['status' => 'Locked'],
                            'old' => ['status' => 'Active'],
                        ])
                        ->event('Locked by system')
                        ->log('تم قفل المحفظة لعدم سداد الحد الأدنى');

                }
            } elseif ($due > $minimumDueLimit) {
                // المبلغ المتبقي أكبر من الحد الأدنى للسداد
                if ($wallet->status !== 'Locked') {
                    $wallet->status = 'Locked'; // قفل المحفظة
                    $wallet->save();

                    activity('wallet')
                         ->performedOn($wallet)
                        ->causedBy(optional($wallet->user))
                        ->withProperties([
                            'attributes' => ['status' => 'Locked'],
                            'old' => ['status' => 'Active'],
                        ])
                        ->event('Locked by system')
                        ->log('تم قفل المحفظة لعدم سداد المبلغ بالكامل أو الحد الأدنى');

                }
            }
        }

        return Command::SUCCESS;
    }
}
