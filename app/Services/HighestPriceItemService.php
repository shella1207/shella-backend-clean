<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * HighestPriceItemService
 * 
 * Handles duplicate items across multiple stores by returning the highest priced version
 * while preserving store information for delivery logic.
 */
class HighestPriceItemService
{
    /**
     * Process items to show only highest priced versions
     * 
     * @param Collection $items
     * @return Collection
     */
    public function processItems(Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return $items;
        }

        // Group items by item_code or name similarity
        $groupedItems = $this->groupItems($items);
        
        // Process each group to keep only highest priced item
        $processedItems = collect();
        
        foreach ($groupedItems as $groupKey => $itemGroup) {
            if ($itemGroup->count() === 1) {
                // Single item, no duplicates
                $item = $itemGroup->first();
                $this->addStoreInformation($item);
                $processedItems->push($item);
            } else {
                // Multiple items, find highest price and add store info
                $highestPriceItem = $this->getHighestPriceItem($itemGroup);
                $this->addStoreInformation($highestPriceItem, $itemGroup);
                $processedItems->push($highestPriceItem);
            }
        }
        
        return $processedItems;
    }

    /**
     * Group items by item_code or name similarity
     * 
     * @param Collection $items
     * @return Collection
     */
    private function groupItems(Collection $items): Collection
    {
        $grouped = collect();
        
        foreach ($items as $item) {
            $groupKey = $this->getGroupKey($item);
            
            if (!$grouped->has($groupKey)) {
                $grouped->put($groupKey, collect());
            }
            
            $grouped->get($groupKey)->push($item);
        }
        
        return $grouped;
    }

    /**
     * Get grouping key for an item
     * 
     * @param Item $item
     * @return string
     */
    private function getGroupKey(Item $item): string
    {
        // Priority 1: Use item_code if available
        if (!empty($item->item_code)) {
            return 'code_' . $item->item_code;
        }
        
        // Priority 2: Use name similarity (normalized)
        $normalizedName = $this->normalizeItemName($item->name);
        return 'name_' . $normalizedName;
    }

    /**
     * Normalize item name for grouping
     * 
     * @param string $name
     * @return string
     */
    private function normalizeItemName(string $name): string
    {
        // Remove common variations and normalize
        $normalized = strtolower(trim($name));
        $normalized = preg_replace('/\s+/', ' ', $normalized); // Multiple spaces to single
        $normalized = preg_replace('/[^\w\s]/', '', $normalized); // Remove special characters
        
        return $normalized;
    }

    /**
     * Get the highest priced item from a group
     * 
     * @param Collection $itemGroup
     * @return Item
     */
    private function getHighestPriceItem(Collection $itemGroup): Item
    {
        return $itemGroup->sortByDesc('price')->first();
    }

    /**
     * Add store information to the item for delivery logic
     * 
     * @param Item $item
     * @param Collection|null $allVariants
     * @return void
     */
    private function addStoreInformation(Item $item, ?Collection $allVariants = null): void
    {
        // Add highest price store information
        $item->highest_price_store_id = $item->store_id;
        $item->highest_price_store_name = $item->store->name ?? null;
        $item->highest_price = $item->price;
        
        if ($allVariants) {
            // Find cheapest available store for delivery
            $cheapestItem = $allVariants->where('stock', '>', 0)->sortBy('price')->first();
            
            if ($cheapestItem) {
                $item->cheapest_available_store_id = $cheapestItem->store_id;
                $item->cheapest_available_store_name = $cheapestItem->store->name ?? null;
                $item->cheapest_available_price = $cheapestItem->price;
                $item->delivery_store_id = $cheapestItem->store_id; // For delivery logic
            } else {
                // No stock available, use current item
                $item->cheapest_available_store_id = $item->store_id;
                $item->cheapest_available_store_name = $item->store->name ?? null;
                $item->cheapest_available_price = $item->price;
                $item->delivery_store_id = $item->store_id;
            }
        } else {
            // Single item, same store for both
            $item->cheapest_available_store_id = $item->store_id;
            $item->cheapest_available_store_name = $item->store->name ?? null;
            $item->cheapest_available_price = $item->price;
            $item->delivery_store_id = $item->store_id;
        }
        
        // Add availability information
        $item->total_available_stores = $allVariants ? $allVariants->where('stock', '>', 0)->count() : 1;
        $item->has_multiple_stores = $allVariants ? $allVariants->count() > 1 : false;
    }

    /**
     * Process items with pagination support
     * 
     * @param \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function processPaginatedItems($paginator)
    {
        if (!$paginator || $paginator->isEmpty()) {
            return $paginator;
        }

        // Process the items
        $processedItems = $this->processItems($paginator->getCollection());
        
        // Create a new paginator with processed items
        $newPaginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $processedItems,
            $paginator->total(),
            $paginator->perPage(),
            $paginator->currentPage(),
            [
                'path' => $paginator->path(),
                'pageName' => $paginator->getPageName(),
            ]
        );
        
        return $newPaginator;
    }
}
