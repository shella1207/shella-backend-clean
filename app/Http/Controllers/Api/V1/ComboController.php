<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ItemCombo;
use App\Models\Store;
use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * ComboController
 * aziz: Handle combo meals endpoints 🔥
 */
class ComboController extends Controller
{
    /**
     * Get combos for a store
     * aziz: Get all available combos for a store 🔥
     */
    public function getStoreCombos(Request $request, $store_id)
    {
        $validator = Validator::make(['store_id' => $store_id], [
            'store_id' => 'required|exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $store = Store::findOrFail($store_id);
        $moduleId = config('module.current_module_data')['id'] ?? null;

        // Get combos for this store
        $query = ItemCombo::where('store_id', $store_id)
            ->active();

        // Filter by module if specified
        if ($moduleId) {
            $query->module($moduleId);
        }

        $combos = $query->get();

        // Format combos
        $formattedCombos = [];
        foreach ($combos as $combo) {
            // Get items details
            $items = [];
            $itemsJson = $combo->items ?? [];
            
            foreach ($itemsJson as $itemData) {
                $itemId = $itemData['item_id'] ?? null;
                $quantity = $itemData['quantity'] ?? 1;

                if ($itemId) {
                    $item = \App\Models\Item::find($itemId);
                    if ($item) {
                        $items[] = [
                            'id' => $item->id,
                            'name' => $item->name,
                            'quantity' => $quantity,
                        ];
                    }
                }
            }

            // Check availability
            $isAvailable = $combo->isAvailable();

            $formattedCombos[] = [
                'id' => $combo->id,
                'name' => $combo->name,
                'name_ar' => $combo->name_ar ?? $combo->name,
                'description' => $combo->description,
                'description_ar' => $combo->description_ar ?? $combo->description,
                'items' => $items,
                'original_price' => round($combo->original_price, 2),
                'combo_price' => round($combo->combo_price, 2),
                'savings' => round($combo->savings, 2),
                'image' => $combo->image 
                    ? \App\CentralLogics\Helpers::get_full_url('product', $combo->image, 'public')
                    : null,
                'available' => $isAvailable,
            ];
        }

        return response()->json([
            'combos' => $formattedCombos,
            'total_size' => count($formattedCombos),
        ], 200);
    }
}
