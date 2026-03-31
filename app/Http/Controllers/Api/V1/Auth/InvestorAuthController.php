<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\CentralLogics\Helpers;
use App\Models\Investor;
use App\Models\InvestorNafathRequest;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class InvestorAuthController extends Controller
{
    /**
     * التسجيل كمستثمر.
     */
    public function register(Request $request)
    {

        Log::info("Registering investor with phone: {$request->phone}");
        $this->setLocale($request);

        if (!$this->isRegistrationEnabled()) {
            return response()->json(['errors' => Helpers::error_processor('self-registration', translate('messages.store_self_registration_disabled'))]);
        }

        $validator = $this->getValidator($request);
        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
                // 'errors' => Helpers::error_processor($validator->errors())
            ], 422);
        }

        try {
            
            $investor = Investor::where('phone', $request->phone)
                                // ->where('is_completed', false)
                                ->first();
            Log::info("Investor found: " . ($investor ? 'Yes' : 'No'));
            if ($investor) {
                $investor->update($request->all());
            } else {
                $investor = Investor::create($request->all());
            }

            $investor->is_completed = true;
            $investor->save();
            Log::info("Investor registration completed for phone: {$investor->phone}");
            $signResult = $this->sign($request->all());
            Log::info("Signing result: " . ($signResult === true ? 'Success' : 'Failed'));
            if ($signResult !== true) return $signResult;

            return response()->json($investor);
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 401);
        }
    }


    /**
     * بدء التحقق من الهوية باستخدام نافذ.
     */
    public function initiate(Request $request)
    {
        $request->validate([
            'national_id' => 'required|string|min:10|unique:investors,national_id',
        ], [
            'national_id.required' => translate('messages.national_id_required'),
            'national_id.string'   => translate('messages.national_id_string'),
            'national_id.min'      => translate('messages.national_id_min'),
            'national_id.unique'   => 'يوجد بالفعل سجل مستثمر بهذا الرقم الوطني, الرجاء المحاولة برقم آخر.',
        ]);

        $requestId = Str::uuid();
        $nationalId = $request->national_id;
        $webhookUrl = 'https://shellafood.com/api/v1/investor/nafath/callback';

        $response = Http::withOptions(['verify' => false])
            ->withHeaders([
                'thumbPrint' => config('nafath.thumb_print'),
                'accountId' => config('nafath.account_id'),
                'Content-Type' => 'application/json',
            ])->post(config('nafath.base_url') . '/Authentication/Authority/IntegrationNafathAuth', [
                'nationalIds' => [$nationalId],
                'requestId' => $requestId,
                'accountId' => config('nafath.account_id'),
                'webHookUrl' => $webhookUrl
            ]);

        $external = $response->json();

        if (isset($external[0]['error']) && $external[0]['error'] !== "Success") {
            return response()->json([
                'status' => 'error',
                'request_id' => $requestId,
                'message' => $external[0]['message'] ?? 'فشل في التحقق من الهوية',
                'code' => $external[0]['code'] ?? null,
                'external_response' => $external,
            ], 422);
        }

        InvestorNafathRequest::create([
            'national_id' => $nationalId,
            'request_id' => $requestId,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => 'sent',
            'request_id' => $requestId,
            'external_response' => $external
        ]);
    }

    /**
     * التحقق من حالة المصادقة عبر نافذ.
     */
    public function checkStatus(Request $request)
    {

        $nafath = InvestorNafathRequest::where('national_id', $request->national_id)->latest()->first();

        if (!$nafath) {
            return response()->json([
                'status' => 'not_found',
                'message' => translate('messages.national_id_exists'),
            ], 404);
        }

        return response()->json([
            'status' => $nafath->status,
            'national_id' => $nafath->national_id,
            'request_id' => $nafath->request_id,
            'full_name_ar' => trim("{$nafath->first_name_ar} {$nafath->middle_name_ar} {$nafath->last_name_ar}"),
            'signed_file_url' => $nafath->signed_file_path ? $this->buildSignedFileUrl($nafath->signed_file_path) : null,
        ]);
    }

    /**
     * Callback من خدمة نافذ بعد المصادقة.
     */
    public function callback(Request $request)
    {
        $requestId = $request->input('requestId');
        $statusCode = (int) $request->input('Status');

        $nafath = InvestorNafathRequest::where('request_id', $requestId)->first();

        if (!$nafath) {
            return response()->json(['message' => 'Nafath request not found.'], 403);
        }

        if ($statusCode === 0) {
            $usersInfo = $request->input('usersInfo')[0] ?? [];

            $nafath->update([
                'status' => 'approved',
                'first_name_en' => $usersInfo['FirstNameEn'] ?? null,
                'first_name_ar' => $usersInfo['FirstNameAr'] ?? null,
                'middle_name_en' => $usersInfo['MiddleNameEn'] ?? null,
                'middle_name_ar' => $usersInfo['MiddleNameAr'] ?? null,
                'third_name_en' => $usersInfo['ThirdNameEn'] ?? null,
                'third_name_ar' => $usersInfo['ThirdNameAr'] ?? null,
                'last_name_en' => $usersInfo['LastNameEn'] ?? null,
                'last_name_ar' => $usersInfo['LastNameAr'] ?? null,
            ]);

            return response()->json(['message' => 'User authenticated successfully.'], 200);
        }

        $nafath->delete();
        return response()->json(['message' => 'User authentication failed.'], 200);
    }

    /**
     * توقيع العقد وإرساله إلى نافذ.
     */
    public function sign($request)
    {
        Log::info("Signing contract");
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
        
        $nafath = InvestorNafathRequest::where('national_id', $request['national_id'])
            ->whereNull('signed_file_path')
            ->latest()->first();

        if (!$nafath) {
            return response()->json(['signed' => false, 'error' => 'لم يتم العثور على طلب مطابق.'], 404);
        }

        if ($nafath->status !== 'approved') {
            return response()->json(['signed' => false, 'error' => 'لم تتم المصادقة بعد'], 403);
        }

        $html = view('admin-views.investor.contract_pdf', ['data' => $request])->render();

        // تأكد من وجود مجلد مؤقت
        $tempDir = storage_path('app/mpdf-temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf();
        $mpdf->WriteHTML($html);
        $pdfContent = $mpdf->Output('', 'S');

        $base64File = base64_encode($pdfContent);
        $fileName = "contract_{$nafath->request_id}.pdf";

        $response = Http::withHeaders([
            'thumbPrint' => config('nafath.thumb_print'),
            'accountId' => config('nafath.account_id'),
            'Content-Type' => 'application/json',
            'accept' => 'text/plain',
        ])->post(config('nafath.base_url') . '/IntegrationService/SadqESign/Nafath/Sign', [
            'RequestId' => $nafath->request_id,
            'File' => [
                'fileName' => $fileName,
                'File' => $base64File,
            ],
        ]);
        Log::info("Nafath signed");
        if ($response->successful()) {
            $signedPdf = base64_decode($response->body());
            $filePath = "nafath_investor_signed/{$nafath->request_id}.pdf";

            Storage::disk('public')->put($filePath, $signedPdf);

            $nafath->signed_file_path = $filePath;
            $nafath->save();

            return true;
        }

        return response()->json([
            'signed' => false,
            'error' => $response->body(),
        ], 500);
    }

    /**
     * عرض نسخة العقد بصيغة PDF.
     */
    public function contractPdf(Request $request)
    {
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
        
        $html = View::make('admin-views.investor.contract_pdf', [
            'data' => $request->all()
        ])->render();

        $tempDir = storage_path('app/mpdf-temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
            
        $mpdf = new Mpdf(['tempDir' =>  $tempDir]);
        
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="contract.pdf"');
    }
    

    // Helpers

    protected function setLocale(Request $request)
    {
        if ($lang = $request->header('X-LANG')) {
            App::setLocale($lang);
        }
    }

    protected function isRegistrationEnabled()
    {
        $setting = BusinessSetting::where('key', 'toggle_store_registration')->first();
        return $setting && $setting->value === '1';
    }

    protected function getValidator(Request $request)
    {
        return Validator::make($request->all(), [
            'first_name' => 'required|max:100',
            'family_name' => 'required|max:100',
            'father_name' => 'required|max:100',
            'grandfather_name' => 'required|max:100',
            'national_id' => 'required',
            'birth_date' => 'required',
            'phone' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:20',
            'email' => 'required',
            'region' => 'required|string',
            'national_address_email' => 'required',
            'bank_name' => 'required',
            'iban' => 'required',
            'amount' => 'required|numeric',
        ], [
            'first_name.required' => trans('validation.first_name_required'),
            'first_name.max' => trans('validation.first_name_max'),
            'family_name.required' => trans('validation.family_name_required'),
            'family_name.max' => trans('validation.family_name_max'),
            'phone.required' => trans('validation.phone_required'),
            'phone.regex' => trans('validation.phone_regex'),
            'phone.min' => trans('validation.phone_min'),
            'phone.max' => trans('validation.phone_max'),
            'phone.unique' => trans('validation.phone_unique'),
            'email.required' => trans('validation.email_required'),
            'email.unique' => trans('validation.email_unique'),
            'region.required' => trans('validation.region_required'),
            'region.string' => trans('validation.region_string'),
            'amount.required' => trans('validation.amount_required'),
            'amount.numeric' => trans('validation.amount_numeric'),
        ]);
    }

    public function saveStep(Request $request)
    {
    
        $data = $request->all();
        $data['is_completed'] = false;
        $investor = Investor::create($data);

        return response()->json([
            'status' => 'partial_saved',
            'investor_id' => $investor->id
        ]);
    }

    private function buildSignedFileUrl(string $path): string
    {
        $normalized = str_replace([
            'storage/app/public/',
            'storage/app/',
            'app/public/',
            'app/',
            'public/'
        ], '', ltrim($path, '/'));

        return url('storage/' . ltrim($normalized, '/'));
    }
}
