<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\WalletTransferService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\CentralLogics\Helpers;

/**
 * WalletTransferController
 * 
 * Aziz - API endpoints for peer-to-peer wallet transfers 💸
 * Handles money transfers between users and saved recipients management
 * 
 * Endpoints:
 * - POST /api/v1/customer/wallet/validate-recipient - Check if phone exists
 * - POST /api/v1/customer/wallet/transfer - Execute transfer
 * - GET /api/v1/customer/wallet/recipients - Get saved recipients
 * - POST /api/v1/customer/wallet/recipients/add - Save recipient
 * - DELETE /api/v1/customer/wallet/recipients/{id} - Delete saved recipient
 */
class WalletTransferController extends Controller
{
    protected $transferService;

    public function __construct(WalletTransferService $transferService)
    {
        $this->transferService = $transferService;
    }

    /**
     * Validate recipient phone number
     * 
     * POST /api/v1/customer/wallet/validate-recipient
     * 
     * Aziz - Check if phone number exists and belongs to active user before transfer 🔍
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function validateRecipient(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|min:10|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 400);
        }

        $result = $this->transferService->validateRecipient(
            phone: $request->phone,
            senderId: $request->user()->id
        );

        $statusCode = $result['success'] ? 200 : 400;
        return response()->json($result, $statusCode);
    }

    /**
     * Execute peer-to-peer transfer
     * 
     * POST /api/v1/customer/wallet/transfer
     * 
     * Aziz - Main transfer endpoint - sends money from User A to User B 🚀
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function transfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'recipient_phone' => 'required|string|min:10|max:20',
            'amount' => 'required|numeric|min:1|max:999999',
            'payment_source' => 'required|in:wallet,wallet_qidha',
            'save_recipient' => 'nullable|boolean',
            'recipient_nickname' => 'nullable|string|max:255',
            'message' => 'nullable|string|max:500', // Aziz - Optional message to send with transfer 💬
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 400);
        }

        $result = $this->transferService->executeTransfer(
            sender: $request->user(),
            recipientPhone: $request->recipient_phone,
            amount: $request->amount,
            paymentSource: $request->payment_source,
            saveRecipient: $request->save_recipient ?? false,
            recipientNickname: $request->recipient_nickname,
            message: $request->message
        );

        $statusCode = $result['success'] ? 200 : 400;
        return response()->json($result, $statusCode);
    }

    /**
     * Get saved recipients
     * 
     * GET /api/v1/customer/wallet/recipients
     * 
     * Aziz - Get list of user's saved recipients for quick transfers 📋
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRecipients(Request $request)
    {
        $result = $this->transferService->getSavedRecipients(
            userId: $request->user()->id
        );

        return response()->json($result, 200);
    }

    /**
     * Add saved recipient
     * 
     * POST /api/v1/customer/wallet/recipients/add
     * 
     * Aziz - Save a phone number for future quick transfers 💾
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function addRecipient(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'recipient_phone' => 'required|string|min:10|max:20',
            'recipient_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => Helpers::error_processor($validator)
            ], 400);
        }

        $result = $this->transferService->addSavedRecipient(
            userId: $request->user()->id,
            recipientPhone: $request->recipient_phone,
            recipientName: $request->recipient_name
        );

        $statusCode = $result['success'] ? 201 : 400;
        return response()->json($result, $statusCode);
    }

    /**
     * Delete saved recipient
     * 
     * DELETE /api/v1/customer/wallet/recipients/{id}
     * 
     * Aziz - Remove a saved recipient from user's list 🗑️
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteRecipient(Request $request, $id)
    {
        $result = $this->transferService->deleteSavedRecipient(
            userId: $request->user()->id,
            recipientId: $id
        );

        $statusCode = $result['success'] ? 200 : 404;
        return response()->json($result, $statusCode);
    }
}

