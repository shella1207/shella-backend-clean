<?php

namespace Modules\QidhaWallet\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
// use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Validator;
use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Services\Transactions\InitialChargeTransactionService;
use Modules\QidhaWallet\Services\Transactions\ReferralCodeTransactionService;
use Illuminate\Support\Facades\View;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Support\Facades\Auth;
use Mpdf\Mpdf;
use App\Models\User;
use Modules\QidhaWallet\Http\Requests\StoreWalletPersonalInfoRequest;
use Modules\QidhaWallet\Http\Requests\StoreWalletIncomeSourceRequest;
use Illuminate\Support\Facades\DB;
use Modules\QidhaWallet\Entities\WalletIncomeSourceAttachments;
use Modules\QidhaWallet\Entities\WalletIncomeSource;
use Modules\QidhaWallet\Entities\WalletPersonalInfo;


class QidhaWalletController extends Controller
{

    protected $initialChargeTransactionService;
    protected $ReferralCodeTransactionService;


    public function __construct(InitialChargeTransactionService $initialChargeTransactionService , ReferralCodeTransactionService $ReferralCodeTransactionService)
    {
        $this->initialChargeTransactionService = $initialChargeTransactionService;
        $this->ReferralCodeTransactionService = $ReferralCodeTransactionService;

    }

