<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use App\CentralLogics\Helpers;
use App\Http\Resources\SlimItemResource;


class OfferController extends Controller {

    public function activeOffers(): JsonResponse
    {
        $cacheKey = 'active_offers';

        // Cache for 5 hours (18000 seconds)
        $offers = Cache::remember($cacheKey, 18000, function () {
            return Offer::active()
                ->withCount('items')
                ->orderBy('created_at', 'desc')
                ->get();
        });

        // UTF-8 sanitization
        $sanitized = \App\CentralLogics\Helpers::sanitizeResponseRecursively([
            'success' => true,
            'data' => $offers,
            'message' => 'Active offers retrieved successfully'
        ]);

        return response()->json($sanitized);
    }

    // Without Caching
    // public function activeOffers(): JsonResponse
    // {
    //     $offers = Offer::active()
    //         ->withCount('items')
    //         ->orderBy('created_at', 'desc')
    //         ->get();

    //     return response()->json([
    //         'success' => true,
    //         'data' => $offers,
    //         'message' => 'Active offers retrieved successfully'
    //     ]);
    // }
    
    // With Caching
    public function offerItems(Request $request, $offerId): JsonResponse
    {
        $request->validate([
            'per_page' => 'sometimes|integer|min:1|max:50',
        ]);

        $perPage = min($request->input('per_page', 20), 50); // Cap at 50, default 20

        $cacheKey = "offer_items:{$offerId}:page:{$request->input('page', 1)}:per_page:{$perPage}";

        // Cache for 2 hours (7200 seconds)
        $data = Cache::remember($cacheKey, 7200, function () use ($offerId, $perPage) {
            $offer = Offer::findOrFail($offerId);

            // Only get items within the offer's discount range
            $items = $offer->items()
                ->with(['category'])
                ->where('items.discount', '>=', $offer->discount_min)
                ->where('items.discount', '<=', $offer->discount_max)
                ->whereNotNull('items.discount')
                ->where('items.discount', '>', 0)
                ->orderBy('name')
                ->paginate($perPage);

            $groupedItems = $items->groupBy(function ($item) {
                return $item->category->name ?? 'Uncategorized';
            });

            return [
                'offer' => [
                    'id' => $offer->id,
                    'name' => $offer->name,
                    'reference' => $offer->reference,
                    'current_page' => $items->currentPage(),
                    'items_per_page' => $items->perPage(),
                    'total_items' => $items->total(),
                ],
                'items' => $groupedItems,
                'pagination' => [
                    'total' => $items->total(),
                    'per_page' => $items->perPage(),
                    'current_page' => $items->currentPage(),
                    'last_page' => $items->lastPage(),
                    'from' => $items->firstItem(),
                    'to' => $items->lastItem(),
                ],
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Items grouped by category.',
            'offer' => $data['offer'],
            'items' => $data['items'],
            'pagination' => $data['pagination'],
        ]);
    }



public function offerNewItems(Request $request, $offerId): JsonResponse
{
    $limit = min((int) $request->query('limit', 20), 50); // Cap at 50, default 20
    $offset = (int) $request->query('offset', 0);

    $cacheKey = "offer_items:{$offerId}:limit:{$limit}:offset:{$offset}";

    $data = Cache::remember($cacheKey, 7200, function () use ($offerId, $limit, $offset) {
        $offer = Offer::findOrFail($offerId);

        // Only get items with actual discounts (discount > 0 and not null)
        $query = $offer->items()
            ->where('items.discount', '>', 0)
            ->whereNotNull('items.discount');

        $total = $query->count();

        $items = $query->orderBy('name')
            ->skip($offset)
            ->take($limit)
            ->get();

        return [
            'products_count' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'page_products_count' => $items->count(),
            'items' => $items // Cache raw items, not Resource collection
        ];
    });

    // Apply SlimItemResource at response time (after cache retrieval)
    // Eloquent models cache correctly, accessors will work
    $data['products'] = SlimItemResource::collection($data['items']);
    unset($data['items']);

    return response()->json($data, 200);
}

    /**
     * Search items within a specific offer with filtering and pagination
     */
    public function search(Request $request, $offerId): JsonResponse
    {
        try {
            $request->validate([
                'query' => 'sometimes|string|max:255',
                'category_ids' => 'sometimes|array',
                'category_ids.*' => 'integer|exists:categories,id',
                'brand_ids' => 'sometimes|array', 
                'brand_ids.*' => 'integer|exists:brands,id',
                'min_price' => 'sometimes|numeric|min:0',
                'max_price' => 'sometimes|numeric|min:0|gte:min_price',
                'filter' => 'sometimes|array',
                'filter.*' => 'in:top_rated,popular,high,low,newest,oldest',
                'limit' => 'sometimes|integer|min:1|max:50',
                'offset' => 'sometimes|integer|min:0',
                'sort_by' => 'sometimes|in:name,price,rating,created_at',
                'sort_order' => 'sometimes|in:asc,desc',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Request validation failed',
                'error' => $e->getMessage()
            ], 400);
        }

        $limit = $request->input('limit', 20); // Reduced from 100 to 20
        $offset = $request->input('offset', 0);
        $query = $request->input('query', '');
        $categoryIds = $request->input('category_ids', []);
        $brandIds = $request->input('brand_ids', []);
        $minPrice = $request->input('min_price');
        $maxPrice = $request->input('max_price');
        $filters = $request->input('filter', []);
        $sortBy = $request->input('sort_by', 'name');
        $sortOrder = $request->input('sort_order', 'asc');

        $cacheKey = "offer_search:{$offerId}:" . md5(serialize($request->all()));

        try {
            $data = Cache::remember($cacheKey, 3600, function () use (
                $offerId, $limit, $offset, $query, $categoryIds, $brandIds, 
                $minPrice, $maxPrice, $filters, $sortBy, $sortOrder
            ) {
                $offer = Offer::findOrFail($offerId);
            
            $itemsQuery = $offer->items()
                ->with(['category', 'store', 'reviews'])
                ->active()
                ->where('items.discount', '>=', $offer->discount_min)
                ->where('items.discount', '<=', $offer->discount_max)
                ->whereNotNull('items.discount')
                ->where('items.discount', '>', 0);

            // Search by query
            if (!empty($query)) {
                $searchTerms = explode(' ', $query);
                $itemsQuery->where(function ($q) use ($searchTerms) {
                    foreach ($searchTerms as $term) {
                        $q->orWhere('name', 'like', "%{$term}%")
                          ->orWhere('description', 'like', "%{$term}%");
                    }
                });
            }

            // Filter by categories
            if (!empty($categoryIds)) {
                $itemsQuery->whereIn('category_id', $categoryIds);
            }

            // Filter by brands
            if (!empty($brandIds)) {
                $itemsQuery->whereHas('ecommerce_item_details', function ($q) use ($brandIds) {
                    $q->whereIn('brand_id', $brandIds);
                });
            }

            // Price range filter
            if ($minPrice !== null) {
                $itemsQuery->where('price', '>=', $minPrice);
            }
            if ($maxPrice !== null) {
                $itemsQuery->where('price', '<=', $maxPrice);
            }

            // Apply filters
            if (in_array('top_rated', $filters)) {
                $itemsQuery->withCount('reviews')->orderBy('reviews_count', 'desc');
            }
            if (in_array('popular', $filters)) {
                $itemsQuery->orderBy('order_count', 'desc');
            }
            if (in_array('high', $filters)) {
                $itemsQuery->orderBy('price', 'desc');
            }
            if (in_array('low', $filters)) {
                $itemsQuery->orderBy('price', 'asc');
            }
            if (in_array('newest', $filters)) {
                $itemsQuery->orderBy('created_at', 'desc');
            }
            if (in_array('oldest', $filters)) {
                $itemsQuery->orderBy('created_at', 'asc');
            }

            // Apply sorting
            if (!in_array('top_rated', $filters) && !in_array('popular', $filters) && 
                !in_array('high', $filters) && !in_array('low', $filters) &&
                !in_array('newest', $filters) && !in_array('oldest', $filters)) {
                $itemsQuery->orderBy($sortBy, $sortOrder);
            }

            $total = $itemsQuery->count();
            $items = $itemsQuery->skip($offset)->take($limit)->get();

            // Format items data
            Helpers::product_data_formatting($items, true, false, app()->getLocale());

            return [
                'offer' => [
                    'id' => $offer->id,
                    'name' => $offer->name,
                    'reference' => $offer->reference,
                ],
                'search_params' => [
                    'query' => $query,
                    'category_ids' => $categoryIds,
                    'brand_ids' => $brandIds,
                    'min_price' => $minPrice,
                    'max_price' => $maxPrice,
                    'filters' => $filters,
                    'sort_by' => $sortBy,
                    'sort_order' => $sortOrder,
                ],
                'pagination' => [
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset,
                    'has_more' => ($offset + $limit) < $total,
                    'current_page' => floor($offset / $limit) + 1,
                    'total_pages' => ceil($total / $limit),
                ],
                'items' => $items,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Search results retrieved successfully',
            'data' => $data,
        ]);
        
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Offer not found',
                'error' => 'The requested offer does not exist'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Search failed',
                'error' => 'An error occurred while searching items'
            ], 500);
        }
    }

    /**
     * Get available filters for offer items
     */
    public function getFilters($offerId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'categories' => [],
                'brands' => [],
                'price_range' => [
                    'min' => 0,
                    'max' => 1000,
                ],
                'available_filters' => [
                    'top_rated' => 'Top Rated',
                    'popular' => 'Popular',
                    'high' => 'Price: High to Low',
                    'low' => 'Price: Low to High',
                    'newest' => 'Newest',
                    'oldest' => 'Oldest',
                ],
                'sort_options' => [
                    'name' => 'Name',
                    'price' => 'Price',
                    'rating' => 'Rating',
                    'created_at' => 'Date Added',
                ],
            ],
        ]);
    }
    
}