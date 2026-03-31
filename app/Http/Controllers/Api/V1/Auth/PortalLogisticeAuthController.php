<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\CentralLogics\Helpers;
use App\Models\PortalLogistice;
use App\Models\PortalLogisticeUser;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;  // Aziz: needed for unique validation with conditions 🎯
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\PortalLogisticeNafathRequest;
use App\Models\PortalLogisticeContractSettings;
use Mpdf\Mpdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\Admin;
use Laravel\Passport\Token;

class PortalLogisticeAuthController extends Controller
{
    public function register(Request $request)
    {
        Log::info("Registering");
        $validator = $this->getValidator($request);
        if ($validator->fails()) {
            return response()->json([
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }

        try {
            // Aziz: TESTING BYPASS - allow national_id 19112002 to skip Nafath verification 🧪
            // TODO: Remove this bypass before production deployment!
            $TESTING_BYPASS_NATIONAL_ID = '19112002';
            $bypassNafath = ($request->national_id === $TESTING_BYPASS_NATIONAL_ID);
            
            // Aziz: check if Nafath is approved and fetch name fields if user didn't provide them 🔄
            $nafath = null;
            if (!$bypassNafath) {
                // Aziz: CRITICAL - filter by contract_type to get the correct Nafath request 🔐
                $nafathQuery = PortalLogisticeNafathRequest::where('national_id', $request->national_id)
                    ->where('status', 'approved');
                
                // Aziz: if contract_type is provided, match it exactly - prevents using wrong Nafath 🔗
                if ($request->has('contract_type') && $request->contract_type) {
                    $nafathQuery->where('contract_type', $request->contract_type);
                }
                
                $nafath = $nafathQuery->latest()->first();
                
                // Aziz: CRITICAL FIX - ensure Nafath is approved before creating contract 🛡️
                // If no approved Nafath found, return error (user must confirm in app first)
                if (!$nafath) {
                    Log::warning('PortalLogistice: No approved Nafath request found', [
                        'national_id' => $request->national_id,
                        'contract_type' => $request->contract_type ?? 'unknown',
                    ]);
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'يجب تأكيد الهوية عبر نافذ أولاً. يرجى التحقق من حالة الطلب في التطبيق.',
                        'message_en' => 'Identity verification via Nafath must be completed first. Please check the request status in the app.',
                        'errors' => [
                            ['code' => 'nafath_not_approved', 'message' => 'Nafath verification not completed']
                        ]
                    ], 422);
                }
                
                // Aziz: CRITICAL FIX - prevent duplicate contracts from same Nafath request 🛡️
                // Only prevent if a contract was actually created, not just if signed_file_path exists
                // (signed_file_path might exist from a failed contract creation attempt)
                if ($nafath->signed_file_path) {
                    // Check if contract already exists for this national_id + contract_type (created in last 10 minutes)
                    $recentContract = PortalLogistice::where('national_id', $request->national_id)
                        ->where('contract_type', $request->contract_type)
                        ->where('created_at', '>=', now()->subMinutes(10))
                        ->first();
                    
                    if ($recentContract) {
                        Log::warning('PortalLogistice: Attempted duplicate registration', [
                            'national_id' => $request->national_id,
                            'contract_type' => $request->contract_type ?? 'unknown',
                            'request_id' => $nafath->request_id,
                            'existing_contract_id' => $recentContract->id,
                        ]);
                        
                        return response()->json([
                            'success' => false,
                            'message' => 'تم إنشاء عقد بالفعل لهذا الطلب. يرجى التحقق من حالة العقد.',
                            'errors' => [
                                ['code' => 'duplicate_contract', 'message' => 'Contract already exists for this Nafath request']
                            ],
                            'existing_contract' => [
                                'tracking_id' => $recentContract->id,
                                'contract_type' => $recentContract->contract_type,
                                'created_at' => $recentContract->created_at->format('Y-m-d H:i:s'),
                            ]
                        ], 409); // 409 Conflict
                    }
                    
                    // Aziz: If signed_file_path exists but no contract was created, allow creation
                    // This handles cases where signing succeeded but contract creation failed
                    Log::info('PortalLogistice: Nafath has signed_file_path but no contract exists, allowing creation', [
                        'national_id' => $request->national_id,
                        'contract_type' => $request->contract_type ?? 'unknown',
                        'request_id' => $nafath->request_id,
                    ]);
                }
            } else {
                Log::warning('PortalLogistice: Nafath bypass active for testing', [
                    'national_id' => $request->national_id,
                    'bypass_reason' => 'TESTING_BYPASS'
                ]);
            }

            // Aziz: if names not provided but Nafath is approved, use Nafath names - auto-fill magic ✨
            if (!$request->has('first_name') && $nafath) {
                $request->merge([
                    'first_name' => $nafath->first_name_ar,
                    'father_name' => $nafath->middle_name_ar, // Aziz: middle name = father's name
                    'grandfather_name' => $nafath->third_name_ar, // Aziz: third name = grandfather's name
                    'family_name' => $nafath->last_name_ar,
                ]);
            }

            // Check if user account exists in portal_logistice_users table
            $userAccount = PortalLogisticeUser::where('national_id', $request->national_id)->first();

            // If user doesn't exist, create account in portal_logistice_users
            if (!$userAccount) {
                // If required fields are missing for new account, return error
                if (!$request->has('birth_date') || !$request->birth_date) {
                    return response()->json([
                        'success' => false,
                        'message' => 'بيانات المستخدم مطلوبة لإنشاء حساب جديد',
                        'errors' => [
                            ['code' => 'birth_date', 'message' => 'تاريخ الميلاد مطلوب لإنشاء حساب جديد']
                        ]
                    ], 422);
                }
                
                Log::info('Creating user account in portal_logistice_users');
                $userAccount = PortalLogisticeUser::create([
                    'national_id' => $request->national_id,
                    'first_name' => $request->first_name ?? $nafath->first_name_ar ?? null,
                    'family_name' => $request->family_name ?? $nafath->last_name_ar ?? null,
                    'father_name' => $request->father_name ?? $nafath->middle_name_ar ?? null,
                    'grandfather_name' => $request->grandfather_name ?? $nafath->third_name_ar ?? null,
                    'birth_date' => $request->birth_date,
                    'region' => $request->region ?? 'السعودية',
                    'national_address_email' => $request->national_address_email ?? $request->email ?? '',
                    'bank_name' => $request->bank_name ?? '',
                    'iban' => $request->iban ?? '',
                    'email' => $request->email ?? '',
                    'phone' => $request->phone ?? '',
                    'password' => Hash::make($request->password ?? Str::random(12)), // Generate password if not provided
                    'is_active' => true,
                ]);
            } else {
                // Update user account with latest info (in case data changed)
                $userAccount->update([
                    'first_name' => $request->first_name ?? $userAccount->first_name,
                    'family_name' => $request->family_name ?? $userAccount->family_name,
                    'father_name' => $request->father_name ?? $userAccount->father_name,
                    'grandfather_name' => $request->grandfather_name ?? $userAccount->grandfather_name,
                    'birth_date' => $request->birth_date ?? $userAccount->birth_date,
                    'region' => $request->region ?? $userAccount->region,
                    'national_address_email' => $request->national_address_email ?? $userAccount->national_address_email,
                    'bank_name' => $request->bank_name ?? $userAccount->bank_name,
                    'iban' => $request->iban ?? $userAccount->iban,
                    'email' => $request->email ?? $userAccount->email,
                    'phone' => $request->phone ?? $userAccount->phone,
                ]);
            }

            // Aziz: CRITICAL - prevent creating rental contract without selling contract first 🔗
            if ($request->contract_type === 'rental') {
                // Check if there's an unlinked selling contract for this user
                $unlinkedSelling = PortalLogistice::where('user_id', $userAccount->id)
                    ->where('contract_type', 'selling')
                    ->whereNull('linked_rental_contract_id') // Not already linked
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if (!$unlinkedSelling) {
                    Log::warning('PortalLogistice: Attempted to create rental without selling contract', [
                        'national_id' => $request->national_id,
                        'user_id' => $userAccount->id,
                    ]);
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'يجب إنشاء عقد البيع أولاً قبل إنشاء عقد الإيجار',
                        'message_en' => 'Selling contract must be created first before rental contract',
                        'errors' => [
                            ['code' => 'selling_required_first', 'message' => 'Cannot create rental contract without selling contract']
                        ]
                    ], 422);
                }
            }

            // Check contract limit if max_contracts_allowed is set
            if ($userAccount->max_contracts_allowed !== null) {
                $currentContractCount = PortalLogistice::where('user_id', $userAccount->id)->count();
                
                if ($currentContractCount >= $userAccount->max_contracts_allowed) {
                    return response()->json([
                        'success' => false,
                        'message' => 'تم الوصول إلى الحد الأقصى لعدد العقود المسموح بها',
                        'errors' => [
                            ['code' => 'contract_limit_reached', 'message' => "Maximum contracts limit ({$userAccount->max_contracts_allowed}) reached"]
                        ]
                    ], 422);
                }
            }

