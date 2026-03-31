<?php

namespace App\Services;

use App\Models\Item;
use App\Models\SiteStore;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductComparisonService
{
    /**
     * Compare and hide duplicate products
     *
     * @return void
     */
    public function handleDuplicateProducts(): void
    {

        $activeStores = SiteStore::where('is_active', true)->pluck('id')->toArray();
        $totalStores = count($activeStores);

        $items = Item::with('siteStore')
            ->active()
            ->approved()
            ->get();

        $itemsWithCode = $items->filter(function ($item) {
            return !empty($item->item_code);
        });

        $itemsWithoutCode = $items->filter(function ($item) {
            return empty($item->item_code);
        });

        $this->handleItemsWithCode($itemsWithCode, $activeStores, $totalStores);
        $this->handleItemsWithoutCode($itemsWithoutCode, $activeStores, $totalStores);
    }

    /**
     * Handle items with product code
     *
     * @param Collection $items
     * @param array $activeStores
     * @param int $totalStores
     * @return void
     */
    private function handleItemsWithCode(Collection $items, array $activeStores, int $totalStores): void
    {
        $groupedItems = $items->groupBy('item_code');

        foreach ($groupedItems as $productCode => $duplicateItems) {

            $storesWithProduct = $duplicateItems->pluck('site_store_id')->unique()->values()->toArray();
            $storesCount = count(array_intersect($storesWithProduct, $activeStores));

            if ($storesCount === $totalStores) {

                $highestPriceItem = $duplicateItems->sortByDesc('price')->first();

                $duplicateItems->where('id', '!=', $highestPriceItem->id)
                    ->each(function ($item) {
                        $item->update(['is_active' => false]);
                    });
            }
        }
    }

    /**
     * Handle items without product code
     *
     * @param Collection $items
     * @param array $activeStores
     * @param int $totalStores
     * @return void
     */
    private function handleItemsWithoutCode(Collection $items, array $activeStores, int $totalStores): void
    {
        $groupedItems = $items->groupBy(function ($item) {
            $cleanName = Str::slug($item->name);
            $weight = $this->extractWeight($item->name);
            return $cleanName . '_' . $weight;
        });

        foreach ($groupedItems as $key => $similarItems) {

            $storesWithProduct = $similarItems->pluck('site_store_id')->unique()->values()->toArray();
            $storesCount = count(array_intersect($storesWithProduct, $activeStores));

            if ($storesCount === $totalStores) {

                $avgPrice = $similarItems->avg('price');
                $minPrice = $avgPrice * 0.8;
                $maxPrice = $avgPrice * 1.2;

                $priceMatchedItems = $similarItems->filter(function ($item) use ($minPrice, $maxPrice) {
                    return $item->price >= $minPrice && $item->price <= $maxPrice;
                });

                if ($priceMatchedItems->count() === $totalStores) {
                    $highestPriceItem = $priceMatchedItems->sortByDesc('price')->first();
                    $priceMatchedItems->where('id', '!=', $highestPriceItem->id)
                        ->each(function ($item) {
                            $item->update(['is_active' => false]);
                        });
                }
            }
        }
    }

    /**
     * Extract weight from product name
     *
     * @param string $name
     * @return string
     */
    private function extractWeight(string $name): string
    {
        $patterns = [
            '/(\d+)\s*(كجم|كج|kg|g|جم|مل|ml|لتر|l)/i',
            '/(\d+)\s*(قطعة|حبة|piece|pc|pcs)/i'
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $name, $matches)) {
                return $matches[1] . $matches[2];
            }
        }

        return 'unknown';
    }

    /**
     * Get duplicate products count
     *
     * @return array
     */
    public function getDuplicateProductsCount(): array
    {
        $activeStores = SiteStore::where('is_active', true)->pluck('id')->toArray();
        $totalStores = count($activeStores);

        $withCode = DB::table('items')
            ->whereNotNull('item_code')
            ->select('item_code', DB::raw('COUNT(DISTINCT site_store_id) as stores_count'), DB::raw('COUNT(*) as count'))
            ->where('is_active', true)
            ->groupBy('item_code')
            ->having('stores_count', '=', $totalStores)
            ->having('count', '>', $totalStores)
            ->count();

        $withoutCode = DB::table('items')
            ->whereNull('item_code')
            ->select(DB::raw('LOWER(name) as name'), DB::raw('COUNT(DISTINCT site_store_id) as stores_count'), DB::raw('COUNT(*) as count'))
            ->where('is_active', true)
            ->groupBy(DB::raw('LOWER(name)'))
            ->having('stores_count', '=', $totalStores)
            ->having('count', '>', $totalStores)
            ->count();

        return [
            'with_code' => $withCode,
            'without_code' => $withoutCode
        ];
    }

    /**
     * Get duplicate products details
     *
     * @return array
     */
    public function getDuplicateProductsDetails(): array
    {
        $activeStores = SiteStore::where('is_active', true)->pluck('id')->toArray();
        $totalStores = count($activeStores);

        $withCode = DB::table('items')
            ->whereNotNull('item_code')
            ->select(
                'item_code',
                DB::raw('COUNT(DISTINCT site_store_id) as stores_count'),
                DB::raw('COUNT(*) as count'),
                DB::raw('MAX(price) as max_price'),
                DB::raw('MIN(price) as min_price'),
                DB::raw('AVG(price) as avg_price')
            )
            ->where('is_active', true)
            ->groupBy('item_code')
            ->having('stores_count', '=', $totalStores)
            ->having('count', '>', $totalStores)
            ->get();

        $withoutCode = DB::table('items')
            ->whereNull('item_code')
            ->select(
                DB::raw('LOWER(name) as name'),
                DB::raw('COUNT(DISTINCT site_store_id) as stores_count'),
                DB::raw('COUNT(*) as count'),
                DB::raw('MAX(price) as max_price'),
                DB::raw('MIN(price) as min_price'),
                DB::raw('AVG(price) as avg_price')
            )
            ->where('is_active', true)
            ->groupBy(DB::raw('LOWER(name)'))
            ->having('stores_count', '=', $totalStores)
            ->having('count', '>', $totalStores)
            ->get();

        return [
            'with_code' => $withCode,
            'without_code' => $withoutCode
        ];
    }

    /**
     * Restore hidden duplicate products
     *
     * @return void
     */
    public function restoreHiddenProducts(): void
    {
        Item::where('is_active', false)
            ->update(['is_active' => true]);
    }
}