    public function index(Request $request)
    {

        $query = Wallet::with(['user'])
            ->latest();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->orWhereHas('user', function ($q) use ($search) {
                    $q->where('f_name', 'like', "%{$search}%");
                });
            });
        }

        $wallets = $query->paginate(20);
        return view('qidhawallet::wallet.index', compact('wallets'));
    }

    public function create(){
        $users = User::doesntHave('walletQidha')->get();
        return view('qidhawallet::wallet.create',compact('users'));

    }



    public function show(Wallet $Wallet){
        $Wallet->load('personalInfo', 'incomeSource', 'transactions');
        return view('qidhawallet::wallet.show',compact('Wallet'));
    }

    public function statusFilter(Request $request, $status)
    {
        $query = Wallet::with(['user', 'completedBy'])->latest();

        if (in_array($status, ['pending', 'active', 'rejected', 'locked'])) {
            $query->{$status}();
        }

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('f_name', 'like', "%{$search}%");
            });
        }

        $wallets = $query->paginate(20);
        return view('qidhawallet::wallet.index', compact('wallets', 'status'));
    }


    public function store(Request $request)
    {
        // تحقق من وجود محفظة مسبقًا
        $existingWallet = Wallet::where('user_id', $request->user_id)->exists();
        if ($existingWallet) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['user_id' => 'لديك محفظة موجودة مسبقًا.']);
        }

        // التحقق من صحة البيانات
        try {
            $validatedPersonal = app(StoreWalletPersonalInfoRequest::class)->validated();
            $validatedIncome = app(StoreWalletIncomeSourceRequest::class)->validated();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors($e->errors());
        }

    try {
        $result = DB::transaction(function () use ($validatedPersonal, $validatedIncome, $request) {
            // إنشاء المحفظة
            $wallet = Wallet::create([
                'user_id' => $request->user_id,
                'credit_limit' => 0,
                'status' => 'pending',
            ]);

            // إضافة wallet_id
            $validatedPersonal['wallet_id'] = $wallet->id;
            $validatedIncome['wallet_id'] = $wallet->id;

            // إنشاء معلومات شخصية
            $personalInfo = WalletPersonalInfo::create($validatedPersonal);

            // إنشاء مصدر دخل
            $incomeSource = WalletIncomeSource::create([
                'wallet_id' => $wallet->id,
                'source_of_income' => $validatedIncome['source_of_income'],
                'monthly_amount' => $validatedIncome['monthly_amount'],
                'salary_day' => $validatedIncome['salary_day'] ?? null,
                'Installments' => $validatedIncome['Installments'] ?? null,
            ]);

            // رفع الملفات إن وجدت
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('wallet_income_attachments', 'public');

                    WalletIncomeSourceAttachments::create([
                        'wallet_income_source_id' => $incomeSource->id,
                        'file_path' => $path,
                    ]);
                }
            }

            return $wallet;
        });

        return redirect()->route('admin.users.qidha-wallet.list')
            ->with('success', 'تم إنشاء المحفظة بنجاح.');
    } catch (\Exception $e) {
        return redirect()->back()
            ->withInput()
            ->withErrors(['general_error' => 'حدث خطأ أثناء إنشاء المحفظة: ' . $e->getMessage()]);
    }
}



    public function update(Request $request)
    {
        $validated = $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'credit_limit' => 'required|numeric|min:0',
            'usage_percentage_limit' => 'required|numeric|min:1|max:100',
            'usage_percentage_limit_by_monthly' => 'required|numeric|min:1|max:100',
            'minimum_due' => 'required|numeric|min:1|max:100',
        ]);

        $wallet = Wallet::findOrFail($validated['wallet_id']);

        // حساب المبلغ المستخدم سابقًا
        $old_limit = $wallet->credit_limit;
        $old_percentage_monthly = $wallet->usage_percentage_limit_by_monthly;
        $old_available = $wallet->available_balance;

        $old_percentage_limit = $wallet->usage_percentage_limit;
        $old_minimum_due = $wallet->minimum_due;

        $used_balance = ($old_limit * $old_percentage_monthly / 100) - $old_available;

        // حساب الرصيد المتاح الجديد بناءً على الحد الجديد والحد الأعلى للنسبة
        $new_limit = $validated['credit_limit'];
        $new_percentage = $validated['usage_percentage_limit_by_monthly'];
        $max_available = ($new_percentage / 100) * $new_limit;

        // ضمان أن الرصيد المتاح الجديد لا يقل عن صفر
        $new_available_balance = max($max_available - $used_balance, 0);

        // تحديث بيانات المحفظة
        $wallet->update([
            'credit_limit' => $new_limit,
            'available_balance' => $new_available_balance,
            'usage_percentage_limit' => $validated['usage_percentage_limit'],
            'usage_percentage_limit_by_monthly' => $new_percentage,
            'minimum_due' => $validated['minimum_due'],
        ]);

        activity('wallet')
            ->causedBy(Auth::guard('admin')->user())
            ->performedOn($wallet)
            ->event('Update')
            ->withProperties([
                'attributes' => [
                                    'credit_limit' => $validated['credit_limit'] ,
                                    'usage_percentage_limit' => $validated['usage_percentage_limit'] ,
                                    'usage_percentage_limit_by_monthly' => $validated['usage_percentage_limit_by_monthly'] ,
                                    'minimum_due' => $validated['minimum_due'] ,
                                ],
                'old' => [
                        'credit_limit' => $old_limit ,
                        'usage_percentage_limit' => $old_percentage_limit,
                        'usage_percentage_limit_by_monthly' => $old_percentage_monthly ,
                        'minimum_due' =>$old_minimum_due ,
                    ],
            ])
            ->log('تم تعديل بيانات المحفظة');


        return redirect()->back()->with('success', 'تم تعديل بيانات المحفظة بنجاح.');
    }





    public function approve(Request $request)
    {
        $validated = $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'credit_limit' => 'required|numeric|min:0',
            'usage_percentage_limit' => 'required|numeric|min:1|max:100',
            'minimum_due' => 'required|numeric|min:1|max:100',
            'usage_percentage_limit_by_monthly' => 'required|numeric|min:1|max:100',
            // 'manual_unlock_expiry_date' => 'nullable|date',
        ]);

        $wallet = Wallet::with('coupon.delegate.user')->findOrFail($validated['wallet_id']);

        $available_balance = ($validated['usage_percentage_limit_by_monthly'] / 100) * $validated['credit_limit'];

        // تحديث المحفظة
        $wallet->update([
            'credit_limit' => $validated['credit_limit'],
            'available_balance' => $available_balance,
            'usage_percentage_limit' => $validated['usage_percentage_limit'],
            'usage_percentage_limit_by_monthly' => $validated['usage_percentage_limit_by_monthly'],
            // 'manual_unlock_expiry_date' => $validated['manual_unlock_expiry_date'] ?? null,
            'status' => "Active",
            'minimum_due' => $validated['minimum_due'],
        ]);

        $this->initialChargeTransactionService->handle($wallet);
        if($wallet->coupon)
        $this->ReferralCodeTransactionService->handle($wallet);


        activity('wallet')
            ->causedBy(Auth::guard('admin')->user())
            ->performedOn($wallet)
            ->event('Active')
            ->withProperties([
                'attributes' => [
                                    'status' => 'Active' ,
                                    'credit_limit' => $validated['credit_limit'] ,
                                    'usage_percentage_limit' => $validated['usage_percentage_limit'] ,
                                    'usage_percentage_limit_by_monthly' => $validated['usage_percentage_limit_by_monthly'] ,
                                    'minimum_due' => $validated['minimum_due'] ,
                                ],
                'old' => [
                        'status' => 'Active' ,
                        'credit_limit' => 0 ,
                        'usage_percentage_limit' => 0,
                        'usage_percentage_limit_by_monthly' => 0 ,
                        'minimum_due' => 0 ,
                    ],
            ])
            ->log('تم قبول المحفظة');

        return redirect()->back()->with('success', 'تم قبول الطلب بنجاح');
    }


    public function reject($id)
    {
        $wallet = Wallet::where('status', 'Pending')->findOrFail($id);

        $wallet->status = 'Rejected';
        // $wallet->completed_at = now();
        // $wallet->completed_by = auth('admin')->id();
        $wallet->save();

        activity('wallet')
            ->causedBy(Auth::guard('admin')->user())
            ->performedOn($wallet)
            ->event('Rejected')
            ->withProperties([
                    'attributes' => ['status' => 'Rejected'],
                    'old' => ['status' => 'Pending'],
                ])
            ->log('تم رفض المحفظة');


        return redirect()->back()->with('success', 'تم رفض المحفظة.');
    }


    public function reactivate($id)
    {
        $wallet = Wallet::where('status', 'Locked')->findOrFail($id);

        $wallet->status = 'Active';
        $wallet->save();

        activity('wallet_qidha')
            ->causedBy(Auth::guard('admin')->user())
            ->performedOn($wallet)
            ->event('Reactivate')
            ->withProperties([
                    'attributes' => ['status' => 'Active'],
                    'old' => ['status' => 'Locked'],
                ])
            ->log('تم إعادة تفعيل المحفظة');

        return redirect()->back()->with('success', 'تم تفعيل المحفظة.');
    }



    public function lock($id)
    {
        $wallet = Wallet::findOrFail($id);

        if ($wallet->status !== 'Active') {
            return redirect()->back()->with('warning', 'لا يمكن قفل محفظة غير مفعّلة.');
        }

        $wallet->status = 'Locked';
        $wallet->save();
            activity('wallet')
                ->causedBy(Auth::guard('admin')->user())
                ->performedOn($wallet)
                ->event('Locked')
                ->withProperties([
                        'attributes' => ['status' => 'Locked'],
                        'old' => ['status' => 'Active'],
                    ])
                ->log('تم قفل المحفظة');

        return redirect()->back()->with('success', 'تم قفل المحفظة بنجاح.');
    }


    public function contractPdf($id)
    {
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
        $wallet = Wallet::find($id);

        $wallet->load('personalInfo');

        $html = View::make('qidhawallet::wallet.contract', [
            'wallet' => $wallet
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
        ]);

        $mpdf->WriteHTML($html);

        // عرض الملف داخل المتصفح
        return response($mpdf->Output('contract.pdf', 'I'))  // I = inline view in browser
            ->header('Content-Type', 'application/pdf');
    }












}
