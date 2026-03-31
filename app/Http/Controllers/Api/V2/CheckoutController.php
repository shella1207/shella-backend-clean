<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V2\StoreSummaryResource;
use App\Models\Store;
use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Checkout Controller - BFF v2 Endpoint
 * 
 * Provides lightweight checkout-specific endpoints for maximum performance
 */
class CheckoutController extends Controller
{
    /**
     * Get store summary for checkout (lightweight - 17 fields only)
     * 
     * GET /api/v2/checkout/store-summary
     * 
     * Headers:
     * - Authorization: Bearer {token} (required)
     * - module-id: Module ID (required)
     * - zone-id: Zone IDs (required)
     * 
     * Query Parameters:
     * - store_id: Store ID (required)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function storeSummary(Request $request): JsonResponse
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'store_id' => 'required|integer|exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => Helpers::error_processor($validator)
            ], 403);
        }

        // Get zone IDs from header
        $zoneIds = $this->getZoneIds($request);
        if (empty($zoneIds)) {
            return response()->json([
                'errors' => [['code' => 'zone_id', 'message' => translate('messages.zone_id_required')]]
            ], 403);
        }

        // Get module ID
        $moduleId = $this->getModuleId($request);
        if (!$moduleId) {
            return response()->json([
                'errors' => [['code' => 'module_id', 'message' => translate('messages.module_id_required')]]
            ], 403);
        }

        // Set module context
        $module = \App\Models\Module::find($moduleId);
        if ($module) {
            config(['module.current_module_data' => $module]);
        }

        // Get store with minimal fields
        $store = Store::where('id', $request->store_id)
            ->where('status', 1)
            ->whereIn('zone_id', $zoneIds)
            ->first();

        if (!$store) {
            return response()->json([
                'errors' => [['code' => 'store', 'message' => translate('messages.store_not_found')]]
            ], 404);
        }

        // Use StoreSummaryResource for lightweight response (17 fields only)
        $data = new StoreSummaryResource($store);

        // UTF-8 sanitization
        $sanitized = Helpers::sanitizeResponseRecursively($data->toArray($request));

        return response()->json([
            'status' => true,
            'data' => $sanitized
        ]);
    }

    /**
     * Get zone IDs from request header
     */
    private function getZoneIds(Request $request): array
    {
        $zoneIdHeader = $request->header('zone-id') ?? $request->header('zoneId');
        if (!$zoneIdHeader) {
            return [];
        }

        $zoneIds = json_decode($zoneIdHeader, true);
        if (!is_array($zoneIds)) {
            return [];
        }

        return array_filter(array_map('intval', $zoneIds));
    }

    /**
     * Get module ID from request header
     */
    private function getModuleId(Request $request): ?int
    {
        $moduleIdHeader = $request->header('module-id') ?? $request->header('moduleId');
        if (!$moduleIdHeader) {
            return null;
        }

        return (int) $moduleIdHeader;
    }
}

