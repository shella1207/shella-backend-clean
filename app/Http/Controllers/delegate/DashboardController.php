<?php

namespace App\Http\Controllers\delegate;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Coupon;
use Modules\QidhaWallet\Entities\Wallet;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Mpdf\Mpdf;
use App\Models\BusinessSetting;


class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $delegate = $user->delegate;

        // جلب كوبونات المندوب عبر العلاقة
        $coupons = $delegate->coupon()->select('id', 'referral_commission','code')->get();
        $couponIds = $coupons->pluck('id');

        // حساب عدد العملاء الذين استخدموا كوبونات المندوب
        $customer_count = Wallet::whereIn('coupon_id', $couponIds)->count();

        // حساب إجمالي الأرباح من عمولة الكوبونات
        $earnings = $coupons->sum(function ($coupon) {
            return Wallet::where('coupon_id', $coupon->id)->count() * $coupon->referral_commission;
        });

        // رصيد المحفظة الخاص بالمندوب
        $balance = $user->wallet_balance;

        // إرسال البيانات إلى الواجهة
        return view('delegate-views.dashboard', compact('customer_count', 'balance', 'earnings', 'coupons'));
    }

    public function download($id)
    {
        $coupon = Coupon::with('delegate.user')->findOrFail($id);
        $user = $coupon->delegate->user;
        // توليد QR كصورة SVG
        $qrSvg = QrCode::format('svg')->size(150)->generate($coupon->code);
        $settings = BusinessSetting::whereIn('key', [
                        'delegate_badge_background',
                        'delegate_badge_title',
                        'delegate_badge_width',
                        'delegate_badge_height'
                    ])->get()->pluck('value', 'key')->toArray();
        $smartLink = route('redirect.open-app'); 
        $qrApp = QrCode::format('svg')->size(200)->generate($smartLink);
        return view('delegate-views.badge', compact('user','qrSvg','coupon','settings','qrApp'));
        
    }
}
