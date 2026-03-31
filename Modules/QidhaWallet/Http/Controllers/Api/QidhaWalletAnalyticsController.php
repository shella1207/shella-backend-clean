<?php

namespace Modules\QidhaWallet\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\QidhaWallet\Entities\Wallet;
use Modules\QidhaWallet\Services\WalletAnalyticsService;
use Modules\QidhaWallet\Http\Resources\TransactionResource;
use Modules\QidhaWallet\Http\Resources\AnalyticsSummaryResource;
use Modules\QidhaWallet\Http\Resources\DuePaymentResource;
use Modules\QidhaWallet\Http\Resources\SpendingCategoryResource;
use Illuminate\Support\Facades\Validator;

/**
 * QidhaWalletAnalyticsController
 * 
 * Handles all analytics API endpoints for Qidha wallet including:
 * - Transaction history
 * - Analytics summary
 * - Due payments
 * - Payment history
 * - Spending categories
 * - Monthly trends
 */
class QidhaWalletAnalyticsController extends Controller
{
    /**
     * Get transaction history for Qidha wallet
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getTransactions(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'offset' => 'integer|min:0',
            'limit' => 'integer|min:1|max:100',
            'type' => 'string|in:all,credit,debit,payment,refund',
            'date_from' => 'date',
            'date_to' => 'date|after_or_equal:date_from',
            'order_id' => 'integer|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Use $request->user() to work with apiGuestCheck middleware that sets user on request
        // Also check auth('api')->user() as fallback for direct token authentication
        $user = $request->user();
        if (!$user) {
            // Try to get user from auth guard directly
            $user = auth('api')->user();
        }
        if (!$user) {
            // Log for debugging
            \Log::debug('Qidha Analytics auth failed', [
                'has_auth_header' => $request->hasHeader('Authorization'),
                'auth_header' => $request->header('Authorization') ? 'Bearer ***' : null,
                'request_user' => $request->user() ? $request->user()->id : null,
                'auth_api_user' => auth('api')->user() ? auth('api')->user()->id : null
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Safely get wallet - query directly instead of using relationship to avoid null pointer errors
        $wallet = Wallet::where('user_id', $user->id)->first();
        
        if (!$wallet) {
            return response()->json([
                'success' => true,
                'message' => 'Qidha wallet not found',
                'data' => [
                    'transactions' => [],
                    'pagination' => [
                        'total' => 0,
                        'offset' => $request->input('offset', 0),
                        'limit' => $request->input('limit', 50)
                    ],
                    'summary' => [
                        'total_credit' => 0,
                        'total_debit' => 0,
                        'balance' => 0
                    ]
                ]
            ], 200);
        }

        try {
            $analyticsService = new WalletAnalyticsService($wallet);
            $filters = $request->only(['offset', 'limit', 'type', 'date_from', 'date_to', 'order_id']);
            
            $result = $analyticsService->getTransactionHistory($filters);

            return response()->json([
                'success' => true,
                'data' => [
                    'transactions' => TransactionResource::collection($result['transactions']),
                    'pagination' => $result['pagination'],
                    'summary' => $result['summary']
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Qidha Transactions error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => true,
                'message' => 'Error getting transactions',
                'data' => [
                    'transactions' => [],
                    'pagination' => [
                        'total' => 0,
                        'offset' => $request->input('offset', 0),
                        'limit' => $request->input('limit', 50)
                    ],
                    'summary' => [
                        'total_credit' => 0,
                        'total_debit' => 0,
                        'balance' => 0
                    ]
                ]
            ], 200);
        }
    }

    /**
     * Get comprehensive analytics summary
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getAnalyticsSummary(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'period' => 'string|in:week,month,quarter,year',
            'date_from' => 'date',
            'date_to' => 'date|after_or_equal:date_from'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Use $request->user() to work with apiGuestCheck middleware that sets user on request
        // Also check auth('api')->user() as fallback for direct token authentication
        $user = $request->user();
        if (!$user) {
            // Try to get user from auth guard directly
            $user = auth('api')->user();
        }
        if (!$user) {
            // Log for debugging
            \Log::debug('Qidha Analytics auth failed', [
                'has_auth_header' => $request->hasHeader('Authorization'),
                'auth_header' => $request->header('Authorization') ? 'Bearer ***' : null,
                'request_user' => $request->user() ? $request->user()->id : null,
                'auth_api_user' => auth('api')->user() ? auth('api')->user()->id : null
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Safely get wallet - query directly instead of using relationship to avoid null pointer errors
        $wallet = Wallet::where('user_id', $user->id)->first();
        
        if (!$wallet) {
            // Return empty/default analytics when wallet doesn't exist
            $period = $request->input('period', 'month');
            return response()->json([
                'success' => true,
                'message' => 'Qidha wallet not found',
                'data' => [
                    'total_spent' => 0,
                    'total_orders' => 0,
                    'average_order_value' => 0,
                    'payment_frequency' => [
                        'total_orders_paid' => 0,
                        'average_days_between_payments' => 0
                    ],
                    'salary_day_info' => [
                        'day' => null,
                        'amount' => 0
                    ],
                    'period' => $period
                ]
            ], 200);
        }

        try {
            $analyticsService = new WalletAnalyticsService($wallet);
            $filters = $request->only(['period', 'date_from', 'date_to']);
            
            $result = $analyticsService->getAnalyticsSummary($filters);
            
            // Add salary day information to the response - handle null incomeSource safely
            try {
                $result['salary_day_info'] = $analyticsService->getSalaryDayInfo();
            } catch (\Exception $e) {
                \Log::warning('getSalaryDayInfo error: ' . $e->getMessage());
                $result['salary_day_info'] = [
                    'day' => null,
                    'amount' => 0
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            \Log::error('Qidha Analytics error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => true,
                'message' => 'Error getting analytics',
                'data' => [
                    'total_spent' => 0,
                    'total_orders' => 0,
                    'average_order_value' => 0,
                    'payment_frequency' => [
                        'total_orders_paid' => 0,
                        'average_days_between_payments' => 0
                    ],
                    'salary_day_info' => [
                        'day' => null,
                        'amount' => 0
                    ],
                    'period' => $request->input('period', 'month')
                ]
            ], 200);
        }
    }

    /**
     * Get due payments and payment history
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getDuePayments(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'string|in:all,pending,overdue,paid',
            'offset' => 'integer|min:0',
            'limit' => 'integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Use $request->user() to work with apiGuestCheck middleware that sets user on request
        // Also check auth('api')->user() as fallback for direct token authentication
        $user = $request->user();
        if (!$user) {
            // Try to get user from auth guard directly
            $user = auth('api')->user();
        }
        if (!$user) {
            // Log for debugging
            \Log::debug('Qidha Analytics auth failed', [
                'has_auth_header' => $request->hasHeader('Authorization'),
                'auth_header' => $request->header('Authorization') ? 'Bearer ***' : null,
                'request_user' => $request->user() ? $request->user()->id : null,
                'auth_api_user' => auth('api')->user() ? auth('api')->user()->id : null
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Safely get wallet - query directly instead of using relationship to avoid null pointer errors
        $wallet = Wallet::where('user_id', $user->id)->first();
        
        if (!$wallet) {
            return response()->json([
                'success' => true,
                'message' => 'Qidha wallet not found',
                'data' => [
                    'transactions' => [],
                    'pagination' => [
                        'total' => 0,
                        'offset' => $request->input('offset', 0),
                        'limit' => $request->input('limit', 50)
                    ],
                    'summary' => [
                        'total_credit' => 0,
                        'total_debit' => 0,
                        'balance' => 0
                    ]
                ]
            ], 200);
        }

        $analyticsService = new WalletAnalyticsService($wallet);
        $filters = $request->only(['status', 'offset', 'limit']);
        
        $result = $analyticsService->getDuePayments($filters);

        return response()->json([
            'success' => true,
            'data' => [
                'due_payments' => DuePaymentResource::collection($result['due_payments']),
                'summary' => $result['summary']
            ]
        ]);
    }

    /**
     * Get detailed payment history including due payments
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getPaymentHistory(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'offset' => 'integer|min:0',
            'limit' => 'integer|min:1|max:100',
            'payment_type' => 'string|in:all,due_payment,order_payment,refund',
            'date_from' => 'date',
            'date_to' => 'date|after_or_equal:date_from'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Use $request->user() to work with apiGuestCheck middleware that sets user on request
        // Also check auth('api')->user() as fallback for direct token authentication
        $user = $request->user();
        if (!$user) {
            // Try to get user from auth guard directly
            $user = auth('api')->user();
        }
        if (!$user) {
            // Log for debugging
            \Log::debug('Qidha Analytics auth failed', [
                'has_auth_header' => $request->hasHeader('Authorization'),
                'auth_header' => $request->header('Authorization') ? 'Bearer ***' : null,
                'request_user' => $request->user() ? $request->user()->id : null,
                'auth_api_user' => auth('api')->user() ? auth('api')->user()->id : null
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Safely get wallet - query directly instead of using relationship to avoid null pointer errors
        $wallet = Wallet::where('user_id', $user->id)->first();
        
        if (!$wallet) {
            return response()->json([
                'success' => true,
                'message' => 'Qidha wallet not found',
                'data' => [
                    'transactions' => [],
                    'pagination' => [
                        'total' => 0,
                        'offset' => $request->input('offset', 0),
                        'limit' => $request->input('limit', 50)
                    ],
                    'summary' => [
                        'total_credit' => 0,
                        'total_debit' => 0,
                        'balance' => 0
                    ]
                ]
            ], 200);
        }

        $analyticsService = new WalletAnalyticsService($wallet);
        $filters = $request->only(['offset', 'limit', 'payment_type', 'date_from', 'date_to']);
        
        $result = $analyticsService->getPaymentHistory($filters);

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }

    /**
     * Get spending breakdown by categories
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getSpendingCategories(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'period' => 'string|in:week,month,quarter,year',
            'date_from' => 'date',
            'date_to' => 'date|after_or_equal:date_from'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Use $request->user() to work with apiGuestCheck middleware that sets user on request
        // Also check auth('api')->user() as fallback for direct token authentication
        $user = $request->user();
        if (!$user) {
            // Try to get user from auth guard directly
            $user = auth('api')->user();
        }
        if (!$user) {
            // Log for debugging
            \Log::debug('Qidha Analytics auth failed', [
                'has_auth_header' => $request->hasHeader('Authorization'),
                'auth_header' => $request->header('Authorization') ? 'Bearer ***' : null,
                'request_user' => $request->user() ? $request->user()->id : null,
                'auth_api_user' => auth('api')->user() ? auth('api')->user()->id : null
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Safely get wallet - query directly instead of using relationship to avoid null pointer errors
        $wallet = Wallet::where('user_id', $user->id)->first();
        
        if (!$wallet) {
            return response()->json([
                'success' => true,
                'message' => 'Qidha wallet not found',
                'data' => [
                    'transactions' => [],
                    'pagination' => [
                        'total' => 0,
                        'offset' => $request->input('offset', 0),
                        'limit' => $request->input('limit', 50)
                    ],
                    'summary' => [
                        'total_credit' => 0,
                        'total_debit' => 0,
                        'balance' => 0
                    ]
                ]
            ], 200);
        }

        $analyticsService = new WalletAnalyticsService($wallet);
        $filters = $request->only(['period', 'date_from', 'date_to']);
        
        $result = $analyticsService->getSpendingCategories($filters);

        return response()->json([
            'success' => true,
            'data' => [
                'categories' => SpendingCategoryResource::collection($result['categories']),
                'summary' => $result['summary']
            ]
        ]);
    }

    /**
     * Get monthly spending trends and patterns
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getMonthlyTrends(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'months' => 'integer|min:1|max:24',
            'year' => 'integer|min:2020|max:2030'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Use $request->user() to work with apiGuestCheck middleware that sets user on request
        // Also check auth('api')->user() as fallback for direct token authentication
        $user = $request->user();
        if (!$user) {
            // Try to get user from auth guard directly
            $user = auth('api')->user();
        }
        if (!$user) {
            // Log for debugging
            \Log::debug('Qidha Analytics auth failed', [
                'has_auth_header' => $request->hasHeader('Authorization'),
                'auth_header' => $request->header('Authorization') ? 'Bearer ***' : null,
                'request_user' => $request->user() ? $request->user()->id : null,
                'auth_api_user' => auth('api')->user() ? auth('api')->user()->id : null
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Safely get wallet - query directly instead of using relationship to avoid null pointer errors
        $wallet = Wallet::where('user_id', $user->id)->first();
        
        if (!$wallet) {
            return response()->json([
                'success' => true,
                'message' => 'Qidha wallet not found',
                'data' => [
                    'transactions' => [],
                    'pagination' => [
                        'total' => 0,
                        'offset' => $request->input('offset', 0),
                        'limit' => $request->input('limit', 50)
                    ],
                    'summary' => [
                        'total_credit' => 0,
                        'total_debit' => 0,
                        'balance' => 0
                    ]
                ]
            ], 200);
        }

        $analyticsService = new WalletAnalyticsService($wallet);
        $filters = $request->only(['months', 'year']);
        
        $result = $analyticsService->getMonthlyTrends($filters);

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }

    /**
     * Get salary day information for Qidha wallet
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getSalaryDay(Request $request): JsonResponse
    {
        // Use $request->user() to work with apiGuestCheck middleware that sets user on request
        // Also check auth('api')->user() as fallback for direct token authentication
        $user = $request->user();
        if (!$user) {
            // Try to get user from auth guard directly
            $user = auth('api')->user();
        }
        if (!$user) {
            // Log for debugging
            \Log::debug('Qidha Analytics auth failed', [
                'has_auth_header' => $request->hasHeader('Authorization'),
                'auth_header' => $request->header('Authorization') ? 'Bearer ***' : null,
                'request_user' => $request->user() ? $request->user()->id : null,
                'auth_api_user' => auth('api')->user() ? auth('api')->user()->id : null
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Safely get wallet - query directly instead of using relationship to avoid null pointer errors
        $wallet = Wallet::where('user_id', $user->id)->first();
        
        if (!$wallet) {
            return response()->json([
                'success' => true,
                'message' => 'Qidha wallet not found',
                'data' => [
                    'transactions' => [],
                    'pagination' => [
                        'total' => 0,
                        'offset' => $request->input('offset', 0),
                        'limit' => $request->input('limit', 50)
                    ],
                    'summary' => [
                        'total_credit' => 0,
                        'total_debit' => 0,
                        'balance' => 0
                    ]
                ]
            ], 200);
        }

        $analyticsService = new WalletAnalyticsService($wallet);
        $result = $analyticsService->getSalaryDayInfo();

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }
}
