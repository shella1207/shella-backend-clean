<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\Item;
use App\Models\Category;
use App\Models\Vendor;
use App\Models\Zone;
use Illuminate\Support\Facades\Storage;
use App\Traits\FileManagerTrait;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use App\Models\CategoryMapping;
use Illuminate\Support\Facades\Log;
use App\Models\ProfitClass;
use App\Models\CategoryStoreProfitClass;
use App\Models\Store;
use App\Models\SiteStore;
use App\Models\Brand;
use App\Models\Offer;

class FetchCarrefourProducts extends Command
{
    use FileManagerTrait;
    protected $signature = 'fetch:carrefour-products';
    protected $description = 'Fetch products from Carrefour API for each category and store them in the database';

    public $siteStore;

    public $offers;

    public function __construct()
    {
        parent::__construct();
        $this->siteStore = SiteStore::where('id', 1)->first();
        $this->offers = Offer::all();
    }
    public function handle()
{
    set_time_limit(0);
    ini_set('memory_limit', '8192M');
    Log::channel('products-fetch')->info('fetch:carrefour-products command started');
    try {
        $categoryMapping = CategoryMapping::where('site_store_id', 1)
            ->orderBy('external_category_id', 'asc')
            ->get();
        if ($categoryMapping->isEmpty()) {
            $this->error("No categories found for Carrefour Store");
            return 1;
        }

        $client = new Client([
            'base_uri' => 'https://www.carrefourksa.com/api/v8/',
            'verify'   => false,
            'timeout'  => 30,
            'headers'  => [
                'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                'Accept'          => 'application/json, text/javascript, */*; q=0.01',
                'Accept-Language' => 'ar-SA,ar;q=0.9,en-US;q=0.8,en;q=0.7',
                'Accept-Encoding' => 'gzip, deflate, br, zstd',
                'Connection'      => 'keep-alive',
                'Referer'         => 'https://www.carrefourksa.com/',
                'Origin'          => 'https://www.carrefourksa.com',
                'Sec-Fetch-Dest'  => 'empty',
                'Sec-Fetch-Mode'  => 'cors',
                'Sec-Fetch-Site'  => 'same-origin',
                'sec-ch-ua'       => '"Google Chrome";v="131", "Chromium";v="131", "Not_A Brand";v="24"',
                'sec-ch-ua-mobile' => '?0',
                'sec-ch-ua-platform' => '"Windows"',
                'storeid'         => 'mafsau',
                'appid'           => 'Reactweb',
                'visitorid'       => \Illuminate\Support\Str::uuid()->toString(),
                'userid'          => 'undefined',
                'lang'            => 'ar',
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

            // Add delay to avoid rate limiting (2-5 seconds random)
            sleep(rand(2, 5));

            $page = 1;
            $offset = 0;
            $totalProducts = 0;
            $products = [];

            do {
                // Add small delay between requests
                if ($page > 1) {
                    sleep(rand(1, 3));
                }
                
                try {
                $response = $client->get("categories/{$category->external_category_id}", [
                    'query' => [
                        'filter'            => '',
                        'sortBy'            => 'relevance',
                        'currentPage'       => $page,
                        'pageSize'          => 100,
                        'maxPrice'          => '',
                        'minPrice'          => '',
                        'areaCode'          => 'Granada%20-%20Riyadh',
                        'lang'              => 'ar',
                        'displayCurr'       => 'SAR',
                        'latitude'          => '24.7136',
                        'longitude'         => '46.6753',
                        'needVariantsData'  => true,
                        'nextOffset'        => '',
                        'requireSponsProducts' => true,
                        'responseWithCatTree' => true,
                        'depth'             => 3,
                    ]
                ]);
                
                } catch (RequestException $e) {
                    if ($e->hasResponse() && $e->getResponse()->getStatusCode() == 403) {
                        $this->error("403 Forbidden for category {$category->external_category_id} - Rate limited or blocked");
                        $this->warn("Waiting 30 seconds before retry...");
                        sleep(30);
                        
                        // Retry once with new visitorid
                        try {
                            $client = new Client([
                                'base_uri' => 'https://www.carrefourksa.com/api/v8/',
                                'verify'   => false,
                                'timeout'  => 30,
                                'headers'  => [
                                    'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                                    'Accept'          => 'application/json, text/javascript, */*; q=0.01',
                                    'Accept-Language' => 'ar-SA,ar;q=0.9,en-US;q=0.8,en;q=0.7',
                                    'Accept-Encoding' => 'gzip, deflate, br, zstd',
                                    'Connection'      => 'keep-alive',
                                    'Referer'         => 'https://www.carrefourksa.com/',
                                    'Origin'          => 'https://www.carrefourksa.com',
                                    'Sec-Fetch-Dest'  => 'empty',
                                    'Sec-Fetch-Mode'  => 'cors',
                                    'Sec-Fetch-Site'  => 'same-origin',
                                    'sec-ch-ua'       => '"Google Chrome";v="131", "Chromium";v="131", "Not_A Brand";v="24"',
                                    'sec-ch-ua-mobile' => '?0',
                                    'sec-ch-ua-platform' => '"Windows"',
                                    'storeid'         => 'mafsau',
                                    'appid'           => 'Reactweb',
                                    'visitorid'       => \Illuminate\Support\Str::uuid()->toString(),
                                    'userid'          => 'undefined',
                                    'lang'            => 'ar',
                                ]
                            ]);
                            
                            $response = $client->get("categories/{$category->external_category_id}", [
                                'query' => [
                                    'filter'            => '',
                                    'sortBy'            => 'relevance',
                                    'currentPage'       => $page,
                                    'pageSize'          => 100,
                                    'maxPrice'          => '',
                                    'minPrice'          => '',
                                    'areaCode'          => 'Granada%20-%20Riyadh',
                                    'lang'              => 'ar',
                                    'displayCurr'       => 'SAR',
                                    'latitude'          => '24.7136',
                                    'longitude'         => '46.6753',
                                    'needVariantsData'  => true,
                                    'nextOffset'        => '',
                                    'requireSponsProducts' => true,
                                    'responseWithCatTree' => true,
                                    'depth'             => 3,
                                ]
                            ]);
                        } catch (RequestException $retryException) {
                            $this->error("Retry failed for category {$category->external_category_id} - Skipping");
                            Log::channel('products-fetch')->error("Failed to fetch category {$category->external_category_id}: " . $retryException->getMessage());
                            break;
                        }
                    } else {
                        $this->error("Error fetching category {$category->external_category_id}: " . $e->getMessage());
                        Log::channel('products-fetch')->error("Error: " . $e->getMessage());
                        break;
                    }
                }
                
                $data = json_decode($response->getBody(), true);
                
                // Check if API response is valid
                if (!$data || !is_array($data)) {
                    $this->error("Invalid API response for category {$category->external_category_id}");
                    break;
                }
                
                $totalRecords = $data['totalProducts'] ?? 0;

                if (isset($data['products']) && is_array($data['products'])) {
                    $products = array_merge($products, $data['products']);
                } else {
                    $this->error("No products found in API response for category {$category->external_category_id}");
                    break;
                }
                $page++;
                $totalProducts += count($products);
                $offset=$offset+60;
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

        $this->info("Carrefour products import completed successfully");
        $this->siteStore->last_fetched_cat = 0;
        $this->siteStore->last_fetched_item = 0;
        $this->siteStore->save();
        Log::channel('products-fetch')->info('fetch:carrefour-products command ended');
        return 0;

    } catch (\Exception $e) {
        Log::channel('products-fetch')->info('fetch:carrefour-products command failed: ' . $e->getMessage());
        $this->error("Critical error: " . $e->getMessage());
        return 1;
    }
}
private function saveProducts(array $product,$category){
    try {
        $imageUrls = !empty($product['links']['defaultImages']) ? $product['links']['defaultImages'] : ['def.png'];
        foreach($imageUrls as $imageUrl){
            $images[] = [
                'img' => $imageUrl,
                'storage' => 'url'
            ];
        }
        $imageUrl = !empty($product['links']['images']) ? $product['links']['images'][0]['href'] : 'def.png';
        $price = (float)($product['price']['price'] ?? 0);
        $p_margin = 0;
        $cost = $price / (1 + ($p_margin / 100));
        $cost = round(max($cost, 0.01), 2);

        $undiscountedPrice = (float)($product['discount']['price'] ?? 0);
        $discount_type = 'percent';
        if ($undiscountedPrice > 0 && $undiscountedPrice > $price) {
            $discountPercentage = (($undiscountedPrice - $price) / $undiscountedPrice) * 100;
            $discountPercentage = round($discountPercentage, 2);
        } else {
            $discountPercentage = 0;
        }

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
            $item->price = $price;
            $item->store_site_id = 1;
            // $item->p_margin = 0;
            $item->cost = $cost;
            $item->price = $cost + $cost * $priceMargin;
            $item->discount = 0;
            $item->description =$product['description'] ?? '';
            $item->category_id = $category->id;
            $item->category_ids =json_encode($category_ids);
            $brand = Brand::where('name_ar', $product['brand']['name'])
                ->orWhere('name_en', $product['brand']['name'])
                // ->orWhere('slug', strtolower($product['brand']['name']))
                ->first();
            if($brand){
                $item->brand_id = $brand->id;
            }else{
                // Set to NULL if brand not found (brand_id = 1 doesn't exist)
                $item->brand_id = null;
            }
            // if (!empty($product['offers'])) {
            //     foreach ($product['offers'] as $p_offer) {
            //         foreach ($this->offers as $offer) {
            //             $exist = false;
            //             if ($offer->reference == $p_offer['id']) {
            //                 $this->info("Assign item " . $product['id'] . "to Offer " . $offer->id);
            //                 $item->offers()->syncWithoutDetaching([$offer->id]);
            //                 $exist = true;
            //                 break;
            //             }
            //         }
            //         if (!$exist) {
            //             $new_offer = Offer::where('reference', $p_offer['id'])->first();
            //             if (!$new_offer) {
            //                 $new_offer = Offer::create([
            //                     'reference' => $p_offer['id'],
            //                 ]);
            //             }
            //             $item->offers()->attach($new_offer->id);
            //             $this->info("Item " . $product['id'] . " assigned to new Added Offer with ID " . $new_offer->id);
            //         }
            //     }
            // }
            if(isset($product['price']['discount'])){
                $dis_amount = $product['price']['discount']['value'];
                $item->discount = $dis_amount;
                $item->discount_type = "percent";
                
                // Find the correct offer based on discount range using our new system
                $offer = Offer::findOfferForDiscount($dis_amount);
                if ($offer) {
                    // Remove from all offers first, then assign to correct one
                    $item->offers()->detach();
                    $item->offers()->attach($offer->id);
                    $this->info("Product " . $product['id'] . " assigned to offer " . $offer->reference . " with discount " . $dis_amount . "%");
                } else {
                    $this->warn("No offer found for product " . $product['id'] . " with discount " . $dis_amount . "%");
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
                $newItem->brand_id = $brand->id;
            }else{
                // Set to NULL if brand not found (brand_id = 1 doesn't exist)
                $newItem->brand_id = null;
            }
            $newItem->images = $images;
            $newItem->status = 1;
            $newItem->store_site_id = 1;
            $newItem->image = $imageUrl;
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
            $newItem->description =$product['description'] ?? '';
            // $newItem->cost = $cost;
            // $newItem->price = $price;
            // $newItem->p_margin = $p_margin;
            $newItem->discount = $discountPercentage;
            $newItem->tax_type = "percent";
            $newItem->discount_type = "percent";
            $newItem->store_id = 1;
            $newItem->stock = isset($product['availability']['isAvailable']) && $product['availability']['isAvailable'] ? ($product['availability']['max'] ?? 0) : 0;
            $newItem->module_id = 3;
            $newItem->unit_id = $unitId;
            $newItem->item_site_id = $product['id'];
            $newItem->slug = Str::slug($product['name']);
            $newItem->is_approved = 1;
            $newItem->status = 1;
            $newItem->veg = 0;
            $newItem->is_halal = 1;
            // $newItem->item_code = $product['ean'] ?? $product['code'] ?? null;
                $newItem->item_code = $product['barcode'] ?? $product['ean'];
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
            $newItem->price = $cost + $cost * $priceMargin;
            $newItem->save();
            // if(!empty($product['offers'])){
            //     foreach ($product['offers'] as $p_offer){
            //         foreach ($this->offers as $offer){
            //             $exist = false;
            //             if($offer->reference == $p_offer['id']){
            //                 $this->info("Assign item " . $product['id'] . " to Offer " . $offer->id);
            //                 $newItem->offers()->syncWithoutDetaching([$offer->id]);
            //                         $exist = true;
            //                     break;
            //             }
            //         }
            //         if(!$exist){
            //             $new_offer = Offer::where('reference', $p_offer['id'])->first();
            //             if(!$new_offer){
            //                 $new_offer = Offer::create([
            //                     'reference' => $p_offer['id'],
            //                 ]);
            //             }
            //             $newItem->offers()->attach($new_offer->id);
            //             $this->info("Item " . $product['id'] . " assigned to new Added Offer with ID " . $new_offer->id);
            //         }

            //     }
            // }
            if(isset($product['price']['discount'])){
                $dis_amount = $product['price']['discount']['value'];
                $newItem->discount = $dis_amount;
                $newItem->discount_type = "percent";
                
                // Find the correct offer based on discount range using our new system
                $offer = Offer::findOfferForDiscount($dis_amount);
                if ($offer) {
                    $newItem->offers()->attach($offer->id);
                    $this->info("Product " . $product['id'] . " assigned to offer " . $offer->reference . " with discount " . $dis_amount . "%");
                } else {
                    $this->warn("No offer found for product " . $product['id'] . " with discount " . $dis_amount . "%");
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
