<?php

namespace App\Console\Commands;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Console\Command;
use App\Models\Category;

use App\Models\CategoryMapping;

use App\Traits\FileManagerTrait;

class FetchCarrefourCategories extends Command
{
    use FileManagerTrait;


    protected $signature = 'fetch:carrefour-categories';
    protected $description = 'Fetch categories from Carrefour KSA API and store only Arabic categories in the database';

    public function handle()
    {
        $this->info('Fetching categories from Carrefour API...');

        $url = 'https://www.carrefourksa.com/api/v1/menu?lang=ar&displayCurr=SAR&latitude=24.7136&longitude=46.6753';

        $headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/134.0.0.0 Safari/537.36 Edg/134.0.0.0',
            'Accept' => '*/*',
            'Accept-Encoding' => 'gzip, deflate, br',
            'Connection' => 'keep-alive',
            'storeid' => 'mafsau',
            // 'appid' => 'Reactweb',
            'visitorid' => 'FD1F26D3-EBAD-8DA7-86B1-61483584B83E',
            // 'userid' => 'undefined',
            'verify' => false,
        ];

        $client = new Client([
            'timeout' => 60,
            'verify' => false,
        ]);

        try {
            $response = $client->request('GET', $url, [
                'headers' => $headers,
            ]);

            $categories = json_decode($response->getBody()->getContents(), true);
            // $this->line(string: print_r($categories, true));
            if (!empty($categories) && isset($categories['foodCategories'])) {
                foreach ($categories['foodCategories'] as $category) {
                    $this->saveCategoryWithChildren($category, 0, 1);
                }
            } else {
                $this->error('Invalid category structure or no categories found.');
            }

            $this->info('Categories successfully saved.');
        } catch (RequestException $e) {
            $this->error('Error fetching categories: ' . $e->getMessage());
        }
    }
    private function saveCategoryWithChildren(array $category, $parentId = 0, $storeId = 1 , $position = 0)
    {
        try {

            $hasItems = $this->checkCategoryHasItems($category['id']);


            if (!$hasItems) {
                $this->info("Category {$category['name']} has no items, skipping...");
                return;
            }
            $imageUrl = $category['thumbnail']["url"] ?? $category['thumbnail']??'def.png';
            if (is_array($imageUrl)) {
                $imageUrl = 'def.png';
            }
            $this->line(print_r($imageUrl, true));
            $savedCategory = Category::findOrCreateCategory(
                [
                    'name' => $category['nameAr'],
                    'image' => $imageUrl,
                    'parent_id' => $parentId,
                    'position' => $position,
                    'cat_site_id' =>  $category['id'],
                    'status' => 1,
                    'module_id' => 3,
                    'is_active' => true
                ]
            );
            $savedCategory->stores()->attach($storeId);

            $categoryMapping = CategoryMapping::firstOrCreate(
                [
                    'site_store_id' => 1,
                    'external_category_id' => $category['id'],
                ],
                [
                    'external_category_name' => $category['nameAr'],
                    'category_id' => $savedCategory->id,
                ]
            );

            $savedCategory->translations()->updateOrCreate(
                [
                    'translationable_type' => Category::class,
                    'translationable_id' => $savedCategory->id,
                    'locale' => 'ar'
                ],
                [
                    'name' => $category['name']
                ]
            );

            if (isset($category['subcategories']) && is_array($category['subcategories'])) {
                foreach ($category['subcategories'] as $childCategory) {
                    $this->saveCategoryWithChildren($childCategory, $savedCategory->id, $storeId, 1);
                }
            }
        } catch (\Exception $e) {
            $this->error("Error saving category {$category['name']}: " . $e->getMessage());
        }
    }

    private function checkCategoryHasItems($categoryId)
    {
        try {

            $client = new Client([
                'base_uri' => 'https://www.carrefourksa.com/api/v8/',
                'timeout'  => 30.0,
                'verify'   => false,
                'headers'  => [
                    'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/134.0.0.0 Safari/537.36 Edg/134.0.0.0',
                    'Accept'          => 'application/json, text/javascript, */*; q=0.01',
                    'Accept-Encoding' => 'gzip, deflate, br',
                    'Connection'      => 'keep-alive',
                    'Referer'         => 'https://www.carrefourksa.com/',
                    'storeid'         => 'mafsau',
                    'appid'           => 'Reactweb',
                    'visitorid'       => 'FD1F26D3-EBAD-8DA7-86B1-61483584B83E',
                    'userid'          => 'undefined',
                    'lang'            => 'ar',
                ]
            ]);
            $response = $client->get("categories/{$categoryId}", [
                'query' => [
                    'filter'            => '',
                    'sortBy'            => 'relevance',
                    'currentPage'       => 1,
                    'pageSize'          => 1,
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

            $data = json_decode($response->getBody(), true);

            // if (isset($data['products'])) {
            //     //                $this->error("Invalid API response structure");
            //     $this->line(string: print_r($data['pagination']['pageSize'], true));
            //     return isset($data['pagination']['pageSize']) && $data['pagination']['pageSize'] > 0;
            // }

            if (isset($data['products']) && is_array($data['products'])) {
                if (isset($data['pagination']) && isset($data['pagination']['pageSize'])) {
                    $this->line(print_r($data['pagination']['pageSize'], true));
                    return $data['pagination']['pageSize'] > 0;
                } else {
                    return count($data['products']) > 0;
                }
            }

            return false;
        } catch (\Exception $e) {
            $this->error("Error checking items for category {$categoryId}: " . $e->getMessage());
            return false;
        }
    }
}
