<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CategoryMapping;
use Phpml\FeatureExtraction\TokenCountVectorizer;
use Phpml\Math\Distance\Euclidean;
use Phpml\Tokenization\WordTokenizer;
use Phpml\FeatureExtraction\TfIdfTransformer;
use Phpml\Math\Distance\Cosine;
use Illuminate\Support\Str;

class CategorySimilarityService
{
    private $vectorizer;
    private $transformer;
    private $distance;

    public function __construct()
    {
        $this->vectorizer = new TokenCountVectorizer(new WordTokenizer());
        $this->transformer = new TfIdfTransformer();
        $this->distance = new Euclidean();
    }

    /**
     * Normalize category name for comparison
     *
     * @param string $name
     * @return string
     */
    private function normalizeName(string $name): string
    {

        $name = mb_strtolower($name, 'UTF-8');


        $name = preg_replace('/[^\p{L}\p{N}\s]/u', '', $name);
        $name = preg_replace('/\s+/', ' ', $name);


        return trim($name);
    }

    /**
     * Check if category name is too similar to existing categories
     *
     * @param string $categoryName
     * @param float $threshold
     * @return bool
     */
    public function isDuplicateCategory(string $categoryName, float $threshold = 0.9): bool
    {
        $normalizedNewName = $this->normalizeName($categoryName);


        $exactMatch = Category::whereRaw('LOWER(name) = ?', [$normalizedNewName])->exists();
        if ($exactMatch) {
            return true;
        }


        $categories = Category::pluck('name')->toArray();

        if (empty($categories)) {
            return false;
        }

        $categories[] = $categoryName;

        $this->vectorizer->fit($categories);
        $this->vectorizer->transform($categories);

        $this->transformer->fit($categories);
        $this->transformer->transform($categories);

        $newCategoryVector = end($categories);

        foreach ($categories as $index => $category) {
            if ($index === count($categories) - 1) {
                continue;
            }

            $similarity = 1 - $this->distance->distance($newCategoryVector, $category);
            if ($similarity >= $threshold) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find similar categories based on name similarity
     *
     * @param string $categoryName
     * @param float $threshold
     * @return array
     */
    public function findSimilarCategories(string $categoryName, float $threshold = 0.7): array
    {
        $categories = Category::pluck('name')->toArray();

        if (empty($categories)) {
            return [];
        }

        $categories[] = $categoryName;

        $this->vectorizer->fit($categories);
        $this->vectorizer->transform($categories);

        $this->transformer->fit($categories);
        $this->transformer->transform($categories);

        $newCategoryVector = end($categories);

        $similarCategories = [];
        foreach ($categories as $index => $category) {
            if ($index === count($categories) - 1) {
                continue;
            }

            $similarity = 1 - $this->distance->distance($newCategoryVector, $category);
            if ($similarity >= $threshold) {
                $similarCategories[] = [
                    'name' => $categories[$index],
                    'similarity' => $similarity
                ];
            }
        }

        usort($similarCategories, function ($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });

        return $similarCategories;
    }

    /**
     * Find the best matching category for a new category
     *
     * @param string $categoryName
     * @param float $threshold
     * @return Category|null
     */
    public function findBestMatchingCategory(string $categoryName, float $threshold = 0.7): ?Category
    {
        $similarCategories = $this->findSimilarCategories($categoryName, $threshold);

        if (empty($similarCategories)) {
            return null;
        }

        $bestMatch = $similarCategories[0];
        return Category::where('name', $bestMatch['name'])->first();
    }

    /**
     * Process a new category and find or create the appropriate mapping
     *
     * @param int $siteId
     * @param string $externalCategoryId
     * @param string $externalCategoryName
     * @return CategoryMapping
     */
    public function processCategory(int $siteId, string $externalCategoryId, string $externalCategoryName): CategoryMapping
    {

        if ($this->isDuplicateCategory($externalCategoryName)) {

            $existingCategory = $this->findBestMatchingCategory($externalCategoryName, 0.9);

            if ($existingCategory) {
                return CategoryMapping::findOrCreateMapping(
                    $siteId,
                    $externalCategoryId,
                    $externalCategoryName,
                    $existingCategory->id
                );
            }
        }


        $existingCategory = $this->findBestMatchingCategory($externalCategoryName, 0.7);

        if ($existingCategory) {
            return CategoryMapping::findOrCreateMapping(
                $siteId,
                $externalCategoryId,
                $externalCategoryName,
                $existingCategory->id
            );
        }


        $category = Category::create([
            'name' => $externalCategoryName,
            'slug' => Str::slug($externalCategoryName),
            'status' => 1
        ]);

        return CategoryMapping::findOrCreateMapping(
            $siteId,
            $externalCategoryId,
            $externalCategoryName,
            $category->id
        );
    }
}
