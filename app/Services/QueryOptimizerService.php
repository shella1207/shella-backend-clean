<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * QueryOptimizerService
 * 
 * Handles database query optimization and prevents N+1 query problems
 * Provides optimized query builders for different model types
 */
class QueryOptimizerService
{
    /**
     * Optimize item queries with proper eager loading and field selection
     * 
     * @param Builder $query Base query builder
     * @return Builder Optimized query builder
     */
    public function optimizeItemQueries(Builder $query): Builder
    {
        return $query->select([
            'id', 'name', 'price', 'image', 'store_id', 'category_id',
            'avg_rating', 'order_count', 'status', 'created_at', 'description',
            'discount', 'discount_type', 'stock', 'is_popular'
        ])
        ->with([
            'store:id,name,logo,address,phone,avg_rating',
            'category:id,name,image',
            'reviews:id,item_id,rating,comment,created_at' => function ($query) {
                $query->latest()->limit(5);
            },
            'addons:id,name,price' => function ($query) {
                $query->where('status', 1);
            }
        ]);
    }
    
    /**
     * Optimize store queries with proper eager loading
     * 
     * @param Builder $query Base query builder
     * @return Builder Optimized query builder
     */
    public function optimizeStoreQueries(Builder $query): Builder
    {
        return $query->select([
            'id', 'name', 'logo', 'address', 'phone', 'email',
            'avg_rating', 'active', 'zone_id', 'module_id', 'created_at',
            'delivery_time', 'minimum_order', 'free_delivery'
        ])
        ->with([
            'zone:id,name',
            'module:id,module_name',
            'items:id,store_id,name,price,image,status' => function ($query) {
                $query->where('status', 1)->limit(10);
            },
            'reviews:id,store_id,rating,comment' => function ($query) {
                $query->latest()->limit(5);
            }
        ]);
    }
    
    /**
     * Optimize order queries with proper eager loading
     * 
     * @param Builder $query Base query builder
     * @return Builder Optimized query builder
     */
    public function optimizeOrderQueries(Builder $query): Builder
    {
        return $query->select([
            'id', 'user_id', 'store_id', 'order_amount', 'order_status',
            'payment_status', 'created_at', 'delivery_address', 'delivery_charge',
            'coupon_discount_amount', 'coupon_title'
        ])
        ->with([
            'user:id,name,phone,email',
            'store:id,name,logo,phone',
            'orderDetails:id,order_id,item_id,price,quantity,item_name',
            'deliveryMan:id,f_name,l_name,phone'
        ]);
    }
    
    /**
     * Optimize category queries with proper eager loading
     * 
     * @param Builder $query Base query builder
     * @return Builder Optimized query builder
     */
    public function optimizeCategoryQueries(Builder $query): Builder
    {
        return $query->select([
            'id', 'name', 'image', 'parent_id', 'status', 'position',
            'module_id', 'created_at'
        ])
        ->with([
            'parent:id,name,image',
            'children:id,name,image,parent_id,status',
            'items:id,category_id,name,price,image,status' => function ($query) {
                $query->where('status', 1)->limit(20);
            }
        ]);
    }
    
    /**
     * Optimize user queries with proper eager loading
     * 
     * @param Builder $query Base query builder
     * @return Builder Optimized query builder
     */
    public function optimizeUserQueries(Builder $query): Builder
    {
        return $query->select([
            'id', 'f_name', 'l_name', 'phone', 'email', 'image',
            'is_active', 'created_at', 'email_verified_at'
        ])
        ->with([
            'orders:id,user_id,order_amount,order_status,created_at' => function ($query) {
                $query->latest()->limit(10);
            },
            'addresses:id,user_id,address,contact_person_name,contact_person_number'
        ]);
    }
    
    /**
     * Optimize zone queries with proper eager loading
     * 
     * @param Builder $query Base query builder
     * @return Builder Optimized query builder
     */
    public function optimizeZoneQueries(Builder $query): Builder
    {
        return $query->select([
            'id', 'name', 'status', 'created_at'
        ])
        ->with([
            'stores:id,zone_id,name,logo,active' => function ($query) {
                $query->where('active', 1)->limit(20);
            }
        ]);
    }
    
    /**
     * Enable query logging for debugging
     * 
     * @return void
     */
    public function enableQueryLogging(): void
    {
        if (config('app.debug')) {
            DB::enableQueryLog();
        }
    }
    
    /**
     * Get query log
     * 
     * @return array Query log
     */
    public function getQueryLog(): array
    {
        return DB::getQueryLog();
    }
    
