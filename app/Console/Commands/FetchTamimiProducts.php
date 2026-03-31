<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use App\Models\Item;
use App\Models\Category;
use App\Models\CategoryMapping;
use App\Models\Store;
use App\Models\CategoryStoreProfitClass;
use App\Models\ProfitClass;
use Illuminate\Support\Str;

class FetchTamimiProducts extends Command
{
    protected $signature = 'fetch:tamimi-products';
    protected $description = 'Fetch each Tamimi product variant as its own Item';

    public function handle()
    {
        $mappings = CategoryMapping::where('site_store_id', 3)->get();
        if ($mappings->isEmpty()) {
            $this->error('No category mappings found.');
            return 1;
        }

        $client = new Client([
            'base_uri' => 'https://shop.tamimimarkets.com/api/',
            'timeout'  => 60,
            'verify'   => false,
            'headers'  => ['Accept' => 'application/json'],
        ]);

        foreach ($mappings as $map) {
            $this->info("Processing category: {$map->slug}");
            $page = 1;

            do {
                $resp = $client->get('product', [
                    'query' => [
                        'category'   => $map->slug,
                        'facetSort'  => 'A-Z',
                        'layoutType' => 'GRID',
                        'sorting'    => 'POPULARITY',
                        'page'       => $page,
                    ],
                ]);
                $json     = json_decode($resp->getBody(), true);
                $products = $json['data']['product'] ?? [];
                $count    = count($products);
                $this->info("Fetched {$count} products on page {$page}");

                foreach ($products as $prod) {
                    $cat = Category::find($map->category_id);
                    if ($cat) {
                        foreach ($prod['variants'] as $variant) {
                            $this->saveVariantAsItem($prod, $variant, $cat);
                        }
                    }
                }

                $page++;
            } while ($count > 0);
        }
        $this->info('All variants imported successfully.');
        return 0;
    }

   private function saveVariantAsItem(array $product, array $variant, Category $category)
    {
        // Determine a unique identifier for the variant
        $variantKey = $variant['id'] ?? $variant['clientItemId'];

        // Build category_ids array
        $category_ids = [];
        if ($category->parent_id && $category->parent_id != 0) {
            $category_ids[] = ['id' => $category->parent_id, 'position' => 1];
            $category_ids[] = ['id' => $category->id, 'position' => 2];
        } else {
            $category_ids[] = ['id' => $category->id, 'position' => 1];
        }

        // Extract store data
        $storeData   = $variant['storeSpecificData'][0] ?? [];
        $mrp         = isset($storeData['mrp']) ? (float) str_replace(',', '.', $storeData['mrp']) : 0;
        $undisc      = isset($storeData['undiscounted_price'])
                        ? (float) str_replace(',', '.', $storeData['undiscounted_price'])
                        : $mrp;
        $discountVal = (float) ($storeData['discount'] ?? 0);

        // Calculate discount percentage from original price
        $discountPct = $undisc > 0 ? round(($discountVal / $undisc) * 100, 2) : 0;
        // Keep price as original undiscounted price
        $price       = $undisc;

        // Image 
        $image = $variant['images'][0] ?? 'def.png';

        // Prepare images in the required structure
        $imageUrls = !empty($variant['images']) ? $variant['images'] : [['def.png']];
        $images = [];
        foreach ($imageUrls as $imgArr) {
            $images[] = [
                'img' => $imgArr,
                'storage' => 'url',
            ];
        }

        // Profit class & cost
        $store      = Store::find(1);
        $relation   = CategoryStoreProfitClass::where('category_id', $category->id)
                        ->where(function($q) use($store) {
                            $q->whereJsonContains('store_ids', (string)$store->id)
                              ->orWhere('all_stores', 1);
                        })->first();
        $profitCls  = $relation ? ProfitClass::find($relation->profit_class_id) : null;
        $margRate   = (($store->p_margin ?? 0) + ($profitCls->p_margin ?? 0)) / 100;
        $cost       = round(max($price / (1 + $margRate), 0.01), 2);

        // Prepare Item data
        $itemData = [
            'name'            => $variant['fullName'],            
            'description'     => $product['description'] ?? '',
            'image'           => $image,
            'images'          => $images,
            'category_id'     => $category->id,
            'category_ids'    => json_encode($category_ids),
            'item_site_id'    => $variantKey,
            'slug'            => Str::slug($variant['fullName']),
            'unit_id'         => ($storeData['unit'] ?? 1) >= 1000 ? 2 : 1,
            'cost'            => $cost,
            'price'           => $price,
            'discount'        => $discountPct,
            'stock'           => $storeData['stock'] ?? 0,
            'variations'      => json_encode([]),
            'add_ons'         => json_encode([]),
            'choice_options'  => json_encode([]),
            'food_variations' => json_encode([]),
            'store_id'        => 1,
            'module_id'       => 3,
            'is_approved'     => 1,
            'status'          => 1,
            'store_site_id'  => 3,
            'item_code'  => 0,

        ];

        // Upsert by item_site_id
        Item::updateOrCreate(
            ['item_site_id' => $variantKey],
            $itemData
        );
    }
}
