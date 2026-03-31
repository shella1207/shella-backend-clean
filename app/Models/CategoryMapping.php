<?php

namespace App\Models;

use App\Services\CategorySimilarityService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class CategoryMapping extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'site_store_id',
        'category_id',
        'external_category_id',
        'external_category_name',
        'metadata',
        'similarity_score'
    ];

    protected $casts = [
        'metadata' => 'array',
        'similarity_score' => 'float'
    ];

    public function siteStore()
    {
        return $this->belongsTo(SiteStore::class, 'site_store_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('external_category_name')
            ->saveSlugsTo('slug');
    }

    public static function findOrCreateMapping($siteStoreId, $externalCategoryId, $externalCategoryName, $categoryId = null)
    {
        $mapping = static::firstOrCreate(
            [
                'site_store_id' => $siteStoreId,
                'external_category_id' => $externalCategoryId
            ],
            [
                'external_category_name' => $externalCategoryName,
                'category_id' => $categoryId
            ]
        );

        // If no category_id was provided, try to find a similar category
        if (!$mapping->category_id) {
            $similarityService = app(CategorySimilarityService::class);
            $existingCategory = $similarityService->findBestMatchingCategory($externalCategoryName);

            if ($existingCategory) {
                $mapping->update([
                    'category_id' => $existingCategory->id,
                    'similarity_score' => $similarityService->findSimilarCategories($externalCategoryName)[0]['similarity'] ?? null
                ]);
            }
        }

        return $mapping;
    }

    public function scopeWithSimilarity($query, $threshold = 0.7)
    {
        return $query->where('similarity_score', '>=', $threshold);
    }

    public function scopeWithoutCategory($query)
    {
        return $query->whereNull('category_id');
    }

    public function scopeBySiteStore($query, $siteStoreId)
    {
        return $query->where('site_store_id', $siteStoreId);
    }
}
