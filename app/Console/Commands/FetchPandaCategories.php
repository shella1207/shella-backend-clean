<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Category;
use App\Models\CategoryMapping;
use App\Traits\FileManagerTrait;
use GuzzleHttp\Client;

class FetchPandaCategories extends Command
{
    use FileManagerTrait;

    protected $signature = 'fetch:panda-categories';
    protected $description = 'Fetch categories from Panda API and store only Arabic categories in the database';

    public function handle()
    {
        $this->info('Fetching categories from Panda API...');
        $response = Http::withoutVerifying()->get('https://panda.sa/api/categories');


        if ($response->failed()) {
            $this->error('Failed to fetch categories.');
            return;
        }

        $categories = $response->json();

        if (!isset($categories['ar'])) {
            $this->error('Arabic categories not found.');
            return;
        }
        $totalProducts = count($categories['ar']);
        $this->line(string: print_r($totalProducts, true));

        foreach ($categories['ar'] as $category) {
            $this->saveCategoryWithChildren($category, 0,  1);
        }

        $this->info('Categories successfully saved.');
    }

    private function saveCategoryWithChildren(array $category, $parentId = 0, $storeId = 1, $position = 0)
    {
        try {

            $hasItems = $this->checkCategoryHasItems($category['id']);

            if (!$hasItems) {
                $this->info("Category {$category['name']} has no items, skipping...");
                return;
            }
            $this->line(print_r(count($category), true));

            $imageUrl = $category['grid_image_path'] ?? 'def.png';


            $savedCategory = Category::findOrCreateCategory(
                [
                    'name' => $category['name_ar'],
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
                    'site_store_id' => 2,
                    'external_category_id' => $category['id'],
                ],
                [
                    'external_category_name' => $category['name_ar'],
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


            if (isset($category['categories']) && is_array($category['categories'])) {
                foreach ($category['categories'] as $childCategory) {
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
                'base_uri' => 'https://api.panda.sa/v3/',
                'timeout'  => 50.0,
                'verify'   => false,
                'headers'  => [
                    'Accept' => 'application/json',
                    'x-panda-source' => 'PandaClick',
                    'x-pandaclick-agent' => '4',
                    'x-language' => 'ar'
                ]
            ]);

            $response = $client->get('products', [
                'query' => [
                    'page' => 1,
                    'category_id' => $categoryId,
                    'per_page' => 1
                ]
            ]);

            $data = json_decode($response->getBody(), true);

            if (isset($data['data']['products'])) {
                //                $this->error("Invalid API response structure");
                $this->line(string: print_r(count($data['data']['products']), true));
                return  isset($data['data']['products']) && is_array($data['data']['products'])  && count($data['data']['products']) > 0;
            }
            return false;
        } catch (\Exception $e) {
            $this->error("Error checking items for category {$categoryId}: " . $e->getMessage());
            return false;
        }
    }
}
