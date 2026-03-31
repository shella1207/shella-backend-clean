<?php

namespace App\Console\Commands;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Console\Command;
use App\Models\Category;
use App\Models\CategoryMapping;

class FetchTamimiCategories extends Command
{
    protected $signature = 'fetch:tamimi-categories';
    protected $description = 'Fetch categories from Tamimi Markets API and store only categories with products in the database';

    public function handle()
    {
        $this->info('Fetching categories from Tamimi API...');

        $url = 'https://shop.tamimimarkets.com/api/category';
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

            if (!empty($categories) && isset($categories['data']['category'])) {
                foreach ($categories['data']['category'] as $category) {
                    $this->saveCategoryWithChildren($category , 0 , 1);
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
            

            $imageUrl = $category['image'] ?? 'default.png';
            
            $savedCategory = Category::findOrCreateCategory(
                [
                    'name' => $category['name'],
                    'image' => $imageUrl,
                    'parent_id' => $parentId,
                    'position' => $position,
                    'status' => $category['status'] == 'ENABLED' ? 1 : 0,
                    'module_id' => 3,
                    'is_active' => true
                ]
            );
            $savedCategory->slug = $category['slug'];
            $savedCategory->save();
            $savedCategory->stores()->attach($storeId);


            $categoryMapping = CategoryMapping::firstOrCreate(
                [
                    'site_store_id' => 3,
                    'external_category_id' => $category['id'],
                ],
                [
                    'external_category_name' => $category['name'],
                    'category_id' => $savedCategory->id,
                ]
            );
            $categoryMapping->slug = $category['slug'];
            $categoryMapping->save();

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

            if (!empty($category['subCategories'])) {
                foreach ($category['subCategories'] as $subCategory) {
                    $this->saveCategoryWithChildren($subCategory, $savedCategory->id);
                }
            }
        } catch (\Exception $e) {
            $this->error("Error saving category {$category['name']}: " . $e->getMessage());
        }
    }

    
}
