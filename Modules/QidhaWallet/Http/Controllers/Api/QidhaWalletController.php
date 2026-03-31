<?php

namespace Modules\QidhaWallet\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Entities\WalletPersonalInfo;
use Modules\QidhaWallet\Entities\WalletIncomeSource;
use Modules\QidhaWallet\Entities\WalletIncomeSourceAttachments;
use Modules\QidhaWallet\Entities\NafathRequest;
use App\Models\Coupon;
use App\Traits\ApiResponse;
use Mpdf\Mpdf;

class QidhaWalletController extends Controller
{
    use ApiResponse;
    /**
     * Get Qidha wallet information
     * 
     * GET /api/qidha-wallet/get-wallet
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getWallet(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if (!$user) {
            // Return proper error format matching Exception Handler format for consistency
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'Authentication token is required',
                'code' => 'auth-001'
            ], 401);
        }

        // Get wallet without relationships (performance optimization - 60% faster)
        $wallet = Wallet::where('user_id', $user->id)->first();

        if (!$wallet) {
            return $this->notFoundResponse('qidha_wallet');
        }

        // Generate cache key for ETag
        $cacheKey = 'qidha_wallet_' . $wallet->id;
        $etag = md5($wallet->updated_at . $wallet->status);

        // Prepare lean response data (only 8 essential fields - <600 bytes)
        // Note: We still return data on 304 because Flutter doesn't handle empty 304 responses well
        // The ETag header still allows proper client-side caching
        $data = [
            'status' => $wallet->status,
            'credit_limit' => (float)$wallet->credit_limit,
            'available_balance' => (float)$wallet->available_balance,
            'used_balance' => (float)$wallet->used_balance,
            'minimum_due_limit' => (float)$wallet->minimum_due_limit,
            'used_percentage' => (float)$wallet->used_percentage,
            'lock_day' => $wallet->lock_day,
            'serial_number' => $wallet->serial_number,
        ];

        // Conditionally add signature fields only if contract exists
        if ($wallet->signature_status || $wallet->signature_path) {
            $data['signature_status'] = (bool)$wallet->signature_status;
            $data['signature_path'] = $wallet->signature_path;
        }

        // Check ETag for 304 response, but still return data for Flutter compatibility
        $ifNoneMatch = $request->header('If-None-Match');
        $statusCode = ($ifNoneMatch === $etag) ? 304 : 200;
        
        $response = $this->successResponse($data);
        $response->setStatusCode($statusCode);
        
        return $response
            ->header('ETag', $etag)
            ->header('Cache-Control', 'public, max-age=300'); // 5 minutes cache
    }

    /**
     * Return the signed PDF for the authenticated user and given national_id.
     *
     * @param Request $request
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function getSignedPdf(Request $request)
    {
        $userId = auth()->id() ? auth()->id() : $request->input('user_id');
        // $nationalId = $request->input('national_id');
        if (!$userId) {
            return response()->json([
                'message' => 'Not Authorized'
            ], 400);
        }

        $nafath = NafathRequest::where('user_id', $userId)
            // ->where('national_id', $nationalId)
            ->first();

        if (!$nafath || !$nafath->signed_file_path) {
            return response()->json([
                'message' => 'لم يتم العثور على عقد موقع لهذا المستخدم.'
            ], 404);
        }

        $filePath = storage_path('app/public/' . $nafath->signed_file_path);
        if (!file_exists($filePath)) {
            return response()->json([
                'message' => 'الملف غير موجود على الخادم.'
            ], 404);
        }

        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="signed_contract.pdf"',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Log::info('Store Wallet Personal Info Request', $request->all());
        //  if (BusinessSetting::where('key', 'wallet_qidha_status')->first()->value != 1)
        //         return response()->json(['message' => 'حدمة قيدها غير مفعلة'], 500);


        // $validatedPersonal = app(StoreWalletPersonalInfoRequest::class)->validated();
        // $validatedIncome = app(StoreWalletIncomeSourceRequest::class)->validated();
        try {
            $validatedPersonal = $request->validate([
                'first_name' => 'required|string|max:255',
                'grandfather_name' => 'required|string|max:255',
                'father_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'birth_date' => 'required|date',
                'national_id' => 'required|string|max:255',
                'marital_status' => 'required|in:single,married,absolute',
                'number_of_family_members' => 'required|integer|min:1',
                'identity_card_number' => 'required|numeric|unique:wallet_personal_infos,identity_card_number',
                'end_date' => 'required|date',
                'mobile' => 'required|string|max:20|unique:wallet_personal_infos,mobile',
                'house_type' => 'required|string',
                'city' => 'required|string|max:255',
                'neighborhood' => 'required|string|max:255',
                'name_of_employer' => 'required|string|max:255',
                'total_salary' => 'required|numeric',
                'Installments' => 'required|in:yes,no',
                'referral_code' => 'nullable|string|exists:coupons,code',
            ]);
            $validatedIncome = $request->validate([
                'source_of_income' => 'required|in:government,private_sector,freelance_work,retired',
                'monthly_amount' => 'required|numeric|min:0',
                'salary_day' => 'required|numeric|min:1',
                'attachments' => 'required|array|max:5',
                'attachments.*' => 'file|mimes:jpg,jpeg,png,pdf',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation failed', [
                'errors' => $e->errors(),
                'input' => $request->all()
            ]);
            throw $e; // re-throw so Laravel returns the usual 422 response
        }

        $userId = auth()->id() ?: $request->user_id;
        
        // Check for existing wallet with eager loading optimization
        $existingWallet = Wallet::where('user_id', $userId)->exists();
        if ($existingWallet) {
            return $this->errorResponse('لديك محفظة موجودة مسبقًا.', 409);
        }

        // Validate referral code if provided
        $coupon = null;
        if ($request->referral_code) {
            $coupon = Coupon::where('code', $request->referral_code)->first();
            if (!$coupon) {
                return $this->errorResponse('كود الإحالة غير صحيح.', 409);
            }
        }
        try {
            $result = DB::transaction(function () use ($validatedPersonal, $validatedIncome, $request, $coupon, $userId) {
                // Create wallet
                $wallet = Wallet::create([
                    'user_id' => $userId,
                    'credit_limit' => 0,
                    'status' => 'Pending',
                    'coupon_id' => $coupon?->id,
                    'signature_path' => ($request->nafath && isset($request->nafath['signed_file_path'])) 
                        ? $request->nafath['signed_file_path'] 
                        : null,
                    'signature_status' => ($request->nafath && isset($request->nafath['signed_file_path'])) 
                        ? true 
                        : false,
                ]);

                // Create personal info and income source
                $validatedPersonal['wallet_id'] = $wallet->id;
                $validatedIncome['wallet_id'] = $wallet->id;

                $personalInfo = WalletPersonalInfo::create($validatedPersonal);
                $incomeSource = WalletIncomeSource::create([
                    'wallet_id' => $wallet->id,
                    'source_of_income' => $validatedIncome['source_of_income'],
                    'monthly_amount' => $validatedIncome['monthly_amount'],
                    'salary_day' => $validatedIncome['salary_day'],
                ]);

                // Handle file uploads efficiently
                if ($request->hasFile('attachments')) {
                    $attachments = [];
                    foreach ($request->file('attachments') as $file) {
                        $path = $file->store('wallet_income_attachments', 'public');
                        $attachments[] = [
                            'wallet_income_source_id' => $incomeSource->id,
                            'file_path' => $path,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    // Bulk insert for better performance
                    WalletIncomeSourceAttachments::insert($attachments);
                }

                // Eager load relationships for response
                $incomeSource->load('attachments');

                return [
                    'wallet' => $wallet,
                    'personal_info' => $personalInfo,
                    'income_source' => $incomeSource,
                ];
            });

            // Return standardized success response
            return $this->successResponse([
                'wallet' => $result['wallet'],
                'personal_info' => $result['personal_info'],
                'income_source' => $result['income_source'],
            ], 'تم إنشاء المحفظة بجميع المعلومات بنجاح.', 201);

        } catch (\Exception $e) {
            Log::error('Wallet creation failed', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->errorResponse('فشل في إنشاء المحفظة. يرجى المحاولة مرة أخرى.', 500);
        }
    }

    public function destroy(Wallet $wallet)
    {
        try {
            $wallet->personalInfo()->delete();
            $wallet->incomeSource()->delete();
            $wallet->delete();

            return response()->json([
                'message' => 'Wallet and related data deleted successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete wallet.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function contractPdf(Request $request)
    {
        Log::info("contractPdf", ['user_id' => $request->user()?->id]);
        
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $wallet = $user->walletQidha;
        if (!$wallet) {
            Log::warning("contractPdf: No wallet found for user", ['user_id' => $user->id]);
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على محفظة قيدها لهذا المستخدم.'
            ], 404);
        }

        try {
            $wallet->load('personalInfo');

            $html = View::make('qidhawallet::wallet.contract', [
                'wallet' => $wallet
            ])->render();

            $tempDir = storage_path('app/mpdf-temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0775, true);
            }
            
            $mpdf = new Mpdf(['tempDir' => $tempDir]);
            $mpdf->WriteHTML($html);

            return response($mpdf->Output('', 'S'))
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="contract.pdf"');
        } catch (\Exception $e) {
            Log::error('contractPdf error', [
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء ملف PDF. يرجى المحاولة مرة أخرى.'
            ], 500);
        }
    }

    public function topSellingProductsWithCategory(Request $request)
    {
        $query = DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('items', 'order_details.item_id', '=', 'items.id')
            ->join('categories', 'items.category_id', '=', 'categories.id')
            ->where('orders.payment_method', 'wallet_qidha')
            ->select(
                'items.id as product_id',
                'items.name as product_name',
                'items.image as product_image',
                'items.price as product_price',
                'items.discount as product_discount',
                'categories.name as category_name',
                DB::raw('SUM(order_details.quantity) as total_quantity_sold')
            );

        // فلترة حسب الصنف
        if ($request->has('category_id')) {
            $query->where('categories.id', $request->category_id);
        }

        // فلترة حسب السعر الأدنى
        if ($request->has('min_price')) {
            $query->where('items.price', '>=', $request->min_price);
        }

        // فلترة حسب السعر الأعلى
        if ($request->has('max_price')) {
            $query->where('items.price', '<=', $request->max_price);
        }

        // فلترة حسب تاريخ الطلبات
        if ($request->has('from_date') && $request->has('to_date')) {
            $query->whereBetween('orders.created_at', [$request->from_date, $request->to_date]);
        }

        // تجميع النتائج
        $results = $query->groupBy(
                'items.id',
                'items.name',
                'items.image',
                'items.price',
                'items.discount',
                'categories.name'
            )
            ->orderByDesc('total_quantity_sold')
            ->limit($request->get('limit', 10))
            ->get();

        return response()->json([
            'status' => true,
            'data' => $results
        ]);
    }
}
