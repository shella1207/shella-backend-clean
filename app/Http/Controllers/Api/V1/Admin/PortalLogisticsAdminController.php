<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalLogistice;
use App\Models\PortalLogisticeUser;
use App\Models\PortalLogisticePayment;
use App\Models\PortalLogisticeNotification;
use App\Models\PortalLogisticeContractSettings;
use App\Models\PortalLogisticeDocument;
use App\Services\PortalLogistice\ContractorInfoPdfService;
use App\Mail\PortalLogisticeNotificationMail;
use App\Mail\PortalLogisticeLoginCredentialsMail;
use App\Mail\AdminCustomEmail;
use App\Models\PortalLogisticeEmailTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Carbon\Carbon;

// Aziz: Admin API controller for managing portal logistics users and contracts - full CRUD power 💪
class PortalLogisticsAdminController extends Controller
{
    /**
     * Get Dashboard Statistics
     * Aziz: admins need to see the big picture - stats for dashboard 📊
     * Fixed: separate user accounts from contracts 🔧
     */
    public function dashboardStats(Request $request)
    {
        // Users are now in portal_logistice_users table
        $totalUsers = PortalLogisticeUser::count();

        // Contracts are in portal_logistices table (no contract_type = NULL check needed)
        $totalContracts = PortalLogistice::count();
        
        $pendingContracts = PortalLogistice::whereNull('status')->count();
        $approvedContracts = PortalLogistice::where('status', 1)->count();
        $deniedContracts = PortalLogistice::where('status', 0)->count();
        
        $sellingContracts = PortalLogistice::where('contract_type', 'selling')->count();
        $rentalContracts = PortalLogistice::where('contract_type', 'rental')->count();
        
        // Active users are in portal_logistice_users with is_active = true
        $activeUsers = PortalLogisticeUser::where('is_active', true)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_users' => $totalUsers,
                'total_contracts' => $totalContracts,
                'pending_contracts' => $pendingContracts,
                'approved_contracts' => $approvedContracts,
                'denied_contracts' => $deniedContracts,
                'selling_contracts' => $sellingContracts,
                'rental_contracts' => $rentalContracts,
                'active_users' => $activeUsers,
            ]
        ], 200);
    }

    /**
     * List All Users (Unique by national_id)
     * Aziz: list all unique users - one per national_id 📋
     * Fixed: only get user accounts (contract_type = NULL), count contracts separately 🔧
     */
    public function listUsers(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status'); // active, inactive, all
        $perPage = $request->query('per_page', 15);

        // Get users from portal_logistice_users table
        $query = PortalLogisticeUser::query()
            ->selectRaw('portal_logistice_users.*')
            ->selectRaw('(SELECT COUNT(*) FROM portal_logistices WHERE portal_logistices.user_id = portal_logistice_users.id) as contract_count')
            ->selectRaw('(SELECT MAX(created_at) FROM portal_logistices WHERE portal_logistices.user_id = portal_logistice_users.id) as last_contract_date');

        // Search filter
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('family_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%");
            });
        }
        
        // Status filter
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }
        
        // Get total count for pagination
        $total = $query->count();
        
        // Order and paginate main query
        $users = $query->orderBy('last_contract_date', 'desc')
            ->skip(($request->query('page', 1) - 1) * $perPage)
            ->take($perPage)
            ->get()
            ->map(function ($user) {
            return [
                'national_id' => $user->national_id,
                'email' => $user->email,
                'phone' => $user->phone,
                    'full_name' => $user->full_name,
                'first_name' => $user->first_name,
                'family_name' => $user->family_name,
                'is_active' => (bool) $user->is_active,
                'max_contracts_allowed' => $user->max_contracts_allowed,
                'contract_count' => (int) $user->contract_count,
                'last_contract_date' => $user->last_contract_date ? \Carbon\Carbon::parse($user->last_contract_date)->format('Y-m-d H:i:s') : null,
                'last_login_at' => $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->format('Y-m-d H:i:s') : null,
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
            ];
        });

        $currentPage = $request->query('page', 1);
        $lastPage = ceil($total / $perPage);
        $offset = ($currentPage - 1) * $perPage;

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $users,
                'current_page' => (int) $currentPage,
                'last_page' => $lastPage,
                'per_page' => (int) $perPage,
                'total' => $total,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => min($offset + $perPage, $total),
            ]
        ], 200);
    }

    /**
     * Get User Details with All Contracts
     * Aziz: get user info + all their contracts - full user profile 📄
     * Fixed: get user account (contract_type = NULL) and contracts separately 🔧
     */
    public function getUserDetails(Request $request, $nationalId)
    {
        // Get user account from portal_logistice_users table
        $user = PortalLogisticeUser::where('national_id', $nationalId)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'المستخدم غير موجود',
            ], 404);
        }

        // Get all contracts for this user via user_id relationship
        $contracts = PortalLogistice::where('user_id', $user->id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($contract) use ($user) {
                $linkedContract = null;
                
                // Aziz: get linked contract (rental if selling, selling if rental) 🔗
                if ($contract->contract_type === 'selling' && $contract->linked_rental_contract_id) {
                    $linkedContract = PortalLogistice::find($contract->linked_rental_contract_id);
                } elseif ($contract->contract_type === 'rental' && $contract->linked_selling_contract_id) {
                    $linkedContract = PortalLogistice::find($contract->linked_selling_contract_id);
                }
                
                $contractData = [
                    'id' => $contract->id,
                    'contract_number' => $contract->contract_number ?? $contract->id, // User-friendly sequential number (fallback to id if not set)
                    'national_id' => $contract->national_id ?? $user->national_id, // Denormalized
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
                ];
                
                // Add linked contract info if exists
                if ($linkedContract) {
                    $contractData['linked_contract'] = [
                        'id' => $linkedContract->id,
                        'contract_number' => $linkedContract->contract_number ?? $linkedContract->id, // User-friendly sequential number
                        'contract_type' => $linkedContract->contract_type,
                        'contract_type_ar' => $linkedContract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار',
                        'status' => $linkedContract->status === null ? 'pending' : ($linkedContract->status == 1 ? 'approved' : 'denied'),
                        'contract_download_url' => $linkedContract->signed_contract_path
                            ? url('/api/v1/portallogistice/download-contract/' . $linkedContract->id . '?national_id=' . ($linkedContract->national_id ?? $user->national_id))
                            : null,
                    ];
                }
                
                return $contractData;
            });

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
                    'birth_date' => $user->birth_date?->format('Y-m-d'),
                    'region' => $user->region,
                    'national_address_email' => $user->national_address_email,
                    'bank_name' => $user->bank_name,
                    'iban' => $user->iban,
                    'is_active' => $user->is_active,
                    'max_contracts_allowed' => $user->max_contracts_allowed,
                    'last_login_at' => $user->last_login_at?->format('Y-m-d H:i:s'),
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                ],
                'contracts' => $contracts,
                'total_contracts' => $contracts->count(),
            ]
        ], 200);
    }

    /**
     * Create User Account
     * Aziz: admins create user accounts with minimal required fields - email OR national_id OR phone + password 👤
     * Fixed: create user account with contract_type = NULL 🔧
     */
    public function createUser(Request $request)
    {
        // Aziz: custom validation - at least one of email or phone must be provided (national_id can be null on first creation) 🎯
        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|max:191|unique:portal_logistice_users,email',
            'national_id' => 'nullable|string|min:10|max:191|unique:portal_logistice_users,national_id',
            'phone' => 'nullable|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:20|unique:portal_logistice_users,phone',
            'password' => 'required|string|min:6',
            'max_contracts_allowed' => 'nullable|integer|min:0',
            // Aziz: all other fields are optional with defaults 📋
            'first_name' => 'nullable|string|max:100',
            'family_name' => 'nullable|string|max:100',
            'father_name' => 'nullable|string|max:100',
            'grandfather_name' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'region' => 'nullable|string|max:191',
            'national_address_email' => 'nullable|string|max:191',
            'bank_name' => 'nullable|string|max:191',
            'iban' => 'nullable|string|max:191',
            'is_active' => 'nullable|boolean',
            'send_email' => 'nullable|boolean',
        ], [
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل',
            'email.email' => 'البريد الإلكتروني غير صحيح',
            'email.unique' => 'البريد الإلكتروني مستخدم بالفعل',
            'national_id.unique' => 'رقم الهوية الوطنية مستخدم بالفعل',
            'phone.regex' => 'رقم الهاتف غير صحيح',
            'phone.unique' => 'رقم الهاتف مستخدم بالفعل',
            'max_contracts_allowed.integer' => 'عدد العقود المسموح بها يجب أن يكون رقماً',
            'max_contracts_allowed.min' => 'عدد العقود المسموح بها يجب أن يكون 0 أو أكثر',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator->errors())
            ], 422);
        }

        // Aziz: check that at least one identifier is provided (email OR phone) - national_id can be null on first creation 🔍
        if (empty($request->email) && empty($request->phone)) {
            return response()->json([
                'success' => false,
                'message' => 'يجب توفير البريد الإلكتروني أو رقم الهاتف',
                'errors' => [
                    ['code' => 'identifier_required', 'message' => 'At least one identifier (email or phone) is required. National ID can be set later.']
                ]
            ], 422);
        }

        // Check if user account already exists by any identifier in portal_logistice_users
        $existingUser = PortalLogisticeUser::where(function($query) use ($request) {
                if (!empty($request->national_id)) {
                    $query->where('national_id', $request->national_id);
                }
                if (!empty($request->email)) {
                    $query->orWhere('email', $request->email);
                }
                if (!empty($request->phone)) {
                    $query->orWhere('phone', $request->phone);
                }
            })
            ->first();
            
        if ($existingUser) {
            return response()->json([
                'success' => false,
                'message' => 'المستخدم موجود بالفعل',
            ], 422);
        }

        // Create user account in portal_logistice_users table
        // Aziz: national_id can be null on first creation - user must set it later 📝
        $user = PortalLogisticeUser::create([
            'national_id' => $request->national_id, // Can be null on first creation
            'email' => $request->email ?? null,
            'phone' => $request->phone ?? null,
            'password' => Hash::make($request->password),
            'first_name' => $request->first_name ?? 'Unknown',
            'family_name' => $request->family_name ?? 'Unknown',
            'father_name' => $request->father_name ?? null,
            'grandfather_name' => $request->grandfather_name ?? null,
            'birth_date' => $request->birth_date ?? null,
            'region' => $request->region ?? null,
            'national_address_email' => $request->national_address_email ?? null,
            'bank_name' => $request->bank_name ?? null,
            'iban' => $request->iban ?? null,
            'is_active' => $request->is_active ?? true,
            'max_contracts_allowed' => $request->max_contracts_allowed, // NULL = unlimited
        ]);

        // Send login credentials email if requested and user has email
        $sendEmail = $request->has('send_email') ? (bool)$request->send_email : false;
        if ($sendEmail && !empty($user->email)) {
            try {
                Mail::to($user->email)->send(new PortalLogisticeLoginCredentialsMail($user, $request->password));
                
                \Log::info('Login credentials email sent successfully', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                ]);
            } catch (\Exception $e) {
                \Log::error('Failed to send login credentials email', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                // Don't fail the request if email fails, just log it
            }
        } elseif ($sendEmail && empty($user->email)) {
            \Log::warning('Email sending requested but user has no email address', [
                'user_id' => $user->id,
                'phone' => $user->phone,
                'national_id' => $user->national_id,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء الحساب بنجاح',
            'data' => [
                'id' => $user->id,
                'national_id' => $user->national_id,
                'email' => $user->email,
                'phone' => $user->phone,
                'full_name' => $user->full_name,
                'is_active' => $user->is_active,
                'max_contracts_allowed' => $user->max_contracts_allowed,
            ]
        ], 201);
    }

    /**
     * Update User Account
     * Aziz: admins can update user info - but not password (use separate endpoint) ✏️
     * Fixed: update user account (contract_type = NULL) 🔧
     */
    public function updateUser(Request $request, $id)
    {
        // Get user account from portal_logistice_users table
        // Can be identified by ID or national_id (for backward compatibility)
        $user = null;
        if (is_numeric($id)) {
            // Try by ID first
            $user = PortalLogisticeUser::find($id);
        }
        
        // If not found by ID, try by national_id (for backward compatibility)
        if (!$user) {
            $user = PortalLogisticeUser::where('national_id', $id)->first();
        }

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'المستخدم غير موجود',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'national_id' => 'sometimes|string|min:10|max:191|unique:portal_logistice_users,national_id,' . $user->id,
            'first_name' => 'sometimes|string|max:100',
            'family_name' => 'sometimes|string|max:100',
            'father_name' => 'sometimes|string|max:100',
            'grandfather_name' => 'sometimes|string|max:100',
            'email' => 'sometimes|email|unique:portal_logistice_users,email,' . $user->id,
            'phone' => 'sometimes|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:20|unique:portal_logistice_users,phone,' . $user->id,
            'birth_date' => 'sometimes|date',
            'region' => 'sometimes|string',
            'national_address_email' => 'sometimes|string',
            'bank_name' => 'sometimes|string',
            'iban' => 'sometimes|string',
            'is_active' => 'sometimes|boolean',
            'max_contracts_allowed' => 'sometimes|integer|min:0|nullable',
        ], [
            'national_id.unique' => 'رقم الهوية الوطنية مستخدم بالفعل',
            'national_id.min' => 'رقم الهوية الوطنية يجب أن يكون 10 أحرف على الأقل',
            'email.unique' => 'البريد الإلكتروني مستخدم بالفعل',
            'phone.unique' => 'رقم الهاتف مستخدم بالفعل',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator->errors())
            ], 422);
        }

        // Update user account in portal_logistice_users table
        $updateData = $request->only([
            'national_id', 'first_name', 'family_name', 'father_name', 'grandfather_name',
            'email', 'phone', 'birth_date', 'region',
            'national_address_email', 'bank_name', 'iban', 'is_active', 'max_contracts_allowed'
        ]);
        
        // Aziz: national_id must be set on update if it's currently null 🔒
        if ($request->has('national_id') && empty($user->national_id) && empty($request->national_id)) {
            return response()->json([
                'success' => false,
                'message' => 'يجب تحديد رقم الهوية الوطنية عند التحديث',
                'errors' => [
                    ['code' => 'national_id_required', 'message' => 'National ID must be set when updating a user that doesn\'t have one']
                ]
            ], 422);
        }
        
        $user->update($updateData);
        $user->refresh();

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث البيانات بنجاح',
            'data' => [
                'id' => $user->id,
                'national_id' => $user->national_id,
                'email' => $user->email,
                'phone' => $user->phone,
                'full_name' => $user->full_name,
                'is_active' => $user->is_active,
            ]
        ], 200);
    }

    /**
     * Update User Password
     * Aziz: separate endpoint for password updates - security best practice 🔐
     */
    public function updateUserPassword(Request $request, $nationalId)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|string|min:6',
        ], [
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator->errors())
            ], 422);
        }

        // Update password in portal_logistice_users table
        $user = PortalLogisticeUser::where('national_id', $nationalId)->first();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'المستخدم غير موجود',
            ], 404);
        }
        
        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث كلمة المرور بنجاح',
        ], 200);
    }

    /**
     * Activate/Deactivate User
     * Aziz: toggle user account status - activate or deactivate 🚫✅
     * Fixed: update user account (contract_type = NULL) and all contracts 🔧
     */
    public function toggleUserStatus(Request $request, $nationalId)
    {
        // Get user account from portal_logistice_users table
        $user = PortalLogisticeUser::where('national_id', $nationalId)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'المستخدم غير موجود',
            ], 404);
        }

        $isActive = $request->input('is_active', !$user->is_active);

        // Update status for user account only (contracts are separate entities)
        $user->update(['is_active' => $isActive]);

        return response()->json([
            'success' => true,
            'message' => $isActive ? 'تم تفعيل الحساب بنجاح' : 'تم تعطيل الحساب بنجاح',
            'data' => [
                'national_id' => $nationalId,
                'is_active' => $isActive,
            ]
        ], 200);
    }

    /**
     * List All Contracts
     * Aziz: list all contracts with filters - admins need to see everything 📋
     * Fixed: only show contracts (contract_type IS NOT NULL), not user accounts 🔧
     */
    public function listContracts(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status'); // pending, approved, denied, all
        $contractType = $request->query('contract_type'); // selling, rental, all
        $nationalId = $request->query('national_id');
        $receiptStatus = $request->query('receipt_status'); // pending, uploaded, overdue
        $perPage = $request->query('per_page', 15);

        // Get contracts with user relationship eager loaded
        $query = PortalLogistice::with('user');

        // Search filter - search in user data via relationship or contract national_id
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('national_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function($userQuery) use ($search) {
                      $userQuery->where('first_name', 'like', "%{$search}%")
                  ->orWhere('family_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($status === 'pending') {
            $query->whereNull('status');
        } elseif ($status === 'approved') {
            $query->where('status', 1);
        } elseif ($status === 'denied') {
            $query->where('status', 0);
        }

        // Contract type filter
        if ($contractType && in_array($contractType, ['selling', 'rental'])) {
            $query->where('contract_type', $contractType);
        }

        // National ID filter
        if ($nationalId) {
            $query->where('national_id', $nationalId);
        }

        // Receipt status filter - only applies to approved contracts
        if ($receiptStatus && in_array($receiptStatus, ['pending', 'uploaded', 'overdue'])) {
            // Only filter approved contracts (pending/denied contracts don't have receipt status)
            $query->where('status', PortalLogistice::STATUS_APPROVED);
            
            if ($receiptStatus === 'uploaded') {
                // Receipt has been uploaded
                $query->whereNotNull('receipt_uploaded_at');
            } elseif ($receiptStatus === 'pending') {
                // Receipt not uploaded yet, deadline not passed
                $query->whereNull('receipt_uploaded_at')
                      ->where('receipt_upload_deadline', '>', now());
            } elseif ($receiptStatus === 'overdue') {
                // Receipt not uploaded, deadline passed
                $query->whereNull('receipt_uploaded_at')
                      ->where('receipt_upload_deadline', '<=', now());
            }
        }

        $contracts = $query->orderBy('created_at', 'desc')->paginate($perPage);

        $contracts->getCollection()->transform(function ($contract) {
            $user = $contract->user; // Get user from relationship
            
            // Calculate receipt_upload_status dynamically
            $receiptUploadStatus = $this->calculateReceiptUploadStatus($contract);
            
            return [
                'id' => $contract->id,
                'contract_number' => $contract->contract_number ?? $contract->id, // User-friendly sequential number (fallback to id if not set)
                'national_id' => $contract->national_id ?? ($user ? $user->national_id : null),
                'contract_type' => $contract->contract_type,
                'contract_type_ar' => $contract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار',
                'status' => $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied'),
                'status_ar' => $contract->status === null ? 'قيد المراجعة' : ($contract->status == 1 ? 'مقبول' : 'مرفوض'),
                'applicant_name' => $user ? $user->full_name : 'Unknown',
                'email' => $user ? $user->email : null,
                'phone' => $user ? $user->phone : null,
                'amount' => $contract->amount,
                'region' => $user ? $user->region : null,
                'contract_signed' => $contract->signed_contract_path ? true : false,
                'application_date' => $contract->created_at->format('Y-m-d'),
                'contract_download_url' => $contract->signed_contract_path
                    ? url('/api/v1/portallogistice/download-contract/' . $contract->id . '?national_id=' . ($contract->national_id ?? ($user ? $user->national_id : '')))
                    : null,
                // Receipt tracking fields
                'approved_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : null,
                'receipt_upload_deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                'receipt_uploaded_at' => $contract->receipt_uploaded_at ? $contract->receipt_uploaded_at->format('Y-m-d H:i:s') : null,
                'receipt_upload_status' => $receiptUploadStatus,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $contracts
        ], 200);
    }

    /**
     * Calculate receipt upload status dynamically based on current state
     * 
     * @param PortalLogistice $contract
     * @return string|null 'pending'|'uploaded'|'overdue'|null
     */
    private function calculateReceiptUploadStatus($contract)
    {
        // If contract is not approved, no receipt status
        if ($contract->status !== PortalLogistice::STATUS_APPROVED) {
            return null;
        }
        
        // If receipt is uploaded, status is 'uploaded'
        if ($contract->receipt_uploaded_at) {
            return 'uploaded';
        }
        
        // If no deadline set, return null (shouldn't happen for approved selling contracts)
        if (!$contract->receipt_upload_deadline) {
            return null;
        }
        
        // Check if deadline has passed
        if (now()->greaterThan($contract->receipt_upload_deadline)) {
            return 'overdue';
        }
        
        // Otherwise, it's pending
        return 'pending';
    }

    /**
     * Get Contract Details
     * Aziz: get full contract details - everything about one contract 📄
     */
    public function getContractDetails(Request $request, $id)
    {
        $contract = PortalLogistice::with('user')->find($id);

        if (!$contract) {
            return response()->json([
                'success' => false,
                'message' => 'العقد غير موجود',
            ], 404);
        }

        $user = $contract->user; // Get user from relationship
        
        // Calculate receipt_upload_status dynamically
        $receiptUploadStatus = $this->calculateReceiptUploadStatus($contract);

        return response()->json([
            'success' => true,
            'data' => [
                'contract' => [
                'id' => $contract->id,
                    'contract_number' => $contract->contract_number ?? $contract->id, // User-friendly sequential number (fallback to id if not set)
                    'national_id' => $contract->national_id ?? ($user ? $user->national_id : null),
                'contract_type' => $contract->contract_type,
                'contract_type_ar' => $contract->contract_type === 'selling' ? 'عقد بيع' : 'عقد إيجار',
                'status' => $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied'),
                'status_ar' => $contract->status === null ? 'قيد المراجعة' : ($contract->status == 1 ? 'مقبول' : 'مرفوض'),
                'amount' => $contract->amount,
                'contract_signed' => $contract->signed_contract_path ? true : false,
                'signed_contract_path' => $contract->signed_contract_path,
                'application_date' => $contract->created_at->format('Y-m-d H:i:s'),
                'contract_download_url' => $contract->signed_contract_path
                        ? url('/api/v1/portallogistice/download-contract/' . $contract->id . '?national_id=' . ($contract->national_id ?? ($user ? $user->national_id : '')))
                    : null,
                // Receipt tracking fields
                'approved_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : null,
                'receipt_upload_deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                'receipt_uploaded_at' => $contract->receipt_uploaded_at ? $contract->receipt_uploaded_at->format('Y-m-d H:i:s') : null,
                'receipt_upload_status' => $receiptUploadStatus,
                ],
                'user' => $user ? [
                    'id' => $user->id,
                    'national_id' => $user->national_id,
                    'first_name' => $user->first_name,
                    'family_name' => $user->family_name,
                    'father_name' => $user->father_name,
                    'grandfather_name' => $user->grandfather_name,
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'birth_date' => $user->birth_date?->format('Y-m-d'),
                    'region' => $user->region,
                    'national_address_email' => $user->national_address_email,
                    'bank_name' => $user->bank_name,
                    'iban' => $user->iban,
                    'is_active' => $user->is_active,
                ] : null,
            ]
        ], 200);
    }

    /**
     * Approve/Deny Contract
     * Aziz: admins approve or deny contracts - power move 💪
     */
    public function updateContractStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:' . PortalLogistice::STATUS_APPROVED . ',' . PortalLogistice::STATUS_DENIED, // 1 = approved, 0 = denied
            'denial_reason' => 'required_if:status,' . PortalLogistice::STATUS_DENIED . '|string|max:1000',
            'send_email' => 'boolean',
        ], [
            'status.required' => 'الحالة مطلوبة',
            'status.in' => 'الحالة غير صحيحة',
            'denial_reason.required_if' => 'سبب الرفض مطلوب عند رفض العقد',
            'denial_reason.string' => 'سبب الرفض يجب أن يكون نصاً',
            'denial_reason.max' => 'سبب الرفض يجب أن يكون أقل من 1000 حرف',
            'send_email.boolean' => 'حقل إرسال البريد الإلكتروني يجب أن يكون true أو false',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator->errors())
            ], 422);
        }

        $contract = PortalLogistice::find($id);

        if (!$contract) {
            return response()->json([
                'success' => false,
                'message' => 'العقد غير موجود',
            ], 404);
        }

        // Aziz: store old status for audit trail - track what changed 📊
        $oldStatus = $contract->status;
        $contract->status = $request->status;

        try {
            DB::beginTransaction();

            if ($request->status == PortalLogistice::STATUS_APPROVED) {
                // Set approved_at timestamp
                $contract->approved_at = now();
                $contract->denied_at = null;
                $contract->denial_reason = null;

                // If SELLING contract: Set receipt upload deadline (48 hours)
                if ($contract->contract_type === 'selling') {
                    $contract->receipt_upload_deadline = now()->addHours(48);
                    $contract->receipt_upload_status = 'pending';

                    // Create notification for user to upload receipt
                    $receiptNotification = PortalLogisticeNotification::create([
                        'user_id' => $contract->user_id,
                        'national_id' => $contract->national_id,
                        'type' => PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT,
                        'title' => 'رفع إيصال السداد',
                        'title_en' => 'Upload Payment Receipt',
                        'description' => 'يرجى رفع إيصال السداد للعقد رقم ' . $contract->id . ' خلال 48 ساعة',
                        'description_en' => 'Please upload payment receipt for contract #' . $contract->id . ' within 48 hours',
                        'priority' => PortalLogisticeNotification::PRIORITY_URGENT,
                        'deadline' => $contract->receipt_upload_deadline,
                        'status' => PortalLogisticeNotification::STATUS_PENDING,
                        'action_url' => '/dashboard/tasks?action=upload_receipt&contract_id=' . $contract->id,
                        'related_contract_id' => $contract->id,
                    ]);

                    // Send email notification (if admin chose to send)
                    $sendEmail = $request->has('send_email') ? (bool)$request->send_email : true; // Default to true if not specified
                    if ($sendEmail) {
                        try {
                            $user = $contract->user;
                            if ($user && $user->email) {
                                Mail::to($user->email)->send(new PortalLogisticeNotificationMail($receiptNotification));
                            }
                        } catch (\Exception $e) {
                            \Log::error('Failed to send receipt upload notification email', [
                                'notification_id' => $receiptNotification->id,
                                'user_id' => $contract->user_id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }

                // If RENTAL contract: DO NOT generate payment schedule here
                // Payment schedule is generated when the linked selling contract's receipt is approved
                // See: PortalLogisticeDocumentAdminController::approveDocument()
                // 
                // The 65-day period starts from when:
                // 1. User uploads wire receipt for selling contract
                // 2. Admin approves the receipt
                // Then: contract_starts_at = receipt_approved_at + 65 days
                // 
                // This ensures payments only start after user has completed payment and admin verified it
                if ($contract->contract_type === 'rental') {
                    // Just mark as approved - payment schedule will be generated when receipt is approved
                    // Do NOT set contract_starts_at here - it will be set when receipt is approved
                }

                // Create general approval notification
                $approvalNotification = PortalLogisticeNotification::create([
                    'user_id' => $contract->user_id,
                    'national_id' => $contract->national_id,
                    'type' => PortalLogisticeNotification::TYPE_CONTRACT_APPROVED,
                    'title' => 'تم اعتماد العقد',
                    'title_en' => 'Contract Approved',
                    'description' => 'تم اعتماد عقد ' . ($contract->contract_type === 'selling' ? 'البيع' : 'الإيجار') . ' رقم ' . $contract->id . ' بنجاح',
                    'description_en' => 'Contract #' . $contract->id . ' has been approved successfully',
                    'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
                    'status' => PortalLogisticeNotification::STATUS_PENDING,
                    'action_url' => '/dashboard/contracts',
                    'related_contract_id' => $contract->id,
                ]);

                // Generate contractor info PDF if all documents are approved
                $user = $contract->user;
                if ($user) {
                    $ibanApproved = PortalLogisticeDocument::where('user_id', $user->id)
                        ->where('type', 'iban_doc')
                        ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                        ->exists();
                        
                    $nationalAddressApproved = PortalLogisticeDocument::where('user_id', $user->id)
                        ->where('type', 'national_address_doc')
                        ->where('status', PortalLogisticeDocument::STATUS_APPROVED)
                        ->exists();
                    
                    // Generate PDF if both documents are approved
                    if ($ibanApproved && $nationalAddressApproved) {
                        try {
                            $pdfService = new ContractorInfoPdfService();
                            $pdfPath = $pdfService->generatePdf($user);
                            
                            if ($pdfPath) {
                                \Log::info('Contractor info PDF generated after contract approval', [
                                    'user_id' => $user->id,
                                    'contract_id' => $contract->id,
                                    'pdf_path' => $pdfPath
                                ]);
                            }
                        } catch (\Exception $e) {
                            \Log::error('Failed to generate contractor info PDF after contract approval', [
                                'user_id' => $user->id,
                                'contract_id' => $contract->id,
                                'error' => $e->getMessage()
                            ]);
                            // Don't fail the approval if PDF generation fails
                        }
                    }
                }

                // Send email notification (if admin chose to send)
                $sendEmail = $request->has('send_email') ? (bool)$request->send_email : true; // Default to true if not specified
                if ($sendEmail) {
                    try {
                        if ($user && $user->email) {
                            Mail::to($user->email)->send(new PortalLogisticeNotificationMail($approvalNotification));
                        }
                    } catch (\Exception $e) {
                        \Log::error('Failed to send contract approval notification email', [
                            'notification_id' => $approvalNotification->id,
                            'user_id' => $contract->user_id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }

            } elseif ($request->status == PortalLogistice::STATUS_DENIED) {
                // Set denied_at and denial_reason (required when denying)
                $contract->denied_at = now();
                $contract->denial_reason = $request->denial_reason; // Required field, validated above
                $contract->approved_at = null;

                // Create notification for user
                $denialNotification = PortalLogisticeNotification::create([
                    'user_id' => $contract->user_id,
                    'national_id' => $contract->national_id,
                    'type' => PortalLogisticeNotification::TYPE_CONTRACT_DENIED,
                    'title' => 'تم رفض العقد',
                    'title_en' => 'Contract Denied',
                    'description' => $contract->denial_reason,
                    'description_en' => $contract->denial_reason,
                    'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
                    'status' => PortalLogisticeNotification::STATUS_PENDING,
                    'action_url' => '/dashboard/contracts',
                    'related_contract_id' => $contract->id,
                ]);

                // Send email notification (if admin chose to send)
                $sendEmail = $request->has('send_email') ? (bool)$request->send_email : true; // Default to true if not specified
                if ($sendEmail) {
                    try {
                        $user = $contract->user;
                        if ($user && $user->email) {
                            Mail::to($user->email)->send(new PortalLogisticeNotificationMail($denialNotification));
                        }
                    } catch (\Exception $e) {
                        \Log::error('Failed to send contract denial notification email', [
                            'notification_id' => $denialNotification->id,
                            'user_id' => $contract->user_id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }

                // Send push notification to user's device
                try {
                    $user = $contract->user;
                    if ($user && $user->fcm_token) {
                        $notificationData = [
                            'title' => $denialNotification->title,
                            'description' => $denialNotification->description,
                            'image' => 'https://shellafood.com/public/assets/admin/img/logo.png',
                            'type' => 'portal_logistics_notification',
                            'notification_id' => (string)$denialNotification->id,
                            'action_url' => $denialNotification->action_url,
                            'related_contract_id' => $denialNotification->related_contract_id ? (string)$denialNotification->related_contract_id : '',
                        ];
                        
                        Helpers::send_push_notif_to_device(
                            $user->fcm_token,
                            $notificationData,
                            $denialNotification->action_url
                        );
                        
                        \Log::info('Push notification sent for contract denial', [
                            'notification_id' => $denialNotification->id,
                            'user_id' => $user->id,
                            'contract_id' => $contract->id,
                        ]);
                    } else {
                        \Log::warning('Cannot send push notification - user has no FCM token', [
                            'user_id' => $user->id ?? 'unknown',
                            'contract_id' => $contract->id,
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('Failed to send contract denial push notification', [
                        'notification_id' => $denialNotification->id,
                        'user_id' => $contract->user_id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $contract->save();

            // Invalidate overview cache for this user
            Cache::forget("portal_overview_user_{$contract->user_id}");

            DB::commit();

            // Aziz: audit trail - log who changed the status and when for security/compliance 🔍
            $admin = $request->user();
            $oldStatusText = $oldStatus === PortalLogistice::STATUS_PENDING ? 'pending' : ($oldStatus == PortalLogistice::STATUS_APPROVED ? 'approved' : 'denied');
            $newStatusText = $request->status == PortalLogistice::STATUS_APPROVED ? 'approved' : 'denied';
            
            \Log::info('Contract status changed by admin', [
                'contract_id' => $contract->id,
                'national_id' => $contract->national_id,
                'contract_type' => $contract->contract_type,
                'old_status' => $oldStatusText,
                'new_status' => $newStatusText,
                'admin_id' => $admin->id ?? 'unknown',
                'admin_email' => $admin->email ?? 'unknown',
                'changed_at' => now()->toDateTimeString(),
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => $request->status == PortalLogistice::STATUS_APPROVED ? 'تم قبول العقد بنجاح' : 'تم رفض العقد بنجاح',
                'data' => [
                    'id' => $contract->id,
                    'status' => $contract->status === PortalLogistice::STATUS_PENDING ? 'pending' : ($contract->status == PortalLogistice::STATUS_APPROVED ? 'approved' : 'denied'),
                    'status_ar' => $contract->status === PortalLogistice::STATUS_PENDING ? 'قيد المراجعة' : ($contract->status == PortalLogistice::STATUS_APPROVED ? 'مقبول' : 'مرفوض'),
                    'approved_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : null,
                    'receipt_upload_deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                    'contract_starts_at' => $contract->contract_starts_at ? $contract->contract_starts_at->format('Y-m-d H:i:s') : null,
                ]
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Contract status update error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث حالة العقد',
                'message_en' => 'An error occurred while updating contract status'
            ], 500);
        }
    }

    /**
     * Delete Contract
     * Aziz: admins can delete contracts - use with caution ⚠️
     * Fixed: added proper error handling and logging 🔧
     */
    public function deleteContract(Request $request, $id)
    {
        try {
            $contract = PortalLogistice::find($id);

            if (!$contract) {
                return response()->json([
                    'success' => false,
                    'message' => 'العقد غير موجود',
                ], 404);
            }

            // Aziz: log deletion attempt for audit trail 📝
            \Log::info('Admin deleting contract', [
                'contract_id' => $id,
                'national_id' => $contract->national_id,
                'contract_type' => $contract->contract_type,
                'admin_id' => $request->user()->id ?? 'unknown'
            ]);

            // Aziz: delete the contract - no soft deletes, permanent deletion 💀
            $contract->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف العقد بنجاح',
                'data' => [
                    'deleted_id' => $id,
                ]
            ], 200);
        } catch (\Exception $e) {
            // Aziz: catch any deletion errors - database constraints, etc. 🚨
            \Log::error('Failed to delete contract', [
                'contract_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل حذف العقد: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send Receipt Reminder to User
     * POST /api/v1/portallogistice/admin/contracts/{id}/send-receipt-reminder
     */
    public function sendReceiptReminder(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'send_email' => 'boolean',
            'message' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator->errors())
            ], 422);
        }

        $contract = PortalLogistice::find($id);

        if (!$contract || $contract->contract_type !== 'selling') {
            return response()->json([
                'success' => false,
                'message' => 'العقد غير موجود أو ليس عقد بيع',
            ], 404);
        }

        $daysOverdue = $contract->receipt_upload_deadline 
            ? now()->diffInDays($contract->receipt_upload_deadline) 
            : 0;

        // Create notification
        $notification = PortalLogisticeNotification::create([
            'user_id' => $contract->user_id,
            'national_id' => $contract->national_id,
            'type' => PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT,
            'title' => 'تذكير: رفع إيصال السداد',
            'title_en' => 'Reminder: Upload Payment Receipt',
            'description' => $request->message ?? ('يرجى رفع إيصال السداد للعقد رقم ' . $contract->contract_number . ' في أقرب وقت' . ($daysOverdue > 0 ? ' (متأخر ' . $daysOverdue . ' يوم)' : '')),
            'description_en' => $request->message ?? ('Please upload payment receipt for contract #' . $contract->contract_number . ' as soon as possible' . ($daysOverdue > 0 ? ' (' . $daysOverdue . ' days overdue)' : '')),
            'priority' => PortalLogisticeNotification::PRIORITY_URGENT,
            'deadline' => $contract->receipt_upload_deadline,
            'status' => PortalLogisticeNotification::STATUS_PENDING,
            'action_url' => '/dashboard/tasks?action=upload_receipt&contract_id=' . $contract->id,
            'related_contract_id' => $contract->id,
        ]);

        // Send email if requested
        $sendEmail = $request->has('send_email') ? (bool)$request->send_email : true;
        if ($sendEmail && $contract->user && $contract->user->email) {
            try {
                Mail::to($contract->user->email)->send(new PortalLogisticeNotificationMail($notification));
            } catch (\Exception $e) {
                \Log::error('Failed to send receipt reminder email', [
                    'contract_id' => $contract->id,
                    'user_id' => $contract->user_id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال التذكير بنجاح',
            'data' => [
                'notification_id' => $notification->id,
                'email_sent' => $sendEmail && $contract->user && $contract->user->email
            ]
        ], 200);
    }

    /**
     * Extend Receipt Deadline
     * POST /api/v1/portallogistice/admin/contracts/{id}/extend-receipt-deadline
     */
    public function extendReceiptDeadline(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'hours' => 'required|integer|min:1|max:168', // Max 7 days
            'send_email' => 'boolean',
        ], [
            'hours.required' => 'عدد الساعات مطلوب',
            'hours.integer' => 'عدد الساعات يجب أن يكون رقماً',
            'hours.min' => 'عدد الساعات يجب أن يكون على الأقل 1',
            'hours.max' => 'عدد الساعات يجب أن يكون على الأكثر 168 (7 أيام)',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator->errors())
            ], 422);
        }

        $contract = PortalLogistice::find($id);

        if (!$contract || $contract->contract_type !== 'selling') {
            return response()->json([
                'success' => false,
                'message' => 'العقد غير موجود أو ليس عقد بيع',
            ], 404);
        }

        // Extend deadline
        $contract->receipt_upload_deadline = now()->addHours($request->hours);
        $contract->receipt_upload_status = 'pending'; // Reset to pending
        $contract->save();

        // Create notification
        $notification = PortalLogisticeNotification::create([
            'user_id' => $contract->user_id,
            'national_id' => $contract->national_id,
            'type' => PortalLogisticeNotification::TYPE_UPLOAD_RECEIPT,
            'title' => 'تم تمديد الموعد النهائي',
            'title_en' => 'Deadline Extended',
            'description' => 'تم تمديد الموعد النهائي لرفع إيصال السداد للعقد رقم ' . $contract->contract_number . ' حتى ' . $contract->receipt_upload_deadline->format('Y-m-d H:i'),
            'description_en' => 'Deadline for uploading payment receipt for contract #' . $contract->contract_number . ' has been extended until ' . $contract->receipt_upload_deadline->format('Y-m-d H:i'),
            'priority' => PortalLogisticeNotification::PRIORITY_NORMAL,
            'deadline' => $contract->receipt_upload_deadline,
            'status' => PortalLogisticeNotification::STATUS_PENDING,
            'action_url' => '/dashboard/tasks?action=upload_receipt&contract_id=' . $contract->id,
            'related_contract_id' => $contract->id,
        ]);

        // Send email if requested
        $sendEmail = $request->has('send_email') ? (bool)$request->send_email : true;
        if ($sendEmail && $contract->user && $contract->user->email) {
            try {
                Mail::to($contract->user->email)->send(new PortalLogisticeNotificationMail($notification));
            } catch (\Exception $e) {
                \Log::error('Failed to send deadline extension email', [
                    'contract_id' => $contract->id,
                    'user_id' => $contract->user_id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تمديد الموعد النهائي بنجاح',
            'data' => [
                'new_deadline' => $contract->receipt_upload_deadline->format('Y-m-d H:i:s'),
                'hours_extended' => $request->hours,
                'notification_id' => $notification->id,
                'email_sent' => $sendEmail && $contract->user && $contract->user->email
            ]
        ], 200);
    }

    /**
     * Send Custom Email to Users
     * Admin can:
     * - Choose emails from database users (user_ids) OR enter any email(s) manually (emails)
     * - Write manual subject/body OR choose from template (template_id)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendCustomEmail(Request $request)
    {
        try {
            // Validation: either user_ids OR emails must be provided
            // Either template_id OR (subject + body) must be provided
            $validator = Validator::make($request->all(), [
                // Email selection: either user_ids OR emails (or both)
                'user_ids' => 'nullable|array',
                'user_ids.*' => 'required|integer|exists:portal_logistice_users,id',
                'emails' => 'nullable|array',
                'emails.*' => 'required|email:rfc,dns',
                
                // Content: either template_id OR (subject + body)
                'template_id' => 'nullable|integer|exists:portal_logistice_email_templates,id',
                'subject' => 'required_without:template_id|nullable|string|max:255',
                'body' => 'required_without:template_id|nullable|string',
                
                // Optional: template variables for replacement
                'template_variables' => 'nullable|array',
            ], [
                'user_ids.array' => 'يجب أن تكون معرفات المستخدمين مصفوفة',
                'user_ids.*.exists' => 'معرف مستخدم غير موجود',
                'emails.array' => 'يجب أن تكون عناوين البريد الإلكتروني مصفوفة',
                'emails.*.email' => 'عنوان البريد الإلكتروني غير صحيح',
                'template_id.exists' => 'القالب غير موجود',
                'subject.required_without' => 'الموضوع مطلوب عند عدم استخدام قالب',
                'body.required_without' => 'محتوى البريد الإلكتروني مطلوب عند عدم استخدام قالب',
                'template_variables.array' => 'متغيرات القالب يجب أن تكون مصفوفة',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'خطأ في التحقق من البيانات',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Validate that at least one email source is provided
            if (empty($request->user_ids) && empty($request->emails)) {
                return response()->json([
                    'success' => false,
                    'message' => 'يجب اختيار مستخدمين من قاعدة البيانات أو إدخال عنوان بريد إلكتروني واحد على الأقل',
                    'errors' => [
                        'user_ids' => ['يجب اختيار مستخدمين أو إدخال عناوين بريد إلكتروني'],
                        'emails' => ['يجب اختيار مستخدمين أو إدخال عناوين بريد إلكتروني'],
                    ]
                ], 422);
            }

            // Collect emails from user_ids
            $emails = [];
            if (!empty($request->user_ids)) {
                $users = PortalLogisticeUser::whereIn('id', $request->user_ids)
                    ->whereNotNull('email')
                    ->where('email', '!=', '')
                    ->pluck('email')
                    ->toArray();
                $emails = array_merge($emails, $users);
            }

            // Add manually entered emails
            if (!empty($request->emails)) {
                $emails = array_merge($emails, $request->emails);
            }

            // Remove duplicates and empty values
            $emails = array_unique(array_filter($emails));
            
            if (empty($emails)) {
                return response()->json([
                    'success' => false,
                    'message' => 'لم يتم العثور على عناوين بريد إلكتروني صالحة',
                ], 422);
            }

            $totalEmails = count($emails);

            // Get subject and body (from template or manual)
            $subject = null;
            $body = null;
            $template = null;

            if ($request->template_id) {
                // Use template
                $template = PortalLogisticeEmailTemplate::find($request->template_id);
                if (!$template || !$template->is_active) {
                    return response()->json([
                        'success' => false,
                        'message' => 'القالب غير موجود أو غير نشط',
                    ], 422);
                }

                $subject = $template->subject;
                $body = $template->body;

                // Replace template variables if provided
                if (!empty($request->template_variables)) {
                    $subject = $this->replaceTemplateVariables($subject, $request->template_variables);
                    $body = $this->replaceTemplateVariables($body, $request->template_variables);
                    
                    // Also replace English versions if they exist
                    if ($template->subject_en) {
                        $subjectEn = $this->replaceTemplateVariables($template->subject_en, $request->template_variables);
                        if ($subjectEn) {
                            $subject = $subject . ' | ' . $subjectEn;
                        }
                    }
                    if ($template->body_en) {
                        $bodyEn = $this->replaceTemplateVariables($template->body_en, $request->template_variables);
                        if ($bodyEn) {
                            $body = $body . "\n\n" . $bodyEn;
                        }
                    }
                } else {
                    // If no variables provided, use template as-is (variables will show as {variable_name})
                    if ($template->subject_en) {
                        $subject = $subject . ' | ' . $template->subject_en;
                    }
                    if ($template->body_en) {
                        $body = $body . "\n\n" . $template->body_en;
                    }
                }
            } else {
                // Use manual subject and body
                $subject = $request->subject;
                $body = $request->body;
            }

            // Queue emails for sending (runs in CLI context via queue workers, bypasses PHP-FPM SMTP auth restrictions)
            $queuedCount = 0;
            $adminId = $request->user()->id ?? null;
            $templateId = $template ? $template->id : null;

            foreach ($emails as $email) {
                try {
                    // Dispatch email to queue - will be processed by queue worker in CLI context
                    \App\Jobs\SendAdminCustomEmailJob::dispatch($subject, $body, $email, $adminId, $templateId);
                    $queuedCount++;
                    
                    \Log::info('Admin custom email queued for sending', [
                        'recipient' => $email,
                        'subject' => $subject,
                        'template_id' => $templateId,
                        'admin_id' => $adminId,
                    ]);
                } catch (\Exception $e) {
                    \Log::error('Failed to queue admin custom email', [
                        'recipient' => $email,
                        'subject' => $subject,
                        'error' => $e->getMessage(),
                        'error_class' => get_class($e),
                        'admin_id' => $adminId,
                    ]);
                }
            }

            // Audit log
            \Log::info('Admin queued custom bulk email', [
                'total_emails' => $totalEmails,
                'queued_count' => $queuedCount,
                'subject' => $subject,
                'template_id' => $templateId,
                'used_template' => $template ? true : false,
                'admin_id' => $adminId ?? 'unknown',
                'admin_email' => $request->user()->email ?? 'unknown',
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => "تم إضافة {$queuedCount} بريد إلكتروني إلى قائمة الانتظار للإرسال",
                'data' => [
                    'total_emails' => $totalEmails,
                    'queued_count' => $queuedCount,
                    'status' => 'queued',
                    'note' => 'Emails are being processed in the background. Check logs for delivery status.',
                    'used_template' => $template ? true : false,
                    'template_name' => $template ? $template->name : null,
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Failed to send custom email', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'admin_id' => $request->user()->id ?? 'unknown',
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل إرسال البريد الإلكتروني: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Replace template variables in text
     * 
     * @param string $text
     * @param array $variables
     * @return string
     */
    private function replaceTemplateVariables($text, $variables)
    {
        if (empty($text) || empty($variables)) {
            return $text;
        }

        foreach ($variables as $key => $value) {
            // Replace {variable_name} with actual value
            $text = str_replace('{' . $key . '}', $value, $text);
        }

        return $text;
    }

    /**
     * Get Contract Template Settings
     * Returns the contract template settings (motor_year, motor_model, rental_ownership_percentage)
     */
    public function getTemplateSettings(Request $request)
    {
        \Log::info('getTemplateSettings method called', ['request_uri' => $request->getRequestUri()]);
        try {
            $settings = PortalLogisticeContractSettings::getSettings();

            return response()->json([
                'success' => true,
                'data' => [
                    'motor_year' => $settings->motor_year,
                    'motor_model' => $settings->motor_model,
                    'rental_ownership_percentage' => $settings->rental_ownership_percentage,
                    'selling_price' => (float) $settings->selling_price,
                    'rental_price' => (float) $settings->rental_price,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to get contract template settings', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل جلب إعدادات نموذج العقد: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update Contract Settings
     * Updates the contract template settings (motor_year, motor_model, rental_ownership_percentage)
     */
    public function updateContractSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'motor_year' => 'required|string|max:10',
            'motor_model' => 'required|string|max:255',
            'rental_ownership_percentage' => 'required|string|max:10',
            'selling_price' => 'required|numeric|min:0',
            'rental_price' => 'required|numeric|min:0',
        ], [
            'motor_year.required' => 'سنة الدراجة مطلوبة',
            'motor_year.max' => 'سنة الدراجة يجب أن تكون أقل من 10 أحرف',
            'motor_model.required' => 'نوع الدراجة مطلوب',
            'motor_model.max' => 'نوع الدراجة يجب أن يكون أقل من 255 حرف',
            'rental_ownership_percentage.required' => 'نسبة الملكية مطلوبة',
            'rental_ownership_percentage.max' => 'نسبة الملكية يجب أن تكون أقل من 10 أحرف',
            'selling_price.required' => 'سعر عقد البيع مطلوب',
            'selling_price.numeric' => 'سعر عقد البيع يجب أن يكون رقماً',
            'selling_price.min' => 'سعر عقد البيع يجب أن يكون أكبر من أو يساوي صفر',
            'rental_price.required' => 'سعر عقد الإيجار مطلوب',
            'rental_price.numeric' => 'سعر عقد الإيجار يجب أن يكون رقماً',
            'rental_price.min' => 'سعر عقد الإيجار يجب أن يكون أكبر من أو يساوي صفر',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => Helpers::error_processor($validator->errors())
            ], 422);
        }

        try {
            $settings = PortalLogisticeContractSettings::getSettings();
            $settings->update([
                'motor_year' => $request->motor_year,
                'motor_model' => $request->motor_model,
                'rental_ownership_percentage' => $request->rental_ownership_percentage,
                'selling_price' => $request->selling_price,
                'rental_price' => $request->rental_price,
            ]);

            \Log::info('Contract settings updated via API', [
                'motor_year' => $request->motor_year,
                'motor_model' => $request->motor_model,
                'rental_ownership_percentage' => $request->rental_ownership_percentage,
                'selling_price' => $request->selling_price,
                'rental_price' => $request->rental_price,
                'admin_id' => $request->user()->id ?? 'unknown',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث إعدادات العقد بنجاح',
                'data' => [
                    'motor_year' => $settings->motor_year,
                    'motor_model' => $settings->motor_model,
                    'rental_ownership_percentage' => $settings->rental_ownership_percentage,
                    'selling_price' => (float) $settings->selling_price,
                    'rental_price' => (float) $settings->rental_price,
                ],
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to update contract settings', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل تحديث إعدادات العقد: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Activity Logs
     * Returns activity logs related to portal logistice (contracts, users, documents, etc.)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function activityLogs(Request $request)
    {
        try {
            $perPage = $request->query('per_page', 50);
            $page = $request->query('page', 1);
            $filter = $request->query('filter', 'all_time');
            $event = $request->query('event');
            $search = $request->query('search');
            $from = $request->query('from');
            $to = $request->query('to');

            // Build query for portal logistice related activities
            $query = Activity::with(['causer', 'subject'])
                ->where(function($q) {
                    // Filter for portal logistice related models
                    $q->where('subject_type', 'App\Models\PortalLogistice')
                      ->orWhere('subject_type', 'App\Models\PortalLogisticeUser')
                      ->orWhere('subject_type', 'App\Models\PortalLogisticeDocument')
                      ->orWhere('subject_type', 'App\Models\PortalLogisticePayment')
                      ->orWhere('subject_type', 'App\Models\PortalLogisticeNotification')
                      ->orWhere('log_name', 'like', '%portallogistice%')
                      ->orWhere('log_name', 'like', '%portal_logistice%');
                });

            // Date filters
            if ($from && $to) {
                $query->whereBetween('created_at', [
                    Carbon::parse($from)->startOfDay(),
                    Carbon::parse($to)->endOfDay()
                ]);
            } elseif ($filter === 'this_year') {
                $query->whereYear('created_at', now()->year);
            } elseif ($filter === 'this_month') {
                $query->whereYear('created_at', now()->year)
                      ->whereMonth('created_at', now()->month);
            } elseif ($filter === 'this_week') {
                $query->whereBetween('created_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek()
                ]);
            } elseif ($filter === 'previous_year') {
                $query->whereYear('created_at', now()->subYear()->year);
            }

            // Event filter
            if ($event && $event !== 'all') {
                $query->where('event', $event);
            }

            // Search filter
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                      ->orWhere('event', 'like', "%{$search}%")
                      ->orWhere('log_name', 'like', "%{$search}%");
                });
            }

            // Paginate results
            $activities = $query->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            // Format response
            $formattedActivities = $activities->map(function($activity) {
                return [
                    'id' => $activity->id,
                    'description' => $activity->description,
                    'event' => $activity->event,
                    'log_name' => $activity->log_name,
                    'subject_type' => $activity->subject_type,
                    'subject_id' => $activity->subject_id,
                    'causer_type' => $activity->causer_type,
                    'causer_id' => $activity->causer_id,
                    'causer_name' => $activity->causer ? (
                        $activity->causer_type === 'App\Models\Admin' 
                            ? ($activity->causer->f_name ?? '') . ' ' . ($activity->causer->l_name ?? '')
                            : ($activity->causer->first_name ?? '') . ' ' . ($activity->causer->family_name ?? '')
                    ) : null,
                    'properties' => $activity->properties,
                    'created_at' => $activity->created_at->toISOString(),
                    'updated_at' => $activity->updated_at->toISOString(),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $formattedActivities,
                'meta' => [
                    'current_page' => $activities->currentPage(),
                    'last_page' => $activities->lastPage(),
                    'per_page' => $activities->perPage(),
                    'total' => $activities->total(),
                    'from' => $activities->firstItem(),
                    'to' => $activities->lastItem(),
                ],
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Failed to get activity logs', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل جلب سجل الأنشطة: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Revenue Analytics
     * GET /api/v1/portallogistice/admin/analytics/revenue?period=month
     */
    public function getRevenueAnalytics(Request $request)
    {
        try {
            $period = $request->query('period', 'month'); // month, year, all_time
            $now = Carbon::now();

            // Get all payments
            $paymentsQuery = PortalLogisticePayment::query();

            // Filter by period (use due_date for pending, sent_at for sent/received)
            if ($period === 'month') {
                $paymentsQuery->where(function($q) use ($now) {
                    $q->where(function($subQ) use ($now) {
                        $subQ->whereNotNull('sent_at')
                            ->whereYear('sent_at', $now->year)
                            ->whereMonth('sent_at', $now->month);
                    })->orWhere(function($subQ) use ($now) {
                        $subQ->whereNull('sent_at')
                            ->whereYear('due_date', $now->year)
                            ->whereMonth('due_date', $now->month);
                    });
                });
            } elseif ($period === 'year') {
                $paymentsQuery->where(function($q) use ($now) {
                    $q->where(function($subQ) use ($now) {
                        $subQ->whereNotNull('sent_at')
                            ->whereYear('sent_at', $now->year);
                    })->orWhere(function($subQ) use ($now) {
                        $subQ->whereNull('sent_at')
                            ->whereYear('due_date', $now->year);
                    });
                });
            }
            // all_time: no filter

            $payments = $paymentsQuery->get();

            // Get all selling contracts (investment revenue)
            $contractsQuery = PortalLogistice::where('contract_type', 'selling')
                ->where('status', PortalLogistice::STATUS_APPROVED);

            if ($period === 'month') {
                $contractsQuery->whereYear('approved_at', $now->year)
                    ->whereMonth('approved_at', $now->month);
            } elseif ($period === 'year') {
                $contractsQuery->whereYear('approved_at', $now->year);
            }

            $contracts = $contractsQuery->get();

            $totalRevenue = (float)$payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount');
            $totalInvestments = (float)$contracts->sum('amount');
            $pendingRevenue = (float)$payments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount');
            $reportedMissing = (float)$payments->where('status', PortalLogisticePayment::STATUS_REPORTED_MISSING)->sum('amount');

            // Monthly breakdown for the period
            $monthlyBreakdown = $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)
                ->groupBy(function ($payment) {
                    return $payment->sent_at ? $payment->sent_at->format('Y-m') : 'pending';
                })
                ->map(function ($monthPayments, $month) {
                    return [
                        'month' => $month,
                        'amount' => (float)$monthPayments->sum('amount'),
                        'count' => $monthPayments->count(),
                    ];
                })
                ->values()
                ->sortBy('month');

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => $period,
                    'total_revenue' => $totalRevenue,
                    'total_investments' => $totalInvestments,
                    'pending_revenue' => $pendingRevenue,
                    'reported_missing' => $reportedMissing,
                    'net_revenue' => $totalRevenue - $reportedMissing,
                    'monthly_breakdown' => $monthlyBreakdown,
                    'payment_count' => $payments->count(),
                    'received_count' => $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->count(),
                    'pending_count' => $payments->where('status', PortalLogisticePayment::STATUS_PENDING)->count(),
                ]
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to get revenue analytics', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل جلب تحليلات الإيرادات: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Users Analytics
     * GET /api/v1/portallogistice/admin/analytics/users?period=month
     */
    public function getUsersAnalytics(Request $request)
    {
        try {
            $period = $request->query('period', 'month'); // month, year, all_time
            $now = Carbon::now();

            $usersQuery = PortalLogisticeUser::query();

            // Filter by period (based on created_at)
            if ($period === 'month') {
                $usersQuery->whereYear('created_at', $now->year)
                    ->whereMonth('created_at', $now->month);
            } elseif ($period === 'year') {
                $usersQuery->whereYear('created_at', $now->year);
            }
            // all_time: no filter

            $users = $usersQuery->get();

            $totalUsers = PortalLogisticeUser::count();
            $activeUsers = PortalLogisticeUser::where('is_active', true)->count();
            $inactiveUsers = PortalLogisticeUser::where('is_active', false)->count();

            // New users in period
            $newUsers = $users->count();
            $newActiveUsers = $users->where('is_active', true)->count();

            // Users with contracts
            $usersWithContracts = PortalLogisticeUser::whereHas('contracts')->count();
            $usersWithoutContracts = $totalUsers - $usersWithContracts;

            // Monthly breakdown
            $monthlyBreakdown = PortalLogisticeUser::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('month')
                ->orderBy('month', 'desc')
                ->limit(12)
                ->get()
                ->map(function ($item) {
                    return [
                        'month' => $item->month,
                        'count' => (int)$item->count,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => $period,
                    'total_users' => $totalUsers,
                    'active_users' => $activeUsers,
                    'inactive_users' => $inactiveUsers,
                    'new_users' => $newUsers,
                    'new_active_users' => $newActiveUsers,
                    'users_with_contracts' => $usersWithContracts,
                    'users_without_contracts' => $usersWithoutContracts,
                    'monthly_breakdown' => $monthlyBreakdown,
                ]
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to get users analytics', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل جلب تحليلات المستخدمين: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Contracts Analytics
     * GET /api/v1/portallogistice/admin/analytics/contracts?period=month
     */
    public function getContractsAnalytics(Request $request)
    {
        try {
            $period = $request->query('period', 'month'); // month, year, all_time
            $now = Carbon::now();

            $contractsQuery = PortalLogistice::query();

            // Filter by period (based on created_at)
            if ($period === 'month') {
                $contractsQuery->whereYear('created_at', $now->year)
                    ->whereMonth('created_at', $now->month);
            } elseif ($period === 'year') {
                $contractsQuery->whereYear('created_at', $now->year);
            }
            // all_time: no filter

            $contracts = $contractsQuery->get();

            // Overall stats
            $totalContracts = PortalLogistice::count();
            $pendingContracts = PortalLogistice::whereNull('status')->count();
            $approvedContracts = PortalLogistice::where('status', PortalLogistice::STATUS_APPROVED)->count();
            $deniedContracts = PortalLogistice::where('status', PortalLogistice::STATUS_DENIED)->count();

            // By type
            $sellingContracts = PortalLogistice::where('contract_type', 'selling')->count();
            $rentalContracts = PortalLogistice::where('contract_type', 'rental')->count();

            // New contracts in period
            $newContracts = $contracts->count();
            $newSelling = $contracts->where('contract_type', 'selling')->count();
            $newRental = $contracts->where('contract_type', 'rental')->count();
            $newApproved = $contracts->where('status', PortalLogistice::STATUS_APPROVED)->count();
            $newPending = $contracts->whereNull('status')->count();

            // Total amounts
            $totalAmount = (float)PortalLogistice::sum('amount');
            $approvedAmount = (float)PortalLogistice::where('status', PortalLogistice::STATUS_APPROVED)->sum('amount');
            $sellingAmount = (float)PortalLogistice::where('contract_type', 'selling')->sum('amount');
            $rentalAmount = (float)PortalLogistice::where('contract_type', 'rental')->sum('amount');

            // Monthly breakdown
            $monthlyBreakdown = PortalLogistice::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month')
                ->selectRaw('COUNT(*) as count')
                ->selectRaw('SUM(amount) as total_amount')
                ->groupBy('month')
                ->orderBy('month', 'desc')
                ->limit(12)
                ->get()
                ->map(function ($item) {
                    return [
                        'month' => $item->month,
                        'count' => (int)$item->count,
                        'total_amount' => (float)$item->total_amount,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => $period,
                    'total_contracts' => $totalContracts,
                    'pending_contracts' => $pendingContracts,
                    'approved_contracts' => $approvedContracts,
                    'denied_contracts' => $deniedContracts,
                    'selling_contracts' => $sellingContracts,
                    'rental_contracts' => $rentalContracts,
                    'new_contracts' => $newContracts,
                    'new_selling' => $newSelling,
                    'new_rental' => $newRental,
                    'new_approved' => $newApproved,
                    'new_pending' => $newPending,
                    'total_amount' => $totalAmount,
                    'approved_amount' => $approvedAmount,
                    'selling_amount' => $sellingAmount,
                    'rental_amount' => $rentalAmount,
                    'monthly_breakdown' => $monthlyBreakdown,
                ]
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to get contracts analytics', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل جلب تحليلات العقود: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Payments Summary (Admin)
     * GET /api/v1/portallogistice/admin/payments/summary
     */
    public function getPaymentsSummary(Request $request)
    {
        try {
            $payments = PortalLogisticePayment::with(['contract', 'user'])->get();

            $totalReceived = (float)$payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount');
            $totalPending = (float)$payments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount');
            $totalReportedMissing = (float)$payments->where('status', PortalLogisticePayment::STATUS_REPORTED_MISSING)->sum('amount');
            $totalAmount = (float)$payments->sum('amount');

            // This month
            $thisMonth = now()->format('Y-m');
            $thisMonthPayments = $payments->filter(function ($payment) use ($thisMonth) {
                return $payment->sent_at && $payment->sent_at->format('Y-m') === $thisMonth;
            });
            $thisMonthReceived = (float)$thisMonthPayments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->sum('amount');
            $thisMonthPending = (float)$thisMonthPayments->where('status', PortalLogisticePayment::STATUS_PENDING)->sum('amount');

            // Status breakdown
            $statusBreakdown = [
                'received' => [
                    'count' => $payments->where('status', PortalLogisticePayment::STATUS_RECEIVED)->count(),
                    'amount' => $totalReceived,
                ],
                'pending' => [
                    'count' => $payments->where('status', PortalLogisticePayment::STATUS_PENDING)->count(),
                    'amount' => $totalPending,
                ],
                'reported_missing' => [
                    'count' => $payments->where('status', PortalLogisticePayment::STATUS_REPORTED_MISSING)->count(),
                    'amount' => $totalReportedMissing,
                ],
                'sent' => [
                    'count' => $payments->where('status', PortalLogisticePayment::STATUS_SENT)->count(),
                    'amount' => (float)$payments->where('status', PortalLogisticePayment::STATUS_SENT)->sum('amount'),
                ],
            ];

            // Contracts with payments
            $contractsWithPayments = $payments->pluck('contract_id')->unique()->count();
            $usersWithPayments = $payments->pluck('user_id')->unique()->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_amount' => $totalAmount,
                    'total_received' => $totalReceived,
                    'total_pending' => $totalPending,
                    'total_reported_missing' => $totalReportedMissing,
                    'this_month_received' => $thisMonthReceived,
                    'this_month_pending' => $thisMonthPending,
                    'status_breakdown' => $statusBreakdown,
                    'contracts_with_payments' => $contractsWithPayments,
                    'users_with_payments' => $usersWithPayments,
                    'total_payments_count' => $payments->count(),
                ]
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to get payments summary', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل جلب ملخص المدفوعات: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * List All Payments (Admin)
     * GET /api/v1/portallogistice/admin/payments?per_page=20&page=1
     */
    public function listPayments(Request $request)
    {
        try {
            $perPage = $request->query('per_page', 20);
            $page = $request->query('page', 1);
            $status = $request->query('status');
            $contractId = $request->query('contract_id');
            $userId = $request->query('user_id');
            $fromDate = $request->query('from_date');
            $toDate = $request->query('to_date');
            $search = $request->query('search');

            $query = PortalLogisticePayment::with(['contract', 'user']);

            // Filters
            if ($status) {
                $query->where('status', $status);
            }

            if ($contractId) {
                $query->where('contract_id', $contractId);
            }

            if ($userId) {
                $query->where('user_id', $userId);
            }

            if ($fromDate) {
                $query->where('due_date', '>=', $fromDate);
            }

            if ($toDate) {
                $query->where('due_date', '<=', $toDate);
            }

            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('national_id', 'like', "%{$search}%")
                      ->orWhereHas('user', function($userQuery) use ($search) {
                          $userQuery->where('first_name', 'like', "%{$search}%")
                                   ->orWhere('family_name', 'like', "%{$search}%")
                                   ->orWhere('email', 'like', "%{$search}%")
                                   ->orWhere('phone', 'like', "%{$search}%");
                      });
                });
            }

            $payments = $query->orderBy('due_date', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            $payments->getCollection()->transform(function ($payment) {
                return [
                    'id' => $payment->id,
                    'contract_id' => $payment->contract_id,
                    'user_id' => $payment->user_id,
                    'national_id' => $payment->national_id,
                    'amount' => (float)$payment->amount,
                    'month_number' => $payment->month_number,
                    'due_date' => $payment->due_date ? $payment->due_date->format('Y-m-d') : null,
                    'payment_date' => $payment->payment_date ? $payment->payment_date->format('Y-m-d') : null,
                    'status' => $payment->status,
                    'notes' => $payment->notes,
                    'sent_at' => $payment->sent_at ? $payment->sent_at->format('Y-m-d H:i:s') : null,
                    'received_at' => $payment->received_at ? $payment->received_at->format('Y-m-d H:i:s') : null,
                    'reported_at' => $payment->reported_at ? $payment->reported_at->format('Y-m-d H:i:s') : null,
                    'created_at' => $payment->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $payment->updated_at->format('Y-m-d H:i:s'),
                    'contract' => $payment->contract ? [
                        'id' => $payment->contract->id,
                        'contract_type' => $payment->contract->contract_type,
                        'amount' => $payment->contract->amount,
                        'status' => $payment->contract->status,
                    ] : null,
                    'user' => $payment->user ? [
                        'id' => $payment->user->id,
                        'national_id' => $payment->user->national_id,
                        'full_name' => $payment->user->full_name,
                        'email' => $payment->user->email,
                        'phone' => $payment->user->phone,
                    ] : null,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $payments->items(),
                'meta' => [
                    'current_page' => $payments->currentPage(),
                    'last_page' => $payments->lastPage(),
                    'per_page' => $payments->perPage(),
                    'total' => $payments->total(),
                    'from' => $payments->firstItem(),
                    'to' => $payments->lastItem(),
                ]
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to list payments', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل جلب قائمة المدفوعات: ' . $e->getMessage(),
            ], 500);
        }
    }
}