    /**
     * Analyze slow queries and log them
     * 
     * @param int $thresholdMs Threshold in milliseconds (default: 100ms)
     * @return array Slow queries
     */
    public function analyzeSlowQueries(int $thresholdMs = 100): array
    {
        $queries = $this->getQueryLog();
        $slowQueries = [];
        
        foreach ($queries as $query) {
            if ($query['time'] > $thresholdMs) {
                $slowQueries[] = [
                    'sql' => $query['query'],
                    'time' => $query['time'],
                    'bindings' => $query['bindings'],
                    'connection' => $query['connection'] ?? 'default'
                ];
                
                // Log slow queries
                Log::warning('Slow query detected', [
                    'sql' => $query['query'],
                    'time_ms' => $query['time'],
                    'bindings' => $query['bindings']
                ]);
            }
        }
        
        return $slowQueries;
    }
    
    /**
     * Get query statistics
     * 
     * @return array Query statistics
     */
    public function getQueryStats(): array
    {
        $queries = $this->getQueryLog();
        
        if (empty($queries)) {
            return [
                'total_queries' => 0,
                'total_time' => 0,
                'average_time' => 0,
                'slow_queries' => 0
            ];
        }
        
        $totalTime = array_sum(array_column($queries, 'time'));
        $slowQueries = count(array_filter($queries, function ($query) {
            return $query['time'] > 100;
        }));
        
        return [
            'total_queries' => count($queries),
            'total_time' => $totalTime,
            'average_time' => $totalTime / count($queries),
            'slow_queries' => $slowQueries,
            'slow_query_percentage' => ($slowQueries / count($queries)) * 100
        ];
    }
    
    /**
     * Optimize pagination queries
     * 
     * @param Builder $query Base query builder
     * @param int $perPage Items per page
     * @param array $columns Columns to select
     * @return Builder Optimized pagination query
     */
    public function optimizePaginationQuery(Builder $query, int $perPage = 20, array $columns = ['*']): Builder
    {
        // Limit the number of items per page to prevent performance issues
        $perPage = min($perPage, 100);
        
        return $query->select($columns)
            ->limit($perPage);
    }
    
    /**
     * Add common filters to queries
     * 
     * @param Builder $query Base query builder
     * @param array $filters Filters to apply
     * @return Builder Query with filters
     */
    public function addCommonFilters(Builder $query, array $filters): Builder
    {
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                if (is_array($value)) {
                    $query->whereIn($field, $value);
                } else {
                    $query->where($field, $value);
                }
            }
        }
        
        return $query;
    }
    
    /**
     * Optimize search queries
     * 
     * @param Builder $query Base query builder
     * @param string $searchTerm Search term
     * @param array $searchFields Fields to search in
     * @return Builder Optimized search query
     */
    public function optimizeSearchQuery(Builder $query, string $searchTerm, array $searchFields): Builder
    {
        if (empty($searchTerm)) {
            return $query;
        }
        
        $query->where(function ($q) use ($searchTerm, $searchFields) {
            foreach ($searchFields as $field) {
                $q->orWhere($field, 'LIKE', "%{$searchTerm}%");
            }
        });
        
        return $query;
    }
    
    /**
     * Add proper ordering to queries
     * 
     * @param Builder $query Base query builder
     * @param string $orderBy Order by field
     * @param string $direction Order direction (asc/desc)
     * @return Builder Query with ordering
     */
    public function addOrdering(Builder $query, string $orderBy = 'created_at', string $direction = 'desc'): Builder
    {
        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';
        
        return $query->orderBy($orderBy, $direction);
    }
    
    /**
     * Optimize count queries
     * 
     * @param Builder $query Base query builder
     * @return int Optimized count
     */
    public function optimizeCountQuery(Builder $query): int
    {
        // Use count(*) for better performance
        return $query->count('*');
    }
    
    /**
     * Check if query is optimized
     * 
     * @param Builder $query Query to check
     * @return bool True if optimized
     */
    public function isQueryOptimized(Builder $query): bool
    {
        $sql = $query->toSql();
        
        // Check for common optimization indicators
        $hasSelect = strpos($sql, 'SELECT') !== false;
        $hasLimit = strpos($sql, 'LIMIT') !== false;
        $hasWhere = strpos($sql, 'WHERE') !== false;
        
        return $hasSelect && ($hasLimit || $hasWhere);
    }
    
    /**
     * Get query execution plan
     * 
     * @param Builder $query Query to analyze
     * @return array Execution plan
     */
    public function getQueryExecutionPlan(Builder $query): array
    {
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        
        // Replace bindings in SQL for analysis
        foreach ($bindings as $binding) {
            $sql = preg_replace('/\?/', "'{$binding}'", $sql, 1);
        }
        
        try {
            $plan = DB::select("EXPLAIN {$sql}");
            return $plan;
        } catch (\Exception $e) {
            Log::error('Failed to get query execution plan', [
                'sql' => $sql,
                'error' => $e->getMessage()
            ]);
            
            return [];
        }
    }
}
