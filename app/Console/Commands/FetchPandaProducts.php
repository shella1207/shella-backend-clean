<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\Item;
use App\Models\Category;
use App\Models\Store;
use App\Models\CategoryStoreProfitClass;
use Illuminate\Support\Facades\Storage;
use App\Traits\FileManagerTrait;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Client;
use App\Models\ProfitClass;
use App\Models\CategoryMapping;
use Illuminate\Support\Facades\Log;
use App\Models\SiteStore;
use App\Models\Brand;
use App\Models\Offer;


class FetchPandaProducts extends Command
{
     use FileManagerTrait;

    protected $signature = 'fetch:panda-products';
    protected $description = 'Fetch products from Panda API and store Arabic products in the database';

    public $siteStore;

    public $offers;

    public function __construct()
    {
        parent::__construct();
        $this->siteStore = SiteStore::where('id', 2)->first();
        $this->offers = Offer::all();
    }
    public function handle()
{
    set_time_limit(0);
    ini_set('memory_limit', '8192M');
        Log::channel('products-fetch')->info('fetch:panda-products command started');
        try {
        $categoryMapping = CategoryMapping::where('site_store_id', 2)
            ->orderBy('external_category_id', 'asc')
            ->get();
        if ($categoryMapping->isEmpty()) {
            $this->error("No categories found for Panda Store");
            return 1;
        }

        $client = new Client([
            'base_uri' => 'https://api.panda.sa/v3/',
            'timeout'  => 60.0,
            'verify'   => false,
            'headers'  => [
                'Accept' => 'application/json',
                'x-panda-source' => 'PandaClick',
                'x-pandaclick-agent' => '4',
                'x-language' => 'ar'
            ]
        ]);
            $fetchCategory = false;
            $fetchProduct = false;
        foreach ($categoryMapping as $category) {
            if($this->siteStore->last_fetched_cat && $this->siteStore->last_fetched_cat!= 0 && $this->siteStore->last_fetched_cat >= $category->external_category_id){
                $this->info("Skipping category: {$category->external_category_id} as it was already fetched.");
                continue;
                } else {
                    $fetchCategory = true;
                }
            if($fetchCategory){
                $this->info("Processing category: {$category->external_category_id}");
                $page = 1;
                $offset = 30;
                $totalProducts = 0;
                $products = [];

                do {
                    $response = $client->get('products', [
                        'query' => [
                            'page' => $page,
                            'category_id' => $category->external_category_id,
                            'per_page' => 100
                        ]
                    ]);

                    $data = json_decode($response->getBody(), true);
                    $totalRecords = $data['data']['total_records'];
                    if (isset($data['data']['products']) && is_array($data['data']['products'])) {
                        $products = array_merge($products, $data['data']['products']);
                    }else{
                        $this->error("Invalid API response structure");
                        break;
                    }

                         $page++;
                        $totalProducts += count($data['data']['products']);
                        $offset=$offset+30;
                        // $this->line(string: print_r($offset, true));
                        $this->line(string: print_r('Current Products Array: '.$totalProducts, true));
                        $this->line(string: print_r('Total Products: '. $totalRecords, true));
                    } while ($totalProducts<$totalRecords);

                    usort($products, function ($a, $b) {
                        return $a['id'] <=> $b['id'];
                    });

                    foreach ($products as $product) {
                        if($this->siteStore->last_fetched_item && $this->siteStore->last_fetched_item !=0 && $this->siteStore->last_fetched_item > $product['id']){
                            $this->info("Skipping product: {$product['id']} as it was already fetched.");
                            continue;
                        } else {
                            $fetchProduct = true;
                        }
                        if($fetchProduct){
                        if (!empty($product) && isset($product)) {
                            $categories = Category::where('id',$category->category_id )->first();
                            $this->info('Proccessing Product:' . $product['id']);
                            $this->saveProducts($product, $categories);
                            $this->siteStore->last_fetched_item = $product['id'];
                            $this->siteStore->save();
                        } else {
                            $this->error('Invalid category structure or no categories found.');
                        }
                        }
                    }

                $this->info("Processed {$totalProducts} products for category: {$category->id} page :{$page} offset :{$offset} totalProducts :{$totalProducts} ");
                $this->info("Processed {$totalProducts} products for category: {$category->id} page :{$page} offset :{$offset} totalProducts :{$totalProducts} ");
                $this->siteStore->last_fetched_cat = $category->external_category_id;
                $this->siteStore->last_fetched_item = 0;
                $this->siteStore->save();
            }
        }
    $this->info("Panda products import completed successfully");
    $this->siteStore->last_fetched_cat = 0;
    $this->siteStore->last_fetched_item = 0;
    $this->siteStore->save();

    Log::channel('products-fetch')->info('fetch:panda-products command ended');
    return 0;

    } catch (\Exception $e) {
        Log::channel('products-fetch')->info('fetch:panda-products command failed: ' . $e->getMessage());
        $this->error("Critical error: " . $e->getMessage());
        return 1;

    }
}
private function saveProducts(array $product,$category){
    try {
        $imageUrls = !empty($product['varieties'][0]['images']) ? $product['varieties'][0]['images'] : ['def.png'];
        foreach($imageUrls as $imageUrl){
            $images[] = [
                'img' => $imageUrl[0],
                'storage' => 'url'
            ];
        }
        $imageUrl = !empty($product['varieties'][0]['images'][0][0]) ? $product['varieties'][0]['images'][0][0] : 'def.png';
        $priceString = $product['varieties'][0]['price'] ?? '0';
        $undiscountedPriceString = $product['varieties'][0]['undiscounted_price'] ?? '0';
        $price = (float)str_replace(',', '.', $priceString);
        $undiscountedPrice = (float)str_replace(',', '.', $undiscountedPriceString);

        if ($undiscountedPrice > 0 && $undiscountedPrice > $price) {
            $discountPercentage = (($undiscountedPrice - $price) / $undiscountedPrice) * 100;
            $discountPercentage = round($discountPercentage, 2);
        } else {
            $discountPercentage = 0;
        }


        $cost = $price;
        $cost = round(max($cost, 0.01), 2);

            $category_ids = [];

        if ($category->parent_id!=0) {
            $parentCategories = Category::where('id',$category->parent_id )->first();
            if ($parentCategories->parent_id!=0) {
            $category_ids[] = ['id' => $parentCategories->parent_id, 'position' => 0];
            $category_ids[] = ['id' => $category->parent_id, 'position' => 1];
            $category_ids[] = ['id' => $category->id, 'position' => 2];
            }else{
            $category_ids[] = ['id' => $category->parent_id, 'position' => 0];
            $category_ids[] = ['id' => $category->id, 'position' => 1];
            }

        } else {
            $category_ids[] = ['id' => $category->id, 'position' => 0];
        }



        $uintId=isset($product['varieties'][0]) ? $product['varieties'][0]['unit']=="حبة" ||$product['varieties'][0]['unit']=="مل"?1:2: 1;
        // $imageUrl = !empty($product['varieties'][0]['images'][0]) ? $product['varieties'][0]['images'][0][0] : $product['varieties'][0]['imageURL']??'def.png';
        $stock=isset($product['varieties'][0]) ? $product['varieties'][0]['max_quantity']:1;
        $p_margin = 0;
        $cost = $price / (1 + ($p_margin / 100));
        $cost = round(max($cost, 0.01), 2);
        $unitId=isset($product['unit']['unitOfMeasure']) && $product['unit']['unitOfMeasure'] ? ($product['unit']['unitOfMeasure']=="Kilo"?2 :1) : 1;
        $item = Item::where("item_site_id", $product['id'])->first();
        if ($item != null) {
            $p_margin = $item->p_margin;
            $store = Store::find($item->store_id);
            $relation = CategoryStoreProfitClass::where('category_id', $item->category_id)
                ->where(function ($query) use ($item) {
                $query->whereJsonContains('store_ids', (string) $item->store_id)
                      ->orWhere('all_stores', 1);
                })
                ->first();
            $profit_class = $relation ? ProfitClass::find($relation->profit_class_id) : null;

            if ($store && $item->cat_exclude && !$item->store_exclude) {
                // Use only store margin
                $priceMargin = $store->p_margin / 100;
            } elseif (!$item->cat_exclude && $item->store_exclude) {
                // Use only Profit Class margin
                $priceMargin = $profit_class ? $profit_class->p_margin / 100 : 0;
            } elseif ($item->cat_exclude && $item->store_exclude) {
                // Use only the product margin
                $priceMargin = 0;
            } else {
                // Use both store and category margins
                $priceMargin = ($store ? $store->p_margin / 100 : 0) + ($profit_class ? $profit_class->p_margin / 100 : 0);
            }
            $priceMargin += $p_margin;
            $item->status = 1;
            // $item->panda_id = $item->id;
            $item->store_site_id = 2;
            $item->p_margin = 0;
            $item->cost = $cost;
            // SMART PRICE LOGIC: Use undiscounted price if available and > 0, otherwise use selling price
            $item->price = ($undiscountedPrice > 0) ? $undiscountedPrice : $price;
            // Don't reset discount to 0 - let the offer assignment logic handle it
            $item->description =isset($product['availability']['description'])?$product['availability']['description']: '';
            $item->category_id = $category->id;
            $item->category_ids =json_encode($category_ids);
            $item->stock = $stock;
            // Aziz - CRITICAL FIX: Update item_code for existing items so they can be matched with Carrefour items 🎯
            // Without this, orders can't find items in Panda when matching by item_code (barcode)
            if (isset($product['varieties'][0]['barcode'])) {
                $item->item_code = $product['varieties'][0]['barcode'];
            }
            $brand = Brand::where('name_ar', $product['brand']['name'])
                ->orWhere('name_en', $product['brand']['name'])
                // ->orWhere('slug', strtolower($product['brand']['name']))
                ->first();
            if($brand){
                // $brand = Brand::create(
                //     [
                //         'name' => $product['brand']['name'],
                //         'slug' => '',
                //         'status' => 0
                //         ]
                // );
                $item->brand_id = $brand->id;
            }else{
                $item->brand_id = null;
            }
            
            // Save the updated item to database
            $item->save();
            
            if($product['varieties'][0]['show_discount'] && $discountPercentage > 0){
                $item->discount = $discountPercentage;
                $item->discount_type = "percent";
                
                // Find the correct offer based on discount range using our new system
                $offer = Offer::findOfferForDiscount($discountPercentage);
                if ($offer) {
                    // Remove from all offers first, then assign to correct one
                    $item->offers()->detach();
                    $item->offers()->attach($offer->id);
                    $this->info("Product " . $product['id'] . " assigned to offer " . $offer->reference . " with discount " . $discountPercentage . "%");
                } else {
                    $this->warn("No offer found for product " . $product['id'] . " with discount " . $discountPercentage . "%");
                }
                $item->save();
            } else {
                // If no discount, remove from all offers
                $item->discount = 0;
                $item->offers()->detach();
                $item->save();
            }
        }else{
            $newItem = new Item();
            $brand = Brand::where('name_ar', $product['brand']['name'])
                ->orWhere('name_en', $product['brand']['name'])
                // ->orWhere('slug', strtolower($product['brand']['name']))
                ->first();
            if($brand){
                // $brand = Brand::create(
                //     [
                //         'name' => $product['brand']['name'],
                //         'slug' => '',
                //         'status' => 0
                //         ]
                // );
                $newItem->brand_id = $brand->id;
            }else{
                $newItem->brand_id = null;
            }
            $newItem->images = $images;
            $newItem->image = $imageUrl;
            $newItem->status = 1;
            $newItem->store_site_id = 2;
            $newItem->category_id = $category->id;
            $newItem->category_ids =json_encode($category_ids);
            $newItem->variations = json_encode([

            ]);
            $newItem->add_ons = json_encode([

            ]);
            $newItem->choice_options = json_encode([

            ]);
            $newItem->food_variations = json_encode([

            ]);
            $newItem->name = $product['name'];
            $newItem->description =isset($product['availability']['description'])?$product['availability']['description']: '';
            $newItem->cost = $cost;
            $newItem->discount = $discountPercentage;
            $newItem->tax_type = "percent";
            $newItem->discount_type = "percent";
            $newItem->store_id = 1;
            $newItem->stock = $stock;
            $newItem->module_id = 3;
            $newItem->unit_id = $unitId;
            $newItem->item_site_id = $product['id'];
            $newItem->slug = Str::slug($product['name']);
            $newItem->is_approved = 1;
            $newItem->status = 1;
            $newItem->veg = 0;
            $newItem->is_halal = 1;
            // $newItem->item_code = $product['ean'] ?? $product['code'] ?? null;
                $newItem->item_code = $product['varieties'][0]['barcode'];
            $newItem->attributes = json_encode([]);
            $newItem->add_ons = json_encode([]);
            $newItem->maximum_cart_quantity = 10;
            $newItem->available_time_starts = '00:00:00';
            $newItem->available_time_ends = '23:59:59';
            $newItem->avg_rating = 0.0;
            $store = Store::find($newItem->store_id);
            $relation = CategoryStoreProfitClass::where('category_id', $newItem->category_id)
                ->where(function ($query) use ($newItem) {
                $query->whereJsonContains('store_ids', (string) $newItem->store_id)
                      ->orWhere('all_stores', 1);
                });
            $relation = CategoryStoreProfitClass::where('category_id', $newItem->category_id)
                ->where(function ($query) use ($newItem) {
                $query->whereJsonContains('store_ids', (string) $newItem->store_id)
                      ->orWhere('all_stores', 1);
                })
                ->first();
            $profit_class = $relation ? ProfitClass::find($relation->profit_class_id) : null;

            if ($store && $newItem->cat_exclude && !$newItem->store_exclude) {
                // Use only store margin
                $priceMargin = $store->p_margin / 100;
            } elseif (!$newItem->cat_exclude && $newItem->store_exclude) {
                // Use only Profit Class margin
                $priceMargin = $profit_class ? $profit_class->p_margin / 100 : 0;
            } elseif ($newItem->cat_exclude && $newItem->store_exclude) {
                // Use only the product margin
                $priceMargin = 0;
            } else {
                // Use both store and category margins
                $priceMargin = ($store ? $store->p_margin / 100 : 0) + ($profit_class ? $profit_class->p_margin / 100 : 0);
            }
            $newItem->p_margin = $p_margin;
            $newItem->cost = $cost;
            // SMART PRICE LOGIC: Use undiscounted price if available and > 0, otherwise use selling price
            $newItem->price = ($undiscountedPrice > 0) ? $undiscountedPrice : $price;
            $newItem->save();
            if($product['varieties'][0]['show_discount'] && $discountPercentage > 0){
                $newItem->discount = $discountPercentage;
                $newItem->discount_type = "percent";
                
                // Find the correct offer based on discount range using our new system
                $offer = Offer::findOfferForDiscount($discountPercentage);
                if ($offer) {
                    $newItem->offers()->attach($offer->id);
                    $this->info("Product " . $product['id'] . " assigned to offer " . $offer->reference . " with discount " . $discountPercentage . "%");
                } else {
                    $this->warn("No offer found for product " . $product['id'] . " with discount " . $discountPercentage . "%");
                }
                $newItem->save();
            } else {
                // If no discount, set discount to 0
                $newItem->discount = 0;
                $newItem->discount_type = "percent";
                $newItem->save();
            }
        }
    } catch (\Exception $e) {
        $this->error("Error processing product: {$e->getMessage()}");
    }
}

}
