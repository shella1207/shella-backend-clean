<?php

namespace Modules\QidhaWallet\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Routing\Controller;
use Modules\QidhaWallet\Entities\NafathRequest;
use App\Traits\ApiResponse;
use Mpdf\Mpdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class NafathAuthController extends Controller
{
    use ApiResponse;  
    public function initiate(Request $request)
    {
        Log::info("NafathAuthController@initiate called", $request->all()  );
        Log::info('NafathAuthController@initiate called');
        try {
            // Only validate national_id as required, make all other fields optional
            $request->validate([
                'national_id' => 'required|string|size:10',
                // Make all other fields optional
                'first_name' => 'nullable|string|max:255',
                'grandfather_name' => 'nullable|string|max:255',
                'father_name' => 'nullable|string|max:255',
                'last_name' => 'nullable|string|max:255',
                'birth_date' => 'nullable|date',
                'marital_status' => 'nullable|string',
                'number_of_family_members' => 'nullable|string',
                'identity_card_number' => 'nullable|string',
                'end_date' => 'nullable|date',
                'mobile' => 'nullable|string',
                'house_type' => 'nullable|string',
                'city' => 'nullable|string',
                'neighborhood' => 'nullable|string',
                'name_of_employer' => 'nullable|string',
                'total_salary' => 'nullable|string',
                'Installments' => 'nullable|string',
                'source_of_income' => 'nullable|string',
                'monthly_amount' => 'nullable|string',
                'salary_day' => 'nullable|string',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation failed', [
                'errors' => $e->errors(),
                'input' => $request->all()
            ]);
            throw $e; // re-throw so Laravel returns the usual 422 response
        }


        $nationalId = $request->national_id;

        $existing = NafathRequest::where('national_id', $nationalId)
                            ->where('user_id', auth()->id() ? auth()->id() : $request->user_id)
                            ->first();
        if ($existing) {
            if ($existing->status === 'approved') {
                return $this->errorResponse('Request already approved. Cannot send again.', 400, [
                    'status' => 'error',
                    'code' => null,
                    'external_response' => []
                ]);
            }
            
            if ($existing->status === 'pending') {
                return $this->successResponse([
                    'status' => 'sent',
                    'request_id' => $existing->request_id,
                    'code' => null,
                    'external_response' => []
                ], 'A request is already pending.');
            }
        }


        $requestId =  Str::uuid();

        // aziz: using dynamic routing instead of hardcoded URL 💀
        // this works across dev/staging/production environments 🔥
        $webhookUrl = config('app.url') . '/api/qidha-wallet/nafath/callback';

        // aziz: CRITICAL - Add timeout to prevent auth hangs (15s for Nafath initiation) 🔥
        $response = Http::timeout(15)
            ->connectTimeout(5)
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

        // aziz: strict validation to prevent silent failures 🛡️
        // check if array exists AND has error key before comparing
        if (!isset($external[0]) || !is_array($external[0]) || !isset($external[0]['error']) || $external[0]['error'] !== "Success") {
            return $this->errorResponse(
                $external[0]['message'] ?? 'فشل في التحقق من الهوية',
                422,
                [
                    'status' => 'error',
                    'request_id' => $requestId,
                    'code' => $external[0]['code'] ?? null,
                    'external_response' => $external,
                ]
            );
        }

        NafathRequest::updateOrCreate(
            [
                'user_id' => auth()->id() ? auth()->id() : $request->user_id,
                'national_id' => $nationalId,
            ],
            [
                'request_id' => $requestId,
                'status' => 'pending',
            ]
        );
        return $this->successResponse([
            'status' => 'sent',
            'request_id' => $requestId,
            'code' => null,
            'external_response' => $external,
        ], 'Nafath initiation successful');
    }

    public function checkStatus(Request $request)
    {
        Log::info('Checking Nafath status', $request->all());
        $nafath = NafathRequest::where('national_id', $request->national_id)
                            ->where('user_id', auth()->id() ? auth()->id() : $request->user_id)
                            ->first();


        if (!$nafath) {
            return $this->notFoundResponse('nafath_request');
        }

        return $this->successResponse([
            'status' => $nafath->status,
            'national_id' => $nafath->national_id,
            'request_id' => $nafath->request_id,
            'full_name_ar' => trim("{$nafath->first_name_ar} {$nafath->middle_name_ar} {$nafath->last_name_ar}"),
            'signed_file_url' => $nafath->signed_file_path ? $this->buildSignedFileUrl($nafath->signed_file_path) : null,
        ]);
    }


    





    public function callback(Request $request)
    {
        Log::info("Callback");
        // تسجيل كامل البيانات المستلمة من الطلب (يفيد في الاختبار)
        Log::info('Nafath callback received', [
            'requestId' => $request->input('requestId'),
            'Status' => $request->input('Status'),
            'usersInfo' => $request->input('usersInfo'),
        ]);

        $requestId = $request->input('requestId');
        $statusCode = (int) $request->input('Status');

        $nafath = NafathRequest::where('request_id', $requestId)->first();

        if (! $nafath) {
            Log::warning('Nafath request not found for requestId: ' . $requestId);
            return response()->json(['message' => 'Nafath request not found.'], 404);
        }

        if ($statusCode === 1 ) {
            $nafath->status = 'failed';
            $nafath->save();

            Log::info('Nafath authentication failed', ['requestId' => $requestId]);

            return response()->json(['message' => 'Nafath authentication failed.'], 200);
        }

        if ($statusCode === 0) {
            $usersInfo = $request->input('usersInfo')[0] ?? [];

            $nafath->status = 'approved';
            $nafath->first_name_en= $usersInfo['FirstNameEn'] ?? null;
            $nafath->first_name_ar= $usersInfo['FirstNameAr'] ?? null;

            $nafath->middle_name_en= $usersInfo['MiddleNameEn'] ?? null;
            $nafath->middle_name_ar= $usersInfo['MiddleNameAr'] ?? null;

            $nafath->third_name_en= $usersInfo['ThirdNameEn'] ?? null;
            $nafath->third_name_ar= $usersInfo['ThirdNameAr'] ?? null;

            $nafath->last_name_en= $usersInfo['LastNameEn'] ?? null;
            $nafath->last_name_ar= $usersInfo['LastNameAr'] ?? null;

            $nafath->save();

            Log::info('Nafath authentication approved and user info saved', [
                'requestId' => $requestId,
                'user' => [
                    'first_name_en' => $nafath->first_name_en,
                    'first_name_ar' => $nafath->first_name_ar,
                ]
            ]);

            return response()->json(['message' => 'User authenticated successfully.'], 200);
        }

        Log::error('Unhandled status code received', ['requestId' => $requestId, 'Status' => $statusCode]);
        return response()->json(['message' => 'Unhandled status code'], 400);
    }





    public function sign(Request $request)
    {

        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
        Log::info($request->all());
        $validated = $request->validate([
            'national_id'  => 'required|string|min:10',
            'city'         => 'required|string',
            'neighborhood' => 'required|string',
            'house_type'   => 'required|string',
        ]);
        
        $nationalId = $validated['national_id'];

        $nafath = NafathRequest::where('national_id', $nationalId)
            ->where('user_id', auth()->id() ? auth()->id() : $request->user_id)
            ->first();
        if (!$nafath) {
            return $this->errorResponse('لم يتم العثور على طلب مطابق.', 403);
        }

        if ($nafath->status != 'approved') {
            return $this->errorResponse('لم تتم المصادقة بعد', 403);
        }

        $data = [
            'national_id' => $nafath->national_id,
            'fullname'    => "{$nafath->first_name_ar} {$nafath->middle_name_ar} {$nafath->last_name_ar}",
            'city'        => $validated['city'],
            'neighborhood'=> $validated['neighborhood'],
            'house_type'  => $validated['house_type'],
        ];

        $html = view('qidhawallet::wallet.contract_with_nafath', compact('data'))->render();

        Log::info("HTML");
        // $pdfContent = $this->generatePdf($html);
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($html);
        // $pdfContent = $mpdf->Output('', 'S');

        $pdfContent =  $mpdf->Output('Contract.pdf', 'S');
        Log::info("PDF");
        $base64File = base64_encode($pdfContent);
        $fileName = "contract_{$nafath->request_id}.pdf";

        $response = $this->sendToNafath($nafath->request_id, $fileName, $base64File);
        Log::info("Sent To Nafath");
        if ($response->successful()) {
            $signedPdf = base64_decode($response->body());
            $filePath = "nafath_signed/{$nafath->request_id}.pdf";

            Storage::disk('public')->put($filePath, $signedPdf);

            $nafath->update(['signed_file_path' => $filePath]);
            $nafath->refresh(); // Refresh to get updated signed_file_path

            Log::info('Signed');
            
            // Update the existing wallet with signature information
            $this->updateWalletSignature($nafath->user_id, $filePath);
            
            $wallet = \Modules\QidhaWallet\Entities\Wallet::where('user_id', $nafath->user_id)->first();
            
            return $this->successResponse([
                'signed' => true,
                'signed_file_path' => $filePath,
                'wallet_id' => $wallet?->id ?? null,
            ], 'تم توقيع العقد بنجاح');
            // return response($signedPdf, 200)
            //     ->header('Content-Type', 'application/pdf')
            //     ->header('Content-Disposition', "inline; filename=\"{$fileName}\"");
        }
        Log::info("Not Signed", $response->body());
        return $this->nafathErrorResponse($response->body(), 500);
    }

    private function generatePdf(string $html): string
    {
        $tempDir = storage_path('app/mpdf-temp');

        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf(['tempDir' =>  $tempDir]);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('Contract.pdf', 'S');
    }

    private function sendToNafath(string $requestId, string $fileName, string $base64File)
    {
        // aziz: CRITICAL - Add timeout for PDF signing (30s - signing is slow) 🔥
        return Http::timeout(30)
            ->connectTimeout(5)
            ->withHeaders([
                'thumbPrint'  => config('nafath.thumb_print'),
                'accountId'   => config('nafath.account_id'),
                'Content-Type'=> 'application/json',
                'accept'      => 'text/plain',
            ])->post(config('nafath.base_url') . '/IntegrationService/SadqESign/Nafath/Sign', [
                'RequestId' => $requestId,
                'File'      => [
                    'fileName' => $fileName,
                    'File'     => $base64File,
                ],
            ]);
    }

    private function nafathErrorResponse(string $message, int $statusCode)
    {
        return $this->errorResponse($message, $statusCode, [
            'signed' => false,
        ]);
    }

    /**
     * Update wallet signature information after Nafath signing
     */
    private function updateWalletSignature($userId, $signedFilePath)
    {
        $wallet = \Modules\QidhaWallet\Entities\Wallet::where('user_id', $userId)->first();
        
        if ($wallet) {
            $wallet->update([
                'signature_path' => $signedFilePath,
                'signature_status' => 1,
                'signature_date' => now()->toDateString(),
            ]);
            
            Log::info("Wallet signature updated for user {$userId}", [
                'wallet_id' => $wallet->id,
                'signature_path' => $signedFilePath,
                'signature_status' => 1,
                'signature_date' => now()->toDateString()
            ]);
        } else {
            Log::error("Wallet not found for user {$userId}");
        }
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