            // Final duplicate check right before signing (prevents race conditions)
            // Check if contract was just created in the last 30 seconds (catches concurrent requests)
            if ($request->has('contract_type') && $request->contract_type) {
                $recentContract = PortalLogistice::where('user_id', $userAccount->id)
                    ->where('contract_type', $request->contract_type)
                    ->where('created_at', '>=', now()->subSeconds(30))
                    ->first();
                
                if ($recentContract) {
                    Log::warning('PortalLogistice: Duplicate registration prevented (race condition)', [
                        'national_id' => $request->national_id,
                        'contract_type' => $request->contract_type,
                        'existing_contract_id' => $recentContract->id,
                        'created_at' => $recentContract->created_at->format('Y-m-d H:i:s'),
                    ]);
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'تم إنشاء عقد بالفعل. يرجى التحقق من حالة العقد.',
                        'errors' => [
                            ['code' => 'duplicate_contract', 'message' => 'Contract was just created']
                        ],
                        'existing_contract' => [
                            'tracking_id' => $recentContract->id,
                            'contract_type' => $recentContract->contract_type,
                            'created_at' => $recentContract->created_at->format('Y-m-d H:i:s'),
                        ]
                    ], 409); // 409 Conflict
                }
            }
            
            // Get contract settings to use configured prices BEFORE signing (PDF needs correct amount)
            $contractSettings = \App\Models\PortalLogisticeContractSettings::getSettings();
            $contractAmount = $request->contract_type === 'selling' 
                ? $contractSettings->selling_price 
                : $contractSettings->rental_price;
            
            // Update request with correct amount from settings (for PDF generation)
            $requestData = $request->all();
            $requestData['amount'] = $contractAmount;
            
            // Aziz: sign contract FIRST, then save contract record with the signed PDF path 🎯
            $signedPath = $this->sign($requestData);
            if (!is_string($signedPath)) return $signedPath; // Return error if signing failed
            
            // Check again after signing (another request might have signed it)
            if ($request->has('contract_type') && $request->contract_type) {
                $recentContract = PortalLogistice::where('user_id', $userAccount->id)
                    ->where('contract_type', $request->contract_type)
                    ->where('created_at', '>=', now()->subSeconds(30))
                    ->first();
                
                if ($recentContract) {
                    Log::warning('PortalLogistice: Duplicate registration prevented (after signing)', [
                        'national_id' => $request->national_id,
                        'contract_type' => $request->contract_type,
                        'existing_contract_id' => $recentContract->id,
                    ]);
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'تم إنشاء عقد بالفعل. يرجى التحقق من حالة العقد.',
                        'errors' => [
                            ['code' => 'duplicate_contract', 'message' => 'Contract was just created']
                        ],
                        'existing_contract' => [
                            'tracking_id' => $recentContract->id,
                            'contract_type' => $recentContract->contract_type,
                            'created_at' => $recentContract->created_at->format('Y-m-d H:i:s'),
                        ]
                    ], 409); // 409 Conflict
                }
            }
            
            // Create CONTRACT record in portal_logistices (contracts table)
            Log::info('Creating contract record in portal_logistices', [
                'contract_type' => $request->contract_type,
                'amount' => $contractAmount,
                'from_settings' => true,
            ]);
            $contract = PortalLogistice::create([
                'user_id' => $userAccount->id, // Foreign key to portal_logistice_users
                'national_id' => $request->national_id, // Denormalized for quick lookups
                'contract_type' => $request->contract_type, // 'selling' or 'rental'
                'amount' => $contractAmount, // Use price from settings, not from request
                'signed_contract_path' => $signedPath,
                'status' => null, // pending by default
            ]);
            
            // Link contracts - if selling, find unlinked rental; if rental, find unlinked selling
            $linkedContract = null;
            if ($request->contract_type === 'selling') {
                // Find most recent unlinked rental contract for this user via user_id
                $unlinkedRental = PortalLogistice::where('user_id', $userAccount->id)
                    ->where('contract_type', 'rental')
                    ->whereNull('linked_selling_contract_id') // Not already linked
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($unlinkedRental) {
                    // Link selling to rental and vice versa
                    $contract->update(['linked_rental_contract_id' => $unlinkedRental->id]);
                    $unlinkedRental->update(['linked_selling_contract_id' => $contract->id]);
                    $linkedContract = $unlinkedRental;
                    Log::info("Linked selling contract {$contract->id} to rental contract {$unlinkedRental->id}");
                }
            } elseif ($request->contract_type === 'rental') {
                // Aziz: CRITICAL - rental should always link to selling (we validated it exists above) 🔗
                // Find most recent unlinked selling contract for this user via user_id
                $unlinkedSelling = PortalLogistice::where('user_id', $userAccount->id)
                    ->where('contract_type', 'selling')
                    ->whereNull('linked_rental_contract_id') // Not already linked
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($unlinkedSelling) {
                    // Link rental to selling and vice versa
                    $contract->update(['linked_selling_contract_id' => $unlinkedSelling->id]);
                    $unlinkedSelling->update(['linked_rental_contract_id' => $contract->id]);
                    $linkedContract = $unlinkedSelling;
                    Log::info("Linked rental contract {$contract->id} to selling contract {$unlinkedSelling->id}");
                } else {
                    // Aziz: This should never happen due to validation above, but log it if it does 🚨
                    Log::error('PortalLogistice: Rental contract created but no unlinked selling found', [
                        'contract_id' => $contract->id,
                        'national_id' => $request->national_id,
                        'user_id' => $userAccount->id,
                    ]);
                }
            }
            
            $responseData = [
                'tracking_id' => $contract->id,
                'national_id' => $contract->national_id,
                'contract_type' => $contract->contract_type,
                'status' => $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied'),
                'contract_download_url' => url('/api/v1/portallogistice/download-contract/' . $contract->id . '?national_id=' . $contract->national_id),
                'signed_contract_available' => $contract->signed_contract_path ? true : false,
                'application_date' => $contract->created_at->format('Y-m-d'),
            ];
            
            // Aziz: include linked contract info if found 🔗
            if ($linkedContract) {
                $responseData['linked_contract'] = [
                    'tracking_id' => $linkedContract->id,
                    'contract_type' => $linkedContract->contract_type,
                    'status' => $linkedContract->status === null ? 'pending' : ($linkedContract->status == 1 ? 'approved' : 'denied'),
                    'contract_download_url' => url('/api/v1/portallogistice/download-contract/' . $linkedContract->id . '?national_id=' . $linkedContract->national_id),
                    'signed_contract_available' => $linkedContract->signed_contract_path ? true : false,
                ];
            }
            
            return response()->json([
                'success' => true,
                'message' => 'تم التسجيل بنجاح! Registration successful!',
                'data' => $responseData
            ], 201);
        } catch (\Exception $e) {
            Log::error('Portal Logistice Registration Error: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء التسجيل. يرجى المحاولة مرة أخرى.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Check application status by tracking ID and national ID
     * Aziz: yo user can peep their application status by dropping their ID + national ID - security stonks 📊
     */
    public function checkApplicationStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tracking_id' => 'required|integer',
            'national_id' => 'required|string|min:10',
        ], [
            'tracking_id.required' => 'رقم التتبع مطلوب',
            'tracking_id.integer' => 'رقم التتبع يجب أن يكون رقماً',
            'national_id.required' => 'رقم الهوية الوطنية مطلوب',
            'national_id.min' => 'رقم الهوية الوطنية يجب أن يكون 10 أرقام على الأقل',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }

        // Double verification - both ID and national_id must match for security
        // Get contract by tracking ID and national_id (national_id is denormalized for quick lookups)
        $application = PortalLogistice::where('id', $request->tracking_id)
            ->where('national_id', $request->national_id)
            ->with('user') // Eager load user relationship for user data
            ->first();

        if (!$application) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على الطلب. الرجاء التحقق من رقم التتبع ورقم الهوية الوطنية.',
            ], 404);
        }

        $user = $application->user; // Get user from relationship
        $statusText = $application->status === null ? 'pending' : ($application->status == 1 ? 'approved' : 'denied');
        $statusTextAr = $application->status === null ? 'قيد المراجعة' : ($application->status == 1 ? 'مقبول' : 'مرفوض');

        return response()->json([
            'success' => true,
            'data' => [
                'tracking_id' => $application->id,
                'national_id' => $application->national_id ?? ($user ? $user->national_id : null),
                'contract_type' => $application->contract_type,
                'status' => $statusText,
                'status_ar' => $statusTextAr,
                'applicant_name' => $user ? $user->full_name : 'Unknown',
                'email' => $user ? $user->email : null,
                'phone' => $user ? $user->phone : null,
                'amount' => $application->amount,
                'region' => $user ? $user->region : null,
                'application_date' => $application->created_at->format('Y-m-d H:i:s'),
                'contract_signed' => $application->signed_contract_path ? true : false,
                'contract_download_url' => $application->signed_contract_path 
                    ? url('/api/v1/portallogistice/download-contract/' . $application->id . '?national_id=' . ($application->national_id ?? ($user ? $user->national_id : '')))
                    : null,
            ]
        ], 200);
    }

    /**
     * Download signed contract by tracking ID and national ID
     * Aziz: users can yoink their signed contract - but only if IDs match tho, no freeloaders 📄
     */
    public function downloadContract(Request $request, $id)
    {
        $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
            'id' => 'required|integer',
            'national_id' => 'required|string|min:10',
        ], [
            'id.required' => 'رقم التتبع مطلوب',
            'id.integer' => 'رقم التتبع يجب أن يكون رقماً',
            'national_id.required' => 'رقم الهوية الوطنية مطلوب',
            'national_id.min' => 'رقم الهوية الوطنية يجب أن يكون 10 أرقام على الأقل',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }

        // Verify that both tracking ID and national ID match - security check
        // Get contract by ID and national_id (national_id is denormalized for quick lookups)
        $application = PortalLogistice::where('id', $id)
            ->where('national_id', $request->national_id)
            ->first();

        if (!$application) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على الطلب. الرجاء التحقق من رقم التتبع ورقم الهوية الوطنية.',
            ], 404);
        }

        // Aziz: get signed contract path directly from the application record - each contract has its own PDF now 📝
        if (!$application->signed_contract_path) {
            return response()->json([
                'success' => false,
                'message' => 'العقد الموقع غير متاح بعد.',
            ], 404);
        }

        $filePath = storage_path('app/public/' . $application->signed_contract_path);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'ملف العقد غير موجود على الخادم.',
            ], 404);
        }

        // Aziz: Validate PDF file - check size and magic bytes 🔥
        try {
            $fileSize = filesize($filePath);
            if ($fileSize < 1024) { // PDFs should be at least 1KB
                Log::error('PortalLogistice: Corrupted PDF file detected', [
                    'contract_id' => $id,
                    'file_path' => $application->signed_contract_path,
                    'file_size' => $fileSize,
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'ملف العقد تالف. يرجى التواصل مع الدعم الفني.',
                ], 500);
            }

            // Check PDF magic bytes (%PDF) - read first 1024 bytes to handle BOM/headers
            $fileHandle = fopen($filePath, 'rb');
            if (!$fileHandle) {
                Log::error('PortalLogistice: Cannot open file for reading', [
                    'contract_id' => $id,
                    'file_path' => $application->signed_contract_path,
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'ملف العقد تالف. يرجى التواصل مع الدعم الفني.',
                ], 500);
            }

            $header = fread($fileHandle, min(1024, $fileSize));
            fclose($fileHandle);
            
            // Search for PDF magic bytes in the header (handles BOM/whitespace before %PDF)
            if (strpos($header, '%PDF') === false) {
                Log::error('PortalLogistice: Invalid PDF file (missing magic bytes)', [
                    'contract_id' => $id,
                    'file_path' => $application->signed_contract_path,
                    'file_size' => $fileSize,
                    'header_hex' => bin2hex(substr($header, 0, 20)),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'ملف العقد تالف. يرجى التواصل مع الدعم الفني.',
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('PortalLogistice: Error validating PDF file', [
                'contract_id' => $id,
                'file_path' => $application->signed_contract_path,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'ملف العقد تالف. يرجى التواصل مع الدعم الفني.',
            ], 500);
        }

        // Aziz: serving that PDF hot and fresh 🔥
        $contractTypeAr = $application->contract_type === 'rental' ? 'ايجار' : 'بيع';
        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="contract_' . $contractTypeAr . '_' . $id . '.pdf"',
        ]);
    }

    /**
     * بدء التحقق من الهوية باستخدام نافذ.
     * Aziz: removed unique validation - users can create unlimited Nafath requests and contracts per national_id 🔓
     */
    public function initiate(Request $request)
    {
        // Aziz: only validate format - no uniqueness check, users can create unlimited requests 📄
        try {
            $request->validate([
                'national_id' => [
                    'required',
                    'string',
                    'min:10',
                ],
                'contract_type' => 'nullable|in:selling,rental',
                // Contract data fields (optional during initiate, will be used to create contract in callback)
                'amount' => 'nullable|numeric|min:1',
                'birth_date' => 'nullable|date',
                'region' => 'nullable|string',
                'national_address_email' => 'nullable|string',
                'bank_name' => 'nullable|string',
                'iban' => 'nullable|string',
                'phone' => 'nullable|string',
                'email' => 'nullable|email',
            ], [
                'national_id.required' => translate('messages.national_id_required'),
                'national_id.string'   => translate('messages.national_id_string'),
                'national_id.min'      => translate('messages.national_id_min'),
                'contract_type.in'     => 'نوع العقد غير صحيح',
                'amount.numeric' => 'المبلغ يجب أن يكون رقماً',
                'amount.min' => 'المبلغ يجب أن يكون على الأقل 1 ريال',
                'birth_date.date' => 'تاريخ الميلاد غير صحيح',
                'email.email' => 'البريد الإلكتروني غير صحيح',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Aziz: log validation errors for debugging - sometimes frontend sends weird data 🐛
            Log::warning('PortalLogistice Nafath Initiate: Validation failed', [
                'errors' => $e->errors(),
                'input' => $request->all(),
            ]);
            throw $e; // Re-throw to return proper 422 response
        }

        $nationalId = $request->national_id;
        $contractType = $request->contract_type ?? null;
        
        // Aziz: check for existing request - filter by contract_type if provided 🔍
        $existingQuery = PortalLogisticeNafathRequest::where('national_id', $nationalId);
        
        // Aziz: filter by contract_type if provided, or include NULL for backward compatibility 🔗
        if ($contractType) {
            $existingQuery->where(function($q) use ($contractType) {
                $q->where('contract_type', $contractType)
                  ->orWhereNull('contract_type'); // Include old records without contract_type
            });
        }
        
        $existing = $existingQuery->latest()->first();
            
        if ($existing) {
            // Aziz: if request is still pending, return the existing request with stored code 🔄
            if ($existing->status === 'pending') {
                Log::info('PortalLogistice Nafath: Existing pending request found', [
                    'national_id' => $nationalId,
                    'contract_type' => $contractType,
                    'existing_request_id' => $existing->request_id,
                    'nafath_code' => $existing->nafath_code,
                ]);
                
                // Aziz: return format that frontend expects - use stored 2-digit code 📱
                $code = $existing->nafath_code ?? $existing->request_id; // Fallback to request_id if code not stored
                
                return response()->json([
                    'status' => 'sent',
                    'request_id' => $existing->request_id,
                    'code' => $code, // Aziz: 2-digit verification code
                    'message' => 'يوجد طلب قيد المعالجة بالفعل. يرجى الانتظار أو التحقق من الحالة.',
                    'external_response' => [
                        [
                            'error' => 'Success',
                            'random' => $code, // Aziz: frontend expects this in external_response[0].random
                            'message' => 'Request already pending'
                        ]
                    ]
                ], 200);
            }
            
            // Aziz: if request is NOT pending (approved/failed), allow creating new request ✅
            Log::info('PortalLogistice Nafath: Existing request is not pending, creating new one', [
                'national_id' => $nationalId,
                'contract_type' => $contractType,
                'existing_request_id' => $existing->request_id,
                'existing_status' => $existing->status,
            ]);
        }

        $requestId = Str::uuid();
        $webhookUrl = 'https://shellafood.com/api/v1/portallogistice/nafath/callback';

        // Aziz: Portal Logistics gets its own Sadq credentials - no sharing is caring here 🔑
        // Aziz: Add timeout to prevent hanging - initiation should be quick ⏱️
        $response = Http::timeout(15)
            ->connectTimeout(5)
            ->withOptions(['verify' => false])
            ->withHeaders([
                'thumbPrint' => config('nafath.portal_logistics_thumb_print'),
                'accountId' => config('nafath.portal_logistics_account_id'),
                'Content-Type' => 'application/json',
            ])->post(config('nafath.base_url') . '/Authentication/Authority/IntegrationNafathAuth', [
                'nationalIds' => [$nationalId],
                'requestId' => $requestId,
                'accountId' => config('nafath.portal_logistics_account_id'),
                'webHookUrl' => $webhookUrl
            ]);

        // Aziz: log the raw response for debugging - sometimes Nafath API is cryptic 🕵️
        Log::info('PortalLogistice Nafath Initiate Response', [
            'national_id' => $nationalId,
            'request_id' => $requestId,
            'status_code' => $response->status(),
            'response_body' => $response->body(),
            'response_json' => $response->json(),
        ]);

        $external = $response->json();

        // Aziz: handle case where response is not an array or empty - API might be down or malformed response 🚨
        if (!is_array($external) || empty($external)) {
            Log::error('PortalLogistice Nafath: Invalid response format', [
                'national_id' => $nationalId,
                'request_id' => $requestId,
                'response_status' => $response->status(),
                'response_body' => $response->body(),
            ]);
            
            // Aziz: Invalid API response is a service error, not validation error 🔥
            return response()->json([
                'status' => 'error',
                'request_id' => $requestId,
                'message' => 'خطأ في الاتصال بخدمة نافذ. يرجى المحاولة مرة أخرى.',
                'code' => 'API_ERROR',
                'external_response' => $external,
            ], 500);
        }

        // Aziz: check if Nafath API returned an error - they're not always consistent with error format 😅
        if (isset($external[0]['error']) && $external[0]['error'] !== "Success") {
            $errorMessage = $external[0]['message'] ?? $external[0]['error'] ?? 'فشل في التحقق من الهوية';
            $errorCode = $external[0]['code'] ?? $external[0]['error'] ?? null;
            
            // Aziz: handle "Active Trx" error specifically - check for existing pending request in our DB 🔍
            if (stripos($errorMessage, 'Active Trx') !== false || stripos($errorMessage, 'active') !== false || stripos($errorMessage, 'There Is Active Trx') !== false) {
                // Aziz: First check for pending requests matching contract_type if provided
                $existingPendingQuery = PortalLogisticeNafathRequest::where('national_id', $nationalId)
                    ->where('status', 'pending');
                
                if ($contractType) {
                    $existingPendingQuery->where(function($q) use ($contractType) {
                        $q->where('contract_type', $contractType)
                          ->orWhereNull('contract_type');
                    });
                }
                
                $existingPending = $existingPendingQuery->latest()->first();
                    
                if ($existingPending) {
                    Log::info('PortalLogistice Nafath: Active transaction error - returning existing pending request', [
                        'national_id' => $nationalId,
                        'contract_type' => $contractType,
                        'existing_request_id' => $existingPending->request_id,
                    ]);
                    
                    return response()->json([
                        'status' => 'sent',
                        'request_id' => $existingPending->request_id,
                        'code' => $existingPending->nafath_code ?? $existingPending->request_id,
                        'message' => 'يوجد طلب قيد المعالجة بالفعل. يرجى الانتظار أو التحقق من الحالة.',
                        'error_code' => 'ACTIVE_TRX',
                        'external_response' => [
                            [
                                'error' => 'Success',
                                'random' => $existingPending->nafath_code ?? $existingPending->request_id,
                                'message' => 'Using existing pending request'
                            ]
                        ],
                    ], 200);
                }
                
                // Aziz: If no pending request found, check for any recent request (maybe Nafath still thinks it's active)
                $anyRecentQuery = PortalLogisticeNafathRequest::where('national_id', $nationalId)
                    ->where('created_at', '>=', now()->subHours(24)); // Check last 24 hours
                
                if ($contractType) {
                    $anyRecentQuery->where(function($q) use ($contractType) {
                        $q->where('contract_type', $contractType)
                          ->orWhereNull('contract_type');
                    });
                }
                
                $anyRecent = $anyRecentQuery->latest()->first();
                
                if ($anyRecent) {
                    // Aziz: If the last request failed, allow creating a new one instead of blocking 🔄
                    if (strtolower($anyRecent->status ?? '') === 'failed') {
                        Log::info('PortalLogistice Nafath: Active transaction error - last request failed, allowing new initiation', [
                            'national_id' => $nationalId,
                            'contract_type' => $contractType,
                            'failed_request_id' => $anyRecent->request_id,
                            'failed_status' => $anyRecent->status,
                        ]);
                        
                        // Aziz: Continue with new request creation - don't return error for failed requests ✅
                        // The code will continue below to create a new request
                    } else {
                        // Aziz: If recent request is not failed (approved/pending/other), return error
                        Log::info('PortalLogistice Nafath: Active transaction error - found recent request (not pending, not failed)', [
                            'national_id' => $nationalId,
                            'contract_type' => $contractType,
                            'recent_request_id' => $anyRecent->request_id,
                            'recent_status' => $anyRecent->status,
                        ]);
                        
                        // Aziz: Return helpful message - user should check status or wait
                        return response()->json([
                            'status' => 'error',
                            'request_id' => $anyRecent->request_id,
                            'message' => 'يوجد معاملة نشطة في نظام نافذ. يرجى التحقق من حالة الطلب السابق أو الانتظار قليلاً قبل المحاولة مرة أخرى.',
                            'code' => 'ACTIVE_TRX',
                            'existing_request_id' => $anyRecent->request_id,
                            'existing_status' => $anyRecent->status,
                            'external_response' => $external,
                        ], 422);
                    }
                }
                
                // Aziz: No request found in our DB but Nafath says there's an active transaction
                // This could mean transaction exists in Nafath but not in our DB, or it's from another system
                Log::warning('PortalLogistice Nafath: Active transaction error but no request found in our database', [
                    'national_id' => $nationalId,
                    'contract_type' => $contractType,
                    'nafath_trans_id' => $external[0]['transId'] ?? null,
                ]);
                
                // Aziz: Return helpful error message instead of raw Nafath error
                return response()->json([
                    'status' => 'error',
                    'request_id' => $requestId,
                    'message' => 'يوجد معاملة نشطة في نظام نافذ. يرجى الانتظار قليلاً أو التحقق من حالة الطلب السابق.',
                    'code' => 'ACTIVE_TRX',
                    'external_response' => $external,
                ], 422);
            }
            
            Log::warning('PortalLogistice Nafath: API returned error', [
                'national_id' => $nationalId,
                'request_id' => $requestId,
                'error' => $external[0]['error'],
                'message' => $errorMessage,
                'code' => $errorCode,
                'full_response' => $external,
            ]);
            
            // Aziz: Service errors (like IssueWithNafathService) should be 500, not 422 🔥
            // 422 is for validation errors, 500 is for service failures
            $isServiceError = stripos($errorCode, '500') !== false || 
                             stripos($errorMessage, 'service') !== false ||
                             stripos($errorMessage, 'IssueWithNafathService') !== false ||
                             (isset($external[0]['status']) && stripos($external[0]['status'], '500') !== false);
            
            // Aziz: If service error, check for existing pending request - better UX than failing 🔄
            if ($isServiceError) {
                $existingPendingQuery = PortalLogisticeNafathRequest::where('national_id', $nationalId)
                    ->where('status', 'pending');
                
                // Aziz: Match by contract_type if provided
                if ($contractType) {
                    $existingPendingQuery->where(function($q) use ($contractType) {
                        $q->where('contract_type', $contractType)
                          ->orWhereNull('contract_type');
                    });
                }
                
                $existingPending = $existingPendingQuery->latest()->first();
                
                if ($existingPending) {
                    Log::info('PortalLogistice Nafath: Service error but found existing pending request', [
                        'national_id' => $nationalId,
                        'contract_type' => $contractType,
                        'existing_request_id' => $existingPending->request_id,
                    ]);
                    
                    // Aziz: Return existing pending request instead of failing - user can continue with it 🔄
                    return response()->json([
                        'status' => 'sent',
                        'request_id' => $existingPending->request_id,
                        'code' => $existingPending->nafath_code,
                        'message' => 'يوجد طلب قيد المعالجة بالفعل. يرجى التحقق من حالة الطلب.',
                        'external_response' => [
                            [
                                'error' => 'Success',
                                'random' => $existingPending->nafath_code,
                                'message' => 'Using existing pending request'
                            ]
                        ]
                    ], 200);
                }
            }
            
            $statusCode = $isServiceError ? 500 : 422;
            
            Log::info('PortalLogistice Nafath: Returning error response', [
                'is_service_error' => $isServiceError,
                'status_code' => $statusCode,
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
            ]);
            
            return response()->json([
                'status' => 'error',
                'request_id' => $requestId,
                'message' => $errorMessage,
                'code' => $errorCode,
                'external_response' => $external,
            ], $statusCode);
        }

        // Aziz: extract 2-digit code from Nafath API response 📱
        $nafathCode = $external[0]['random'] ?? null; // This is the 2-digit verification code

        // Aziz: Convert UUID object to string for database storage 🔧
        $requestIdString = (string) $requestId;

        try {
            // Aziz: Store only Nafath-related fields during initiate - contract data comes later 📝
            PortalLogisticeNafathRequest::create([
                'national_id' => $nationalId,
                'request_id' => $requestIdString, // Aziz: ensure it's a string, not UUID object
                'nafath_code' => $nafathCode, // Aziz: store the 2-digit code so we can return it later 🔐
                'contract_type' => $request->contract_type, // Aziz: save contract_type so we can match it later 🔗
                'status' => 'pending',
            ]);
            
            Log::info('PortalLogistice Nafath: Request saved to database', [
                'national_id' => $nationalId,
                'request_id' => $requestIdString,
                'contract_type' => $request->contract_type,
                'nafath_code' => $nafathCode,
            ]);
        } catch (\Exception $e) {
            Log::error('PortalLogistice Nafath: Failed to save request to database', [
                'national_id' => $nationalId,
                'request_id' => $requestIdString,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Aziz: Still return success to user, but log the error for debugging 🔍
            // The request was sent to Nafath successfully, just DB save failed
        }

        return response()->json([
            'status' => 'sent',
            'request_id' => $requestIdString, // Aziz: return string version
            'code' => $nafathCode, // Aziz: 2-digit verification code from Nafath
            'external_response' => $external // Aziz: keep full response for backward compatibility
        ]);
    }

    /**
     * التحقق من حالة المصادقة عبر نافذ.
     * Aziz: now supports contract_type filter - each contract needs separate Nafath 🔐
     */
    public function checkStatus(Request $request)
    {
        $query = PortalLogisticeNafathRequest::where('national_id', $request->national_id);
        
        // Aziz: filter by contract_type if provided - separate Nafath per contract 🔐
        // CRITICAL: Prioritize records with matching contract_type, only fall back to NULL if no match exists
        if ($request->has('contract_type') && $request->contract_type) {
            // Aziz: First try to find a record with matching contract_type (most recent first)
            $nafath = $query->where('contract_type', $request->contract_type)
                ->latest()
                ->first();
            
            // Aziz: If no match found, fall back to old records without contract_type (backward compatibility)
            if (!$nafath) {
                $nafath = PortalLogisticeNafathRequest::where('national_id', $request->national_id)
                    ->whereNull('contract_type')
                    ->latest()
                    ->first();
            }
        } else {
            // Aziz: No contract_type filter - just get the latest
            $nafath = $query->latest()->first();
        }

        if (!$nafath) {
            return response()->json([
                'status' => 'not_found',
                'message' => translate('messages.national_id_exists'),
            ], 404);
        }

        // Aziz: ensure status is always a string - frontend expects "approved", "pending", or "failed" 🔧
        $status = $nafath->status ?? 'pending';
        if (!is_string($status)) {
            $status = (string) $status;
        }
        $status = strtolower(trim($status)); // Normalize to lowercase

        Log::info('PortalLogistice checkStatus response', [
            'national_id' => $request->national_id,
            'contract_type' => $request->contract_type ?? 'none',
            'request_id' => $nafath->request_id,
            'raw_status' => $nafath->status,
            'normalized_status' => $status,
        ]);

        return response()->json([
            'status' => $status, // Aziz: always return lowercase string
            'national_id' => $nafath->national_id,
            'request_id' => $nafath->request_id,
            'full_name_ar' => trim("{$nafath->first_name_ar} {$nafath->middle_name_ar} {$nafath->last_name_ar}"),
            'signed_file_url' => $nafath->signed_file_path ? asset('storage/' . $nafath->signed_file_path) : null,
        ]);
    }

    /**
     * Callback من خدمة نافذ بعد المصادقة.
     * Aziz: when Nafath approves, we get name fields and can auto-complete pending registrations 🎯
     */
    public function callback(Request $request)
    {
        $requestId = $request->input('requestId');
        $statusCode = (int) $request->input('Status');

        $nafath = PortalLogisticeNafathRequest::where('request_id', $requestId)->first();

        if (!$nafath) {
            return response()->json(['message' => 'Nafath request not found.'], 403);
        }

        if ($statusCode === 0) {
            $usersInfo = $request->input('usersInfo')[0] ?? [];

            // Aziz: save name fields from Nafath response - this is the source of truth 📝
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

            // Aziz: Get or create user account 🔄
            $userAccount = PortalLogisticeUser::where('national_id', $nafath->national_id)->first();
            
            if (!$userAccount) {
                // Create user account if it doesn't exist
                if ($nafath->birth_date) {
                    $userAccount = PortalLogisticeUser::create([
                        'national_id' => $nafath->national_id,
                        'first_name' => $nafath->first_name_ar ?? $usersInfo['FirstNameAr'] ?? null,
                        'family_name' => $nafath->last_name_ar ?? $usersInfo['LastNameAr'] ?? null,
                        'father_name' => $nafath->middle_name_ar ?? $usersInfo['MiddleNameAr'] ?? null,
                        'grandfather_name' => $nafath->third_name_ar ?? $usersInfo['ThirdNameAr'] ?? null,
                        'birth_date' => $nafath->birth_date,
                        'region' => $nafath->region ?? 'السعودية',
                        'national_address_email' => $nafath->national_address_email ?? $nafath->email ?? '',
                        'bank_name' => $nafath->bank_name ?? '',
                        'iban' => $nafath->iban ?? '',
                        'email' => $nafath->email ?? '',
                        'phone' => $nafath->phone ?? '',
                        'password' => Hash::make(Str::random(12)),
                        'is_active' => true,
                    ]);
                    
                    Log::info('PortalLogistice: Created user account from Nafath callback', [
                        'national_id' => $nafath->national_id,
                        'user_id' => $userAccount->id,
                    ]);
                }
            } else {
                // Update user account with Nafath names and contract data
                $updateData = [];
                if (!$userAccount->first_name || !$userAccount->family_name) {
                    $updateData['first_name'] = $nafath->first_name_ar ?? $usersInfo['FirstNameAr'] ?? $userAccount->first_name;
                    $updateData['father_name'] = $nafath->middle_name_ar ?? $usersInfo['MiddleNameAr'] ?? $userAccount->father_name;
                    $updateData['grandfather_name'] = $nafath->third_name_ar ?? $usersInfo['ThirdNameAr'] ?? $userAccount->grandfather_name;
                    $updateData['family_name'] = $nafath->last_name_ar ?? $usersInfo['LastNameAr'] ?? $userAccount->family_name;
                }
                
                // Update contract-related fields if provided
                if ($nafath->region) $updateData['region'] = $nafath->region;
                if ($nafath->national_address_email) $updateData['national_address_email'] = $nafath->national_address_email;
                if ($nafath->bank_name) $updateData['bank_name'] = $nafath->bank_name;
                if ($nafath->iban) $updateData['iban'] = $nafath->iban;
                if ($nafath->email) $updateData['email'] = $nafath->email;
                if ($nafath->phone) $updateData['phone'] = $nafath->phone;
                
                if (!empty($updateData)) {
                    $userAccount->update($updateData);
                    Log::info('PortalLogistice: Updated user account from Nafath callback', [
                        'national_id' => $nafath->national_id,
                        'user_id' => $userAccount->id,
                    ]);
                }
            }

            // Aziz: CRITICAL - Automatically create contract when Nafath is approved if contract data exists 🎯
            if ($nafath->contract_type && $nafath->amount && $userAccount) {
                try {
                    // Check if contract already exists (prevent duplicates)
                    $existingContract = PortalLogistice::where('user_id', $userAccount->id)
                        ->where('contract_type', $nafath->contract_type)
                        ->where('created_at', '>=', now()->subMinutes(10))
                        ->first();
                    
                    if ($existingContract) {
                        Log::info('PortalLogistice: Contract already exists, skipping auto-creation', [
                            'national_id' => $nafath->national_id,
                            'contract_type' => $nafath->contract_type,
                            'existing_contract_id' => $existingContract->id,
                        ]);
                    } else {
                        // Prepare contract data for signing
                        $contractData = [
                            'national_id' => $nafath->national_id,
                            'contract_type' => $nafath->contract_type,
                            'amount' => $nafath->amount,
                            'first_name' => $nafath->first_name_ar ?? $usersInfo['FirstNameAr'] ?? null,
                            'father_name' => $nafath->middle_name_ar ?? $usersInfo['MiddleNameAr'] ?? null,
                            'grandfather_name' => $nafath->third_name_ar ?? $usersInfo['ThirdNameAr'] ?? null,
                            'family_name' => $nafath->last_name_ar ?? $usersInfo['LastNameAr'] ?? null,
                            'birth_date' => $nafath->birth_date,
                            'region' => $nafath->region ?? 'السعودية',
                            'national_address_email' => $nafath->national_address_email ?? $nafath->email ?? '',
                            'bank_name' => $nafath->bank_name ?? '',
                            'iban' => $nafath->iban ?? '',
                            'email' => $nafath->email ?? '',
                            'phone' => $nafath->phone ?? '',
                        ];
                        
                        // Sign the contract
                        $signedPath = $this->sign($contractData);
                        
                        if (is_string($signedPath)) {
                            // Create contract record
                            $contract = PortalLogistice::create([
                                'user_id' => $userAccount->id,
                                'national_id' => $nafath->national_id,
                                'contract_type' => $nafath->contract_type,
                                'amount' => $nafath->amount,
                                'signed_contract_path' => $signedPath,
                                'status' => null, // pending by default
                            ]);
                            
                            // Link contracts if needed
                            if ($nafath->contract_type === 'selling') {
                                $unlinkedRental = PortalLogistice::where('user_id', $userAccount->id)
                                    ->where('contract_type', 'rental')
                                    ->whereNull('linked_selling_contract_id')
                                    ->orderBy('created_at', 'desc')
                                    ->first();
                                
                                if ($unlinkedRental) {
                                    $contract->update(['linked_rental_contract_id' => $unlinkedRental->id]);
                                    $unlinkedRental->update(['linked_selling_contract_id' => $contract->id]);
                                    Log::info("PortalLogistice: Auto-linked selling contract {$contract->id} to rental contract {$unlinkedRental->id}");
                                }
                            } elseif ($nafath->contract_type === 'rental') {
                                $unlinkedSelling = PortalLogistice::where('user_id', $userAccount->id)
                                    ->where('contract_type', 'selling')
                                    ->whereNull('linked_rental_contract_id')
                                    ->orderBy('created_at', 'desc')
                                    ->first();
                                
                                if ($unlinkedSelling) {
                                    $contract->update(['linked_selling_contract_id' => $unlinkedSelling->id]);
                                    $unlinkedSelling->update(['linked_rental_contract_id' => $contract->id]);
                                    Log::info("PortalLogistice: Auto-linked rental contract {$contract->id} to selling contract {$unlinkedSelling->id}");
                                }
                            }
                            
                            Log::info('PortalLogistice: Contract automatically created from Nafath callback', [
                                'national_id' => $nafath->national_id,
                                'contract_type' => $nafath->contract_type,
                                'contract_id' => $contract->id,
                                'amount' => $nafath->amount,
                            ]);
                        } else {
                            Log::error('PortalLogistice: Failed to sign contract in callback', [
                                'national_id' => $nafath->national_id,
                                'contract_type' => $nafath->contract_type,
                                'sign_error' => $signedPath,
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('PortalLogistice: Error creating contract in callback', [
                        'national_id' => $nafath->national_id,
                        'contract_type' => $nafath->contract_type,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    // Don't fail the callback - contract can be created later via register()
                }
            }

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
        Log::info('Signing contract');
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
        
        // Aziz: find Nafath request matching national_id AND contract_type (if provided) 🔍
        // First try to find one without signed_file_path (normal case)
        $nafathQuery = PortalLogisticeNafathRequest::where('national_id', $request['national_id'])
            ->whereNull('signed_file_path');
        
        // Aziz: if contract_type is provided, match it - prevents signing wrong contract type 🔗
        if (isset($request['contract_type']) && !empty($request['contract_type'])) {
            $nafathQuery->where('contract_type', $request['contract_type']);
        }
        
        $nafath = $nafathQuery->latest()->first();
        
        // Aziz: If no unsigned Nafath found, check if there's one with signed_file_path but no contract created
        // This handles cases where signing succeeded but contract creation failed (e.g., frontend closed)
        if (!$nafath) {
            $contractType = isset($request['contract_type']) ? $request['contract_type'] : null;
            
            // Check if contract exists for this Nafath request
            $nafathWithSignedQuery = PortalLogisticeNafathRequest::where('national_id', $request['national_id'])
                ->whereNotNull('signed_file_path')
                ->where('status', 'approved');
            
            if ($contractType) {
                $nafathWithSignedQuery->where('contract_type', $contractType);
            }
            
            $nafathWithSigned = $nafathWithSignedQuery->latest()->first();
            
            if ($nafathWithSigned) {
                // Check if a contract was actually created from this signed file
                $existingContract = PortalLogistice::where('national_id', $request['national_id'])
                    ->where('contract_type', $contractType)
                    ->where('created_at', '>=', $nafathWithSigned->updated_at->subMinutes(5))
                    ->first();
                
                // If no contract exists, reuse the existing signed file
                if (!$existingContract) {
                    Log::info('PortalLogistice: Reusing existing signed file (no contract was created)', [
                        'national_id' => $request['national_id'],
                        'contract_type' => $contractType,
                        'request_id' => $nafathWithSigned->request_id,
                        'signed_file_path' => $nafathWithSigned->signed_file_path,
                    ]);
                    
                    return $nafathWithSigned->signed_file_path;
                }
            }
            
            // If we get here, no valid Nafath request found
            return response()->json(['signed' => false, 'error' => 'لم يتم العثور على طلب مطابق.'], 404);
        }

        if ($nafath->status !== 'approved') {
            return response()->json(['signed' => false, 'error' => 'لم تتم المصادقة بعد'], 403);
        }
        
        // Aziz: if name fields are missing, try to get them from Nafath - fallback mechanism 🔄
        if (empty($request['first_name']) && $nafath) {
            $request['first_name'] = $nafath->first_name_ar;
            $request['father_name'] = $nafath->middle_name_ar;
            $request['grandfather_name'] = $nafath->third_name_ar;
            $request['family_name'] = $nafath->last_name_ar;
        }
        
        // Aziz: map contract_type to numeric type for PDF view compatibility 🔢
        $contractType = isset($request['contract_type']) ? $request['contract_type'] : 'selling';
        $request['type'] = ($contractType === 'rental') ? 2 : 1;
        
        // Load contract settings for dynamic fields
        $contractSettings = PortalLogisticeContractSettings::getSettings();
        
        // Log settings being used for debugging
        Log::info('PortalLogistice: Contract settings loaded', [
            'motor_year' => $contractSettings->motor_year,
            'motor_model' => $contractSettings->motor_model,
            'rental_ownership_percentage' => $contractSettings->rental_ownership_percentage,
            'contract_type' => $contractType,
        ]);
        
        Log::info('HTML');
        $html = view('admin-views.portal-logistice.contract_pdf', [
            'data' => $request,
            'contractSettings' => [
                'motor_year' => $contractSettings->motor_year,
                'motor_model' => $contractSettings->motor_model,
                'rental_ownership_percentage' => $contractSettings->rental_ownership_percentage,
            ]
        ])->render();

        // تأكد من وجود مجلد مؤقت
        $tempDir = storage_path('app/mpdf-temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        Log::info('Creating PDF');
        $mpdf = new Mpdf([
            'tempDir' => $tempDir,
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 55,
            'margin_bottom' => 20,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $mpdf->WriteHTML($html);
        $pdfContent = $mpdf->Output('', 'S');
        Log::info('PDF generated');        
        $base64File = base64_encode($pdfContent);
        $fileName = "contract_{$nafath->request_id}.pdf";

        // Aziz: Using Portal Logistics Sadq creds for signing - gotta match the auth account 📝
        // Aziz: Add timeout to prevent hanging - signing can take time but shouldn't hang forever ⏱️
        $response = Http::timeout(60) // 60 seconds for signing (longer than initiation)
            ->connectTimeout(10)
            ->withHeaders([
                'thumbPrint' => config('nafath.portal_logistics_thumb_print'),
                'accountId' => config('nafath.portal_logistics_account_id'),
                'Content-Type' => 'application/json',
                'accept' => 'text/plain',
            ])->post(config('nafath.base_url') . '/IntegrationService/SadqESign/Nafath/Sign', [
                'RequestId' => $nafath->request_id,
                'File' => [
                    'fileName' => $fileName,
                    'File' => $base64File,
                ],
            ]);
        Log::info('Response from Nafath: ' . $response->body());
        if ($response->successful()) {
            $signedPdf = base64_decode($response->body());
            // Aziz: unique filename for each contract type - no mix-ups allowed 🎯
            $contractType = isset($request['contract_type']) ? $request['contract_type'] : 'selling';
            $filePath = "nafath_portallogistice_signed/{$nafath->request_id}_{$contractType}.pdf";

            Storage::disk('public')->put($filePath, $signedPdf);

            $nafath->signed_file_path = $filePath;
            $nafath->save();

            // Aziz: return the path so we can save it to portal_logistices record 📝
            return $filePath;
        }
        Log::info("message: " . $response->body());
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

        // Aziz: map contract_type to numeric type for PDF view compatibility 🔢
        $data = $request->all();
        $contractType = isset($data['contract_type']) ? $data['contract_type'] : 'selling';
        $data['type'] = ($contractType === 'rental') ? 2 : 1;

        // Load contract settings for dynamic fields
        $contractSettings = PortalLogisticeContractSettings::getSettings();
        
        // Log settings being used for debugging
        Log::info('PortalLogistice: Contract PDF preview - settings loaded', [
            'motor_year' => $contractSettings->motor_year,
            'motor_model' => $contractSettings->motor_model,
            'rental_ownership_percentage' => $contractSettings->rental_ownership_percentage,
            'contract_type' => $contractType,
        ]);

        $html = View::make('admin-views.portal-logistice.contract_pdf', [
            'data' => $data,
            'contractSettings' => [
                'motor_year' => $contractSettings->motor_year,
                'motor_model' => $contractSettings->motor_model,
                'rental_ownership_percentage' => $contractSettings->rental_ownership_percentage,
            ]
        ])->render();

        $tempDir = storage_path('app/mpdf-temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
            
        $mpdf = new Mpdf([
            'tempDir' => $tempDir,
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 55,
            'margin_bottom' => 20,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="contract.pdf"');
    }

    public function contractorInfoPdf(Request $request)
    {
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        $data = $request->all();
        
        // Handle both POST (JSON body) and GET (query params) requests
        // For GET, parse JSON from query string if provided, otherwise use defaults
        if ($request->isMethod('get') && $request->has('party1')) {
            // GET with query params - decode JSON strings if needed
            $party1 = is_string($data['party1'] ?? null) ? json_decode($data['party1'], true) : ($data['party1'] ?? []);
            $party2 = is_string($data['party2'] ?? null) ? json_decode($data['party2'], true) : ($data['party2'] ?? []);
        } else {
            // POST or GET without params - use defaults
            $party1 = isset($data['party1']) ? $data['party1'] : [];
            $party2 = isset($data['party2']) ? $data['party2'] : [];
        }

        $html = View::make('admin-views.portal-logistice.contractor_info_pdf', [
            'party1' => $party1,
            'party2' => $party2
        ])->render();

        $tempDir = storage_path('app/mpdf-temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
            
        $mpdf = new Mpdf([
            'tempDir' => $tempDir,
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 55,
            'margin_bottom' => 20,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="contractor_info.pdf"');
    }

    /**
     * Get authenticated user's contractor info PDF
     * GET /api/v1/portallogistice/my-contractor-info-pdf
     */
    public function getMyContractorInfoPdf(Request $request)
    {
        $user = $request->user();
        
        if (!$user->contractor_info_pdf_path) {
            return response()->json([
                'success' => false,
                'message' => 'PDF غير متوفر. يرجى انتظار اعتماد العقد والمستندات.',
                'message_en' => 'PDF not available. Please wait for contract and documents approval.'
            ], 404);
        }
        
        $pdfPath = Storage::disk('public')->path($user->contractor_info_pdf_path);
        
        if (!file_exists($pdfPath)) {
            return response()->json([
                'success' => false,
                'message' => 'ملف PDF غير موجود',
                'message_en' => 'PDF file not found'
            ], 404);
        }
        
        return response()->file($pdfPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="contractor_info.pdf"',
        ]);
    }

    // Helpers

    protected function setLocale(Request $request)
    {
        if ($lang = $request->header('X-LANG')) {
            App::setLocale($lang);
        }
    }

    

    protected function getValidator(Request $request)
    {
        // Aziz: name fields are now optional - we'll fetch them from Nafath automatically 🎯
        return Validator::make($request->all(), [
            'first_name' => 'nullable|max:100', // Aziz: optional now - Nafath will provide this 🔄
            'family_name' => 'nullable|max:100', // Aziz: optional now - Nafath will provide this 🔄
            'father_name' => 'nullable|max:100', // Aziz: optional now - Nafath will provide this 🔄
            'grandfather_name' => 'nullable|max:100', // Aziz: optional now - Nafath will provide this 🔄
            'national_id' => 'required',
            'birth_date' => 'nullable|date', // Aziz: optional - will use existing user account's birth_date if not provided 🔄
            'phone' => 'nullable|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:20', // Aziz: optional if user account exists
            'email' => 'nullable|email', // Aziz: optional if user account exists
            'region' => 'nullable|string', // Aziz: optional if user account exists
            'national_address_email' => 'nullable|string', // Aziz: optional if user account exists
            'bank_name' => 'nullable|string', // Aziz: optional if user account exists
            'iban' => 'nullable|string', // Aziz: optional if user account exists
            'amount' => 'nullable|numeric|min:1', // Aziz: optional now - prices come from contract settings 💰
            'contract_type' => 'required|in:selling,rental', // Aziz: contract type is mandatory now 📋
        ], [
            'first_name.max' => trans('validation.first_name_max'),
            'family_name.max' => trans('validation.family_name_max'),
            'phone.required' => trans('validation.phone_required'),
            'phone.regex' => trans('validation.phone_regex'),
            'phone.min' => trans('validation.phone_min'),
            'phone.max' => trans('validation.phone_max'),
            'email.required' => trans('validation.email_required'),
            'region.required' => trans('validation.region_required'),
            'region.string' => trans('validation.region_string'),
            'amount.numeric' => trans('validation.amount_numeric'),
            'amount.min' => 'المبلغ يجب أن يكون على الأقل 1 ريال', // Amount must be at least 1 SAR
            'contract_type.required' => 'نوع العقد مطلوب',
            'contract_type.in' => 'نوع العقد غير صحيح',
        ]);
    }

    /**
     * Send OTP to user's email/phone to view their contracts
     * Aziz: one-time password for contract viewing - security first bruh 🔐
     */
    public function sendOTP(Request $request)
    {
        $request->validate([
            'national_id' => 'required|string|min:10',
        ]);

        // Get contracts for this national_id (contracts now have denormalized national_id)
        // Note: Since users are now in portal_logistice_users, all records in portal_logistices are contracts
        $applications = PortalLogistice::where('national_id', $request->national_id)->get();

        if ($applications->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على طلبات لهذا الرقم الوطني',
            ], 404);
        }

        // Aziz: generate random 6-digit OTP - make it spicy 🌶️
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(10); // OTP valid for 10 minutes

        // Update all applications with same national_id
        foreach ($applications as $application) {
            $application->update([
                'otp' => $otp,
                'otp_expires_at' => $expiresAt,
            ]);
        }

        // TODO: Send OTP via SMS/Email (implement your notification service)
        // For now, return it in response (REMOVE IN PRODUCTION!)
        
        return response()->json([
            'success' => true,
            'message' => 'تم إرسال رمز التحقق إلى بريدك الإلكتروني',
            'otp' => $otp, // REMOVE THIS LINE IN PRODUCTION - for testing only
            'expires_in_minutes' => 10,
        ]);
    }

    /**
     * Verify OTP and return user's contracts
     * Aziz: verify that OTP and serve up those contracts - authorized access only 🎫
     */
    public function verifyOTPAndGetContracts(Request $request)
    {
        $request->validate([
            'national_id' => 'required|string|min:10',
            'otp' => 'required|string|size:6',
        ]);

        // Get contracts with matching OTP for this national_id
        // Note: Since users are now in portal_logistice_users, all records in portal_logistices are contracts
        $applications = PortalLogistice::where('national_id', $request->national_id)
            ->where('otp', $request->otp)
            ->where('otp_expires_at', '>', now())
            ->with('user') // Eager load user relationship for user data
            ->get();

        if ($applications->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية',
            ], 401);
        }

        // Aziz: OTP is single-use - clear it after successful verification 🔒
        foreach ($applications as $application) {
            $application->update([
                'otp' => null,
                'otp_expires_at' => null,
            ]);
        }

        // Map contracts with user data from relationship
        $contracts = $applications->map(function ($app) {
            $user = $app->user; // Get user from relationship
            return [
                'tracking_id' => $app->id,
                'national_id' => $app->national_id ?? ($user ? $user->national_id : null),
                'contract_type' => $app->contract_type,
                'contract_type_ar' => $app->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار',
                'applicant_name' => $user ? $user->full_name : 'Unknown',
                'status' => $app->status === null ? 'pending' : ($app->status == 1 ? 'approved' : 'denied'),
                'status_ar' => $app->status === null ? 'قيد المراجعة' : ($app->status == 1 ? 'مقبول' : 'مرفوض'),
                'amount' => $app->amount,
                'application_date' => $app->created_at->format('Y-m-d'),
                'contract_signed' => $app->signed_contract_path ? true : false,
                'contract_download_url' => $app->signed_contract_path
                    ? url('/api/v1/portallogistice/download-contract/' . $app->id . '?national_id=' . ($app->national_id ?? ($user ? $user->national_id : '')))
                    : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'contracts' => $contracts,
            ]
        ]);
    }

    /**
     * User Login - supports email, phone, or national_id
     * Aziz: users can login with any of the three - flexibility is key 🔑
     */
    public function login(Request $request)
    {
        // Aziz: accept both 'email' and 'login' fields for flexibility 🔄
        $loginField = $request->has('email') ? 'email' : 'login';
        
        $validator = Validator::make($request->all(), [
            $loginField => 'required|string', // Can be email, phone, or national_id
            'password' => 'required|string|min:6',
        ], [
            'email.required' => 'البريد الإلكتروني أو رقم الهاتف أو رقم الهوية الوطنية مطلوب',
            'login.required' => 'البريد الإلكتروني أو رقم الهاتف أو رقم الهوية الوطنية مطلوب',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }

        // Aziz: use email if provided, otherwise use login field 🎯
        $login = $request->input('email') ?? $request->input('login');
        $password = $request->password;

        // User login for portal logistics - use PortalLogisticeUser table
        Log::info('PortalLogistice user login attempt', [
            'identifier' => $login,
            'has_email' => $request->has('email'),
            'has_login' => $request->has('login'),
        ]);

        // Find user account by email, phone, or national_id in portal_logistice_users table
        $user = PortalLogisticeUser::where(function($query) use ($login) {
                $query->where('email', $login)
                      ->orWhere('phone', $login)
                      ->orWhere('national_id', $login);
            })
            ->where('is_active', true)
            ->first();

        if (!$user) {
            Log::warning('PortalLogistice login failed: User not found', ['identifier' => $login]);
            return response()->json([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة',
            ], 401);
        }

        // Aziz: check password - gotta match that hash 🔐
        if (!Hash::check($password, $user->password)) {
            Log::warning('PortalLogistice login failed: Wrong password', ['identifier' => $login]);
            return response()->json([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة',
            ], 401);
        }

        // Update last login timestamp - track that activity
        $user->last_login_at = now();
        $user->save();

        // Aziz: create Passport token for API access - secure and standard 🎫
        $token = $user->createToken('PortalLogisticsAuth')->accessToken;

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'national_id' => $user->national_id,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'full_name' => $user->full_name,
                    'is_active' => $user->is_active,
                    'last_login_at' => $user->last_login_at?->format('Y-m-d H:i:s'),
                ]
            ]
        ], 200);
    }

    /**
     * Admin Login - uses Admin table for admin panel access
     * Aziz: separate admin login that uses Admin table (not PortalLogistice) 🔐
     */
    public function adminLogin(Request $request)
    {
        // Aziz: accept both 'email' and 'login' fields for flexibility 🔄
        $loginField = $request->has('email') ? 'email' : 'login';
        
        $validator = Validator::make($request->all(), [
            $loginField => 'required|string',
            'password' => 'required|string|min:6',
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب',
            'login.required' => 'البريد الإلكتروني مطلوب',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }

        // Aziz: use email if provided, otherwise use login field 🎯
        $login = $request->input('email') ?? $request->input('login');
        $password = $request->password;

        Log::info('PortalLogistics Admin login attempt', [
            'identifier' => $login,
        ]);

        // Aziz: find Admin by email - admin login uses Admin table 🔐
        $admin = Admin::where('email', $login)->first();

        if (!$admin) {
            Log::warning('PortalLogistics Admin login failed: Admin not found', ['email' => $login]);
            return response()->json([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة',
            ], 401);
        }

        // Aziz: check password - gotta match that hash 🔐
        if (!Hash::check($password, $admin->password)) {
            Log::warning('PortalLogistics Admin login failed: Wrong password', ['email' => $login]);
            return response()->json([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة',
            ], 401);
        }

        // Aziz: set is_logged_in flag - middleware checks this 🔐
        $admin->update(['is_logged_in' => true]);

        // Aziz: create Passport token for API access - secure and standard 🎫
        $token = $admin->createToken('PortalLogisticsAdminAuth')->accessToken;

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $admin->id,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                    'full_name' => trim("{$admin->f_name} {$admin->l_name}"),
                    'role_id' => $admin->role_id,
                    'zone_id' => $admin->zone_id,
                ]
            ]
        ], 200);
    }

    /**
     * User Logout
     * Aziz: revoke that token and logout - security first 🔒
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        $bearerToken = $request->bearerToken();
        
        // Aziz: try to get token via relationship first (standard Passport flow) 🎯
        $token = $user->token();
        
        // Aziz: if token() returns null (JWT auth flow), find token manually from bearer token 🔍
        if (!$token && $bearerToken) {
            // Aziz: try to find token by ID (for non-JWT tokens) or decode JWT to get token ID 📝
            if (strpos($bearerToken, '.') !== false) {
                // Aziz: JWT token - decode to get jti (token ID) from payload 🎫
                try {
                    $parts = explode('.', $bearerToken);
                    if (count($parts) === 3) {
                        $payload = json_decode(base64_decode($parts[1]), true);
                        $jti = $payload['jti'] ?? null;
                        if ($jti) {
                            // Aziz: Passport stores token ID as hash, try both direct and hashed lookup 🔑
                            $token = Token::where('id', $jti)
                                ->orWhere('id', hash('sha256', $jti))
                                ->where('user_id', $user->id)
                                ->where('revoked', false)
                                ->first();
                        }
                    }
                } catch (\Exception $e) {
                    Log::debug('PortalLogisticeAuth: Failed to decode JWT for logout', [
                        'error' => $e->getMessage()
                    ]);
                }
            } else {
                // Aziz: non-JWT token - lookup by token ID directly 🔑
                $token = Token::where('id', $bearerToken)
                    ->where('user_id', $user->id)
                    ->where('revoked', false)
                    ->first();
            }
        }
        
        // Aziz: if still no token found, revoke all active tokens for this user (complete logout) 🚪
        if (!$token) {
            Token::where('user_id', $user->id)
                ->where('revoked', false)
                ->update(['revoked' => true]);
        } else {
            $token->revoke();
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الخروج بنجاح',
        ], 200);
    }

    /**
     * Get authenticated user profile
     * Aziz: users can peek at their own profile - self-awareness stonks 🪞
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        // aziz: Calculate profile completion status 🔥
        $missingFields = [];
        $requiredFields = ['phone', 'region'];
        
        foreach ($requiredFields as $field) {
            if (empty($user->$field)) {
                $missingFields[] = [
                    'field' => $field,
                    'label' => $this->getFieldLabel($field, 'en'),
                    'label_ar' => $this->getFieldLabel($field, 'ar'),
                    'required' => true,
                ];
            }
        }
        
        $completionPercentage = count($requiredFields) > 0 
            ? round((count($requiredFields) - count($missingFields)) / count($requiredFields) * 100, 0)
            : 100;
        
        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'national_id' => $user->national_id,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'first_name' => $user->first_name,
                    'family_name' => $user->family_name,
                    'father_name' => $user->father_name,
                    'grandfather_name' => $user->grandfather_name,
                    'full_name' => $user->full_name,
                    'father_name' => $user->father_name,
                    'grandfather_name' => $user->grandfather_name,
                    'birth_date' => $user->birth_date?->format('Y-m-d'),
                    'region' => $user->region,
                    'national_address_email' => $user->national_address_email,
                    'bank_name' => $user->bank_name,
                    'iban' => $user->iban,
                    'is_active' => $user->is_active,
                    'last_login_at' => $user->last_login_at?->format('Y-m-d H:i:s'),
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                ],
                // aziz: Add completion status 💀
                'completion_status' => [
                    'percentage' => $completionPercentage,
                    'missing_fields' => $missingFields,
                    'is_complete' => count($missingFields) === 0,
                ],
            ]
        ], 200);
    }
    
    /**
     * Get field label
     * aziz: Returns bilingual field labels 🔥
     */
    private function getFieldLabel($field, $locale = 'en')
    {
        $labels = [
            'phone' => [
                'en' => 'Phone Number',
                'ar' => 'رقم الهاتف',
            ],
            'region' => [
                'en' => 'Region',
                'ar' => 'المنطقة',
            ],
        ];
        
        return $labels[$field][$locale] ?? $field;
    }

    /**
     * Update user profile
     * Aziz: users can update all their account fields except national_id and password 🔓
     */
    /**
     * Get Account Details for Wire Transfer
     * GET /portallogistice/account-details
     */
    public function getAccountDetails(Request $request)
    {
        // Company bank account details for wire transfers
        return response()->json([
            'success' => true,
            'data' => [
                'account_name' => 'بوابة التسهيل التجارية',
                'account_name_en' => 'Tasheel Commercial Portal',
                'account_number' => '475000010006086326304',
                'bank_name' => 'مصرف الراجحي',
                'bank_name_en' => 'Al Rajhi Bank',
                'iban' => 'SA2280000475608016326304',
                'swift_code' => 'RJHISARI',
                'beneficiary_name' => 'بوابة التسهيل التجارية',
                'beneficiary_name_en' => 'Tasheel Commercial Portal',
                'branch_name' => 'فرع الرياض الرئيسي',
                'branch_name_en' => 'Riyadh Main Branch',
                'address' => 'الرياض، حي ام الحمام الغربي، سالم بن ابي بكر شيخان',
                'address_en' => 'Riyadh, Um Al Hamam Al Gharbi, Salim Bin Abi Bakr Sheikh',
                'postal_code' => '12329',
            ]
        ], 200);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        \Log::info('Profile update request received', [
            'user_id' => $user->id,
            'request_data' => $request->all(),
        ]);

        // Aziz: allow updating all fields except password (use separate endpoint) 🔐
        // national_id can be set if currently null (first-time setting), but cannot be changed once set
        $validator = Validator::make($request->all(), [
            'national_id' => 'sometimes|string|min:10|max:191|unique:portal_logistice_users,national_id,' . $user->id,
            'first_name' => 'sometimes|string|max:100',
            'family_name' => 'sometimes|string|max:100',
            'father_name' => 'sometimes|string|max:100',
            'grandfather_name' => 'sometimes|string|max:100',
            'email' => 'sometimes|nullable|email|max:191',
            'phone' => 'sometimes|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:20',
            'birth_date' => 'sometimes|date',
            'region' => 'sometimes|string|max:191',
            'national_address_email' => 'sometimes|nullable|string|max:191',
            'bank_name' => 'sometimes|string|max:191',
            'iban' => 'sometimes|string|max:191',
        ], [
            'national_id.unique' => 'رقم الهوية الوطنية مستخدم بالفعل',
            'national_id.min' => 'رقم الهوية الوطنية يجب أن يكون 10 أحرف على الأقل',
            'email.email' => 'البريد الإلكتروني غير صحيح',
            'phone.regex' => 'رقم الهاتف غير صحيح',
            'phone.min' => 'رقم الهاتف يجب أن يكون 10 أرقام على الأقل',
            'phone.max' => 'رقم الهاتف يجب ألا يتجاوز 20 حرف',
            'birth_date.date' => 'تاريخ الميلاد غير صحيح',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }

        // Aziz: national_id can only be set if currently null (first-time setting), cannot be changed once set 🔒
        if ($request->has('national_id') && !empty($request->national_id)) {
            if (!empty($user->national_id) && $user->national_id !== $request->national_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن تغيير رقم الهوية الوطنية بعد تعيينه',
                    'errors' => [
                        ['code' => 'national_id_immutable', 'message' => 'National ID cannot be changed once set']
                    ]
                ], 422);
            }
        }

        // Aziz: get all updatable fields (exclude password - use separate endpoint) 📝
        $updateData = $request->only([
            'national_id', 'first_name', 'family_name', 'father_name', 'grandfather_name',
            'email', 'phone', 'birth_date', 'region',
            'national_address_email', 'bank_name', 'iban'
        ]);

        // Aziz: remove null/empty values to only update provided fields 🎯
        $updateData = array_filter($updateData, function($value) {
            return $value !== null && $value !== '';
        });

        if (empty($updateData)) {
            return response()->json([
                'success' => false,
                'message' => 'لا توجد بيانات للتحديث',
            ], 400);
        }

        // Update user account in portal_logistice_users table
        $user->update($updateData);

        // Refresh user data to return updated info
        $user->refresh();

        $response = [
            'success' => true,
            'message' => 'تم تحديث البيانات بنجاح',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'national_id' => $user->national_id,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'first_name' => $user->first_name,
                    'family_name' => $user->family_name,
                    'father_name' => $user->father_name,
                    'grandfather_name' => $user->grandfather_name,
                    'full_name' => $user->full_name,
                    'birth_date' => $user->birth_date?->format('Y-m-d'),
                    'region' => $user->region,
                    'national_address_email' => $user->national_address_email,
                    'bank_name' => $user->bank_name,
                    'iban' => $user->iban,
                ]
            ]
        ];

        \Log::info('Profile update successful', [
            'user_id' => $user->id,
            'updated_fields' => array_keys($updateData),
            'response_sent' => true,
        ]);

        return response()->json($response, 200);
    }

    /**
     * Get all contracts for authenticated user
     * Aziz: fetch all contracts linked by national_id - one user, multiple contracts 📄
     * Enhanced with workflow and status explanations 🔥
     */
    public function getMyContracts(Request $request)
    {
        $user = $request->user();
        
        // aziz: Get query parameters for optional fields 💀
        $includeWorkflow = $request->boolean('include_workflow', false);
        $includeDetails = $request->boolean('include_details', false);
        
        // aziz: Inject ContractWorkflowService 🔥
        $workflowService = app(\App\Services\PortalLogistice\ContractWorkflowService::class);

        // Get all contracts for this user via user_id relationship (with user data eager loaded)
        $contracts = PortalLogistice::where('user_id', $user->id)
            ->with('user') // Eager load user relationship
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($contract) use ($user, $includeWorkflow, $includeDetails, $workflowService) {
                $linkedContract = null;
                
                // Aziz: get linked contract (rental if selling, selling if rental) 🔗
                if ($contract->contract_type === 'selling' && $contract->linked_rental_contract_id) {
                    $linkedContract = PortalLogistice::find($contract->linked_rental_contract_id);
                } elseif ($contract->contract_type === 'rental' && $contract->linked_selling_contract_id) {
                    $linkedContract = PortalLogistice::find($contract->linked_selling_contract_id);
                }
                
                // Calculate receipt upload status dynamically
                $receiptUploadStatus = $this->calculateReceiptUploadStatus($contract);
                
                // Calculate if contract is active
                $isActive = $this->isContractActive($contract);
                
                // Get eligibility status and reason
                $eligibilityStatus = $this->getEligibilityStatus($contract);
                $eligibilityReason = $this->getEligibilityReason($contract);
                
                $contractData = [
                    'id' => $contract->id,
                    'contract_number' => $contract->contract_number ?? $contract->id,
                    'national_id' => $contract->national_id ?? $user->national_id, // Use denormalized or from user
                    'contract_type' => $contract->contract_type,
                    'contract_type_ar' => $contract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار',
                    'status' => $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied'),
                    'status_ar' => $contract->status === null ? 'قيد المراجعة' : ($contract->status == 1 ? 'مقبول' : 'مرفوض'),
                    'amount' => $contract->amount,
                    'region' => $user->region, // Get from user relationship
                    'contract_signed' => $contract->signed_contract_path ? true : false,
                    'application_date' => $contract->created_at->format('Y-m-d'),
                    'contract_download_url' => $contract->signed_contract_path
                        ? url('/api/v1/portallogistice/download-contract/' . $contract->id . '?national_id=' . ($contract->national_id ?? $user->national_id))
                        : null,
                    // aziz: Enhanced fields 🔥
                    'approved_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : null,
                    'denied_at' => $contract->denied_at ? $contract->denied_at->format('Y-m-d H:i:s') : null,
                    'denial_reason' => $contract->denial_reason,
                    'receipt_upload_deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                    'receipt_uploaded_at' => $contract->receipt_uploaded_at ? $contract->receipt_uploaded_at->format('Y-m-d H:i:s') : null,
                    'receipt_upload_status' => $receiptUploadStatus,
                    // Payments page access control fields
                    'is_active' => $isActive,
                    'can_access_payments' => $isActive,
                    'eligibility_status' => $eligibilityStatus,
                    'eligibility_reason' => $eligibilityReason,
                    'display_name' => ($contract->contract_type === 'selling' ? 'Selling' : 'Rental') . ' Contract #' . ($contract->contract_number ?? $contract->id),
                    'display_name_ar' => ($contract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار') . ' رقم ' . ($contract->contract_number ?? $contract->id),
                ];
                
                // aziz: Add workflow if requested 🔥
                if ($includeWorkflow) {
                    $contractData['workflow'] = $workflowService->buildWorkflow($contract);
                }
                
                // aziz: Add status explanation (bilingual) 💀
                $contractData['status_explanation'] = [
                    'en' => $workflowService->getStatusExplanation($contract, 'en'),
                    'ar' => $workflowService->getStatusExplanation($contract, 'ar'),
                ];
                
                // aziz: Add contract details if requested 🔥
                if ($includeDetails) {
                    $contractData['details'] = [
                        'payment_schedule' => $contract->payment_schedule ?? [],
                        'contract_starts_at' => $contract->contract_starts_at ? $contract->contract_starts_at->format('Y-m-d H:i:s') : null,
                        'payment_option' => $contract->payment_option,
                    ];
                }
                
                // Aziz: add linked contract info if exists 🔗
                if ($linkedContract) {
                    $contractData['linked_contract'] = [
                        'id' => $linkedContract->id,
                        'contract_type' => $linkedContract->contract_type,
                        'contract_type_ar' => $linkedContract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار',
                        'status' => $linkedContract->status === null ? 'pending' : ($linkedContract->status == 1 ? 'approved' : 'denied'),
                        'status_ar' => $linkedContract->status === null ? 'قيد المراجعة' : ($linkedContract->status == 1 ? 'مقبول' : 'مرفوض'),
                        'amount' => $linkedContract->amount, // Aziz: include amount so frontend can display it 💰
                        'contract_signed' => $linkedContract->signed_contract_path ? true : false,
                        'contract_download_url' => $linkedContract->signed_contract_path
                            ? url('/api/v1/portallogistice/download-contract/' . $linkedContract->id . '?national_id=' . ($linkedContract->national_id ?? $user->national_id))
                            : null,
                    ];
                }
                
                return $contractData;
            });

        // aziz: Add creation guidance 🔥
        $creationGuidance = $this->getCreationGuidance($user);
        
        // Calculate eligibility summary for multiple contracts
        $eligibilitySummary = $this->calculateEligibilitySummary($contracts);
        
        $responseData = [
            'contracts' => $contracts,
            'total_contracts' => $contracts->count(),
            'creation_guidance' => $creationGuidance,
        ];
        
        // Add eligibility summary if user has contracts
        if ($contracts->count() > 0) {
            $responseData['eligibility_summary'] = $eligibilitySummary;
        }
        
        return response()->json([
            'success' => true,
            'data' => $responseData
        ], 200);
    }
    
    /**
     * Calculate receipt upload status dynamically
     * Handles overdue status calculation based on current time
     */
    private function calculateReceiptUploadStatus($contract): ?string
    {
        // If contract is not approved, no receipt status
        if ($contract->status !== PortalLogistice::STATUS_APPROVED) {
            return null;
        }
        
        // Only selling contracts require receipts
        if ($contract->contract_type !== 'selling') {
            return null;
        }
        
        // If receipt is uploaded and approved, return 'uploaded'
        if ($contract->receipt_upload_status === 'uploaded' && $contract->receipt_uploaded_at) {
            return 'uploaded';
        }
        
        // Check if deadline has passed (overdue)
        if ($contract->receipt_upload_deadline && $contract->receipt_upload_deadline->isPast()) {
            return 'overdue';
        }
        
        // If deadline exists and not passed, return 'pending'
        if ($contract->receipt_upload_deadline) {
            return 'pending';
        }
        
        // Fallback to database value or 'pending'
        return $contract->receipt_upload_status ?? 'pending';
    }
    
    /**
     * Check if contract is active (eligible for payments)
     * Active = approved + signed + receipt uploaded and approved
     */
    private function isContractActive($contract): bool
    {
        // Must be approved
        if ($contract->status !== PortalLogistice::STATUS_APPROVED) {
            return false;
        }
        
        // Must be signed
        if (!$contract->signed_contract_path) {
            return false;
        }
        
        // For selling contracts, receipt must be uploaded and approved
        if ($contract->contract_type === 'selling') {
            $receiptStatus = $this->calculateReceiptUploadStatus($contract);
            return $receiptStatus === 'uploaded';
        }
        
        // For rental contracts, they're active if:
        // 1. Approved and signed (already checked above)
        // 2. Linked selling contract's receipt is approved (indicated by contract_starts_at being set)
        // When receipt is approved, contract_starts_at is set and payment schedule is generated
        if ($contract->contract_type === 'rental') {
            return $contract->contract_starts_at !== null;
        }
        
        return false;
    }
    
    /**
     * Get eligibility status enum
     */
    private function getEligibilityStatus($contract): string
    {
        // Check if contract is active first
        if ($this->isContractActive($contract)) {
            return 'active';
        }
        
        // Check status
        if ($contract->status === PortalLogistice::STATUS_DENIED) {
            return 'denied';
        }
        
        if ($contract->status !== PortalLogistice::STATUS_APPROVED) {
            return 'pending_approval';
        }
        
        // Contract is approved, check what's missing
        if (!$contract->signed_contract_path) {
            return 'not_signed';
        }
        
        // For selling contracts, check receipt status
        if ($contract->contract_type === 'selling') {
            $receiptStatus = $this->calculateReceiptUploadStatus($contract);
            
            if ($receiptStatus === 'overdue') {
                return 'receipt_overdue';
            }
            
            if ($receiptStatus === 'pending') {
                return 'waiting_receipt';
            }
            
            // If receipt status is null or not uploaded, return waiting_receipt
            return 'waiting_receipt';
        }
        
        // For rental contracts, check if linked selling contract receipt is approved
        if ($contract->contract_type === 'rental') {
            // If contract_starts_at is not set, it means linked selling contract receipt is not approved yet
            if (!$contract->contract_starts_at) {
                // Check if linked selling contract exists and its receipt status
                if ($contract->linked_selling_contract_id) {
                    $sellingContract = PortalLogistice::find($contract->linked_selling_contract_id);
                    if ($sellingContract) {
                        $receiptStatus = $this->calculateReceiptUploadStatus($sellingContract);
                        if ($receiptStatus === 'overdue') {
                            return 'receipt_overdue';
                        }
                        if ($receiptStatus === 'pending') {
                            return 'waiting_receipt';
                        }
                        // If receipt is uploaded, contract_starts_at should be set, so this shouldn't happen
                        return 'waiting_receipt';
                    }
                }
                return 'waiting_receipt';
            }
            
            // If contract_starts_at is set, contract should be active (handled above)
            // If we get here, something unexpected happened
            return 'pending_approval';
        }
        
        return 'pending_approval';
    }
    
    /**
     * Get eligibility reason message (bilingual)
     */
    private function getEligibilityReason($contract): ?array
    {
        $status = $this->getEligibilityStatus($contract);
        
        switch ($status) {
            case 'active':
                return null; // No reason needed for active contracts
                
            case 'denied':
                return [
                    'en' => $contract->denial_reason ?? 'Contract was rejected by admin',
                    'ar' => $contract->denial_reason ?? 'تم رفض العقد من قبل الإدارة'
                ];
                
            case 'pending_approval':
                return [
                    'en' => 'Contract is pending admin approval',
                    'ar' => 'العقد قيد انتظار موافقة الإدارة'
                ];
                
            case 'not_signed':
                return [
                    'en' => 'Contract must be signed via Nafath before accessing payments',
                    'ar' => 'يجب توقيع العقد عبر نفاذ قبل الوصول إلى المدفوعات'
                ];
                
            case 'waiting_receipt':
                // For selling contracts, show deadline
                if ($contract->contract_type === 'selling') {
                    $deadline = $contract->receipt_upload_deadline;
                    if ($deadline) {
                        $deadlineFormatted = $deadline->format('Y-m-d H:i:s');
                        return [
                            'en' => "Receipt upload required. Deadline: {$deadlineFormatted}",
                            'ar' => "مطلوب رفع الإيصال. الموعد النهائي: {$deadlineFormatted}"
                        ];
                    }
                    return [
                        'en' => 'Receipt upload required to activate contract',
                        'ar' => 'مطلوب رفع الإيصال لتفعيل العقد'
                    ];
                }
                
                // For rental contracts, mention linked selling contract
                if ($contract->contract_type === 'rental') {
                    return [
                        'en' => 'Waiting for linked selling contract receipt approval to activate rental payments',
                        'ar' => 'في انتظار موافقة إيصال عقد البيع المرتبط لتفعيل مدفوعات الإيجار'
                    ];
                }
                
                return [
                    'en' => 'Receipt upload required to activate contract',
                    'ar' => 'مطلوب رفع الإيصال لتفعيل العقد'
                ];
                
            case 'receipt_overdue':
                $deadline = $contract->receipt_upload_deadline;
                if ($deadline) {
                    $deadlineFormatted = $deadline->format('Y-m-d H:i:s');
                    return [
                        'en' => "Receipt upload deadline has passed. Deadline was: {$deadlineFormatted}. Please contact support.",
                        'ar' => "انتهت مهلة رفع الإيصال. كان الموعد النهائي: {$deadlineFormatted}. يرجى الاتصال بالدعم."
                    ];
                }
                return [
                    'en' => 'Receipt upload deadline has passed. Please contact support.',
                    'ar' => 'انتهت مهلة رفع الإيصال. يرجى الاتصال بالدعم.'
                ];
                
            default:
                return [
                    'en' => 'Contract status is unclear. Please contact support.',
                    'ar' => 'حالة العقد غير واضحة. يرجى الاتصال بالدعم.'
                ];
        }
    }
    
    /**
     * Calculate eligibility summary for multiple contracts
     */
    private function calculateEligibilitySummary($contracts): array
    {
        if ($contracts->isEmpty()) {
            return [
                'can_access_payments' => false,
                'has_active_contract' => false,
                'active_contract_id' => null,
                'active_contract_number' => null,
                'eligibility_status' => 'no_contract',
                'eligibility_reason' => [
                    'en' => 'No contracts found',
                    'ar' => 'لم يتم العثور على عقود'
                ]
            ];
        }
        
        // Find first active contract
        $activeContract = $contracts->first(function ($contract) {
            return $contract['is_active'] ?? false;
        });
        
        $hasActiveContract = $activeContract !== null;
        $canAccessPayments = $hasActiveContract;
        
        // Determine overall eligibility status (prioritize active, then most advanced state)
        $eligibilityStatus = 'no_contract';
        if ($hasActiveContract) {
            $eligibilityStatus = 'active';
        } else {
            // Find the most advanced contract state
            $statuses = $contracts->pluck('eligibility_status')->filter();
            if ($statuses->contains('waiting_receipt')) {
                $eligibilityStatus = 'waiting_receipt';
            } elseif ($statuses->contains('receipt_overdue')) {
                $eligibilityStatus = 'receipt_overdue';
            } elseif ($statuses->contains('not_signed')) {
                $eligibilityStatus = 'not_signed';
            } elseif ($statuses->contains('pending_approval')) {
                $eligibilityStatus = 'pending_approval';
            } elseif ($statuses->contains('denied')) {
                $eligibilityStatus = 'denied';
            }
        }
        
        return [
            'can_access_payments' => $canAccessPayments,
            'has_active_contract' => $hasActiveContract,
            'active_contract_id' => $activeContract ? $activeContract['id'] : null,
            'active_contract_number' => $activeContract ? ($activeContract['contract_number'] ?? $activeContract['id']) : null,
            'eligibility_status' => $eligibilityStatus,
            'eligibility_reason' => $activeContract 
                ? null 
                : $this->getEligibilityReasonForSummary($eligibilityStatus, $contracts)
        ];
    }
    
    /**
     * Get eligibility reason for summary (when no active contract)
     */
    private function getEligibilityReasonForSummary(string $status, $contracts): ?array
    {
        switch ($status) {
            case 'waiting_receipt':
                $contract = $contracts->first(function ($c) {
                    return ($c['eligibility_status'] ?? '') === 'waiting_receipt';
                });
                return $contract['eligibility_reason'] ?? [
                    'en' => 'Receipt upload required to activate contract',
                    'ar' => 'مطلوب رفع الإيصال لتفعيل العقد'
                ];
                
            case 'receipt_overdue':
                return [
                    'en' => 'Receipt upload deadline has passed. Please contact support.',
                    'ar' => 'انتهت مهلة رفع الإيصال. يرجى الاتصال بالدعم.'
                ];
                
            case 'not_signed':
                return [
                    'en' => 'Contract must be signed via Nafath before accessing payments',
                    'ar' => 'يجب توقيع العقد عبر نفاذ قبل الوصول إلى المدفوعات'
                ];
                
            case 'pending_approval':
                return [
                    'en' => 'Contract is pending admin approval',
                    'ar' => 'العقد قيد انتظار موافقة الإدارة'
                ];
                
            case 'denied':
                return [
                    'en' => 'Contract was rejected. Please contact support for assistance.',
                    'ar' => 'تم رفض العقد. يرجى الاتصال بالدعم للمساعدة.'
                ];
                
            default:
                return [
                    'en' => 'Unable to access payments. Please contact support.',
                    'ar' => 'غير قادر على الوصول إلى المدفوعات. يرجى الاتصال بالدعم.'
                ];
        }
    }
    
    /**
     * Get contract creation guidance
     * aziz: Determines if user can create contracts and what's needed 💀
     */
    private function getCreationGuidance($user)
    {
        $checklist = [];
        
        // Check profile completion
        $profileComplete = !empty($user->phone) && !empty($user->region);
        $checklist[] = [
            'item' => 'Profile complete',
            'item_ar' => 'الملف الشخصي مكتمل',
            'status' => $profileComplete,
            'action_url' => $profileComplete ? null : '/dashboard/profile',
        ];
        
        // Check documents
        $ibanDoc = \App\Models\PortalLogisticeDocument::where('user_id', $user->id)
            ->where('type', 'iban_doc')
            ->where('status', \App\Models\PortalLogisticeDocument::STATUS_APPROVED)
            ->exists();
        
        $checklist[] = [
            'item' => 'IBAN document uploaded',
            'item_ar' => 'تم رفع مستند الآيبان',
            'status' => $ibanDoc,
            'action_url' => $ibanDoc ? null : '/dashboard/profile',
        ];
        
        $nationalAddressDoc = \App\Models\PortalLogisticeDocument::where('user_id', $user->id)
            ->where('type', 'national_address_doc')
            ->where('status', \App\Models\PortalLogisticeDocument::STATUS_APPROVED)
            ->exists();
        
        $checklist[] = [
            'item' => 'National Address document uploaded',
            'item_ar' => 'تم رفع مستند العنوان الوطني',
            'status' => $nationalAddressDoc,
            'action_url' => $nationalAddressDoc ? null : '/dashboard/profile',
        ];
        
        // Check if can create selling contract
        $canCreateSelling = $profileComplete && $ibanDoc && $nationalAddressDoc;
        
        // Check if can create rental contract
        $hasApprovedSelling = PortalLogistice::where('user_id', $user->id)
            ->where('contract_type', 'selling')
            ->where('status', PortalLogistice::STATUS_APPROVED)
            ->whereNotNull('receipt_uploaded_at')
            ->exists();
        
        $canCreateRental = $canCreateSelling && $hasApprovedSelling;
        
        $reason = null;
        if (!$canCreateSelling) {
            $missing = array_filter($checklist, fn($item) => !$item['status']);
            $reason = count($missing) > 0 
                ? 'Complete your profile and upload required documents'
                : 'Profile incomplete';
            $reasonAr = count($missing) > 0
                ? 'أكمل ملفك الشخصي وارفع المستندات المطلوبة'
                : 'الملف الشخصي غير مكتمل';
        } elseif (!$canCreateRental) {
            $reason = 'You need to complete a selling contract first';
            $reasonAr = 'تحتاج إلى إكمال عقد بيع أولاً';
        }
        
        return [
            'can_create_selling' => $canCreateSelling,
            'can_create_rental' => $canCreateRental,
            'reason' => $reason,
            'reason_ar' => $reasonAr ?? null,
            'checklist' => $checklist,
            'estimated_approval_time' => '24-48 hours',
            'estimated_approval_time_ar' => '24-48 ساعة',
        ];
    }

    /**
     * Get Contract Receipt Status
     * GET /portallogistice/contracts/{id}/receipt-status
     */
    public function getReceiptStatus(Request $request, $id)
    {
        $user = $request->user();

        $contract = PortalLogistice::where('id', $id)
            ->where('user_id', $user->id)
            ->where('contract_type', 'selling')
            ->first();

        if (!$contract) {
            return response()->json([
                'success' => false,
                'message' => 'العقد غير موجود أو غير ملكك',
                'message_en' => 'Contract not found or does not belong to you'
            ], 404);
        }

        // Check if contract is approved
        if ($contract->status != PortalLogistice::STATUS_APPROVED) {
            return response()->json([
                'success' => false,
                'message' => 'العقد غير معتمد بعد',
                'message_en' => 'Contract is not approved yet'
            ], 422);
        }

        $canUpload = true;
        $receiptUploadStatus = $contract->receipt_upload_status ?? 'pending';
        $receiptUploadedAt = $contract->receipt_uploaded_at;
        $approvedAt = $contract->approved_at;
        $receiptUploadDeadline = $contract->receipt_upload_deadline;
        
        $hoursRemaining = null;
        $isOverdue = false;
        $warningMessage = null;
        $warningMessageAr = null;

        if ($receiptUploadDeadline) {
            $now = now();
            $hoursRemaining = max(0, $now->diffInHours($receiptUploadDeadline, false));
            $isOverdue = $receiptUploadDeadline->isPast() && !$receiptUploadedAt;

            if ($isOverdue) {
                $warningMessage = 'Receipt upload deadline has passed. You can still upload but contract activation may be delayed.';
                $warningMessageAr = 'انتهت مهلة رفع الإيصال. يمكنك الرفع ولكن قد يتأخر تفعيل العقد.';
            } elseif ($hoursRemaining < 24 && $hoursRemaining > 0) {
                $warningMessage = 'Receipt upload deadline is approaching. Please upload within ' . $hoursRemaining . ' hours.';
                $warningMessageAr = 'مهلة رفع الإيصال تقترب. يرجى الرفع خلال ' . $hoursRemaining . ' ساعة.';
            }
        }

        // If receipt already uploaded and approved, can't upload again
        if ($receiptUploadedAt && $receiptUploadStatus === 'uploaded') {
            $canUpload = false;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'contract_id' => (int)$contract->id,
                'contract_type' => $contract->contract_type,
                'can_upload' => $canUpload,
                'receipt_upload_status' => $receiptUploadStatus,
                'receipt_uploaded_at' => $receiptUploadedAt ? $receiptUploadedAt->format('Y-m-d H:i:s') : null,
                'approved_at' => $approvedAt ? $approvedAt->format('Y-m-d H:i:s') : null,
                'receipt_upload_deadline' => $receiptUploadDeadline ? $receiptUploadDeadline->format('Y-m-d H:i:s') : null,
                'hours_remaining' => $hoursRemaining,
                'is_overdue' => $isOverdue,
                'warning_message' => $warningMessage,
                'warning_message_ar' => $warningMessageAr,
            ]
        ], 200);
    }
    /**
     * Admin Logout
     * Aziz: admins can logout too - revoke that token 🚪
     */
    public function adminLogout(Request $request)
    {
        $user = $request->user();
        $bearerToken = $request->bearerToken();
        
        // Aziz: try to get token via relationship first (standard Passport flow) 🎯
        $token = $user->token();
        
        // Aziz: if token() returns null (JWT auth flow), find token manually from bearer token 🔍
        if (!$token && $bearerToken) {
            // Aziz: try to find token by ID (for non-JWT tokens) or decode JWT to get token ID 📝
            if (strpos($bearerToken, '.') !== false) {
                // Aziz: JWT token - decode to get jti (token ID) from payload 🎫
                try {
                    $parts = explode('.', $bearerToken);
                    if (count($parts) === 3) {
                        $payload = json_decode(base64_decode($parts[1]), true);
                        $jti = $payload['jti'] ?? null;
                        if ($jti) {
                            // Aziz: Passport stores token ID as hash, try both direct and hashed lookup 🔑
                            $token = Token::where('id', $jti)
                                ->orWhere('id', hash('sha256', $jti))
                                ->where('user_id', $user->id)
                                ->where('revoked', false)
                                ->first();
                        }
                    }
                } catch (\Exception $e) {
                    Log::debug('PortalLogisticeAuth: Failed to decode JWT for admin logout', [
                        'error' => $e->getMessage()
                    ]);
                }
            } else {
                // Aziz: non-JWT token - lookup by token ID directly 🔑
                $token = Token::where('id', $bearerToken)
                    ->where('user_id', $user->id)
                    ->where('revoked', false)
                    ->first();
            }
        }
        
        // Aziz: if still no token found, revoke all active tokens for this admin (complete logout) 🚪
        if (!$token) {
            Token::where('user_id', $user->id)
                ->where('revoked', false)
                ->update(['revoked' => true]);
        } else {
            $token->revoke();
        }
        
        Auth::guard('admin')->logout();

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الخروج بنجاح',
        ], 200);
    }

    /**
     * Update FCM Token
     * PUT /portallogistice/fcm-token
     * 
     * Allows portal logistics users to update their FCM token for push notifications
     */
    /**
     * Get Contract Prices (Public Endpoint)
     * Returns current selling and rental prices from contract settings
     * Frontend can use this to display prices before contract creation
     */
    public function getContractPrices(Request $request)
    {
        try {
            $settings = PortalLogisticeContractSettings::getSettings();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'selling_price' => (float) $settings->selling_price,
                    'rental_price' => (float) $settings->rental_price,
                ],
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to get contract prices', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'فشل جلب أسعار العقود',
            ], 500);
        }
    }

    public function updateFcmToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fcm_token' => 'required|string|min:50',
        ], [
            'fcm_token.required' => 'رمز FCM مطلوب',
            'fcm_token.string' => 'رمز FCM يجب أن يكون نصاً',
            'fcm_token.min' => 'رمز FCM غير صحيح',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }

        try {
            $user = $request->user();
            $fcmToken = $request->fcm_token;

            // Reject placeholder/invalid tokens
            if ($fcmToken === '@' || $fcmToken === 'null' || trim($fcmToken) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'رمز FCM غير صحيح',
                    'message_en' => 'Invalid FCM token provided'
                ], 400);
            }

            // Update FCM token
            $user->fcm_token = $fcmToken;
            $user->save();

            Log::info('FCM token updated for portal logistics user', [
                'user_id' => $user->id,
                'national_id' => $user->national_id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث رمز FCM بنجاح',
                'message_en' => 'FCM token updated successfully'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to update FCM token', [
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث رمز FCM',
                'message_en' => 'An error occurred while updating FCM token'
            ], 500);
        }
    }
}
