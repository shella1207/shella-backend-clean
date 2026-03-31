<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Category;
use App\Models\Vendor;
use App\Models\Zone;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Traits\FileManagerTrait;

class FetchRamzCategories extends Command
{    use FileManagerTrait;

    protected $signature = 'fetch:ramz-categories';
    protected $description = 'Fetch categories from Panda API and store only Arabic categories in the database';

    public function handle()
    {
        $this->info('Fetching categories from Panda API...');
        $response = Http::withoutVerifying()->get('https://api.ramzmarkets.com/api/category');


        if ($response->failed()) {
            $this->error('Failed to fetch categories.');
            return;
        }

        $categories = $response->json();


        if (!isset($categories['data']['category'])) {
            $this->error('Arabic categories not found.');
            return;
        }
        $totalProducts = count($categories['data']['category']);
        $this->line(string: print_r($totalProducts, true));

        foreach ($categories['data']['category'] as $category) {
            $this->saveCategoryWithChildren($category,0,4);
        }

        $this->info('Categories successfully saved.');
    }

    private function saveCategoryWithChildren(array $category, $parentId = 0, $storeId,$position=0  )
    {
        try {
            if (empty($category['name'])) {
                $this->warn("Skipping category with missing name (ID: {$category['id']})");
                return;
            }

            $imageUrl = $category['image'] ?? 'def.png';

            $savedCategory = Category::updateOrCreate(
                [
                    'name' => $category['name'],
                    'store_id' => $storeId,
                ],
                 [
                    'name' => $category['name'],
                    'image' => $imageUrl,
                    'parent_id' => $parentId,
                    'position' => $position,
                    'status' => 1,
                    'tax_cal' => 'default',
                    'tax' => 0,
                    'priority' => 0,
                    'cat_site_id' => $category['id'],
                    'module_id' => 3,
                    'store_id' => $storeId,
                    'slug' => Str::slug($category['slug']),
                    'featured' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            if (!empty($category['categories']) && is_array($category['categories'])) {
                foreach ($category['categories'] as $childCategory) {
                    $this->saveCategoryWithChildren($childCategory, $savedCategory->id, $storeId,1);
                }
            }

        } catch (\Exception $e) {
            $this->error("خطأ أثناء حفظ القسم: " . $e->getMessage());
        }
    }

}
