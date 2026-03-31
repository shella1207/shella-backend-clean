<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Http;

class SiteStore extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'api_url',
        'api_headers',
        'api_config',
        'is_active',
        'last_fetched_cat',
        'last_fetched_item'
    ];

    protected $casts = [
        'api_headers' => 'array',
        'api_config' => 'array',
        'is_active' => 'boolean'
    ];

    public function vendorEmployee(){
        return $this->hasMany(VendorEmployee::class);
    }

    public function categoryMappings()
    {
        return $this->hasMany(CategoryMapping::class);
    }

    public function items()
    {
        return $this->hasMany(Item::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get API headers with token
     *
     * @return array
     */
    public function getApiHeaders(): array
    {
        $headers = $this->api_headers ?? [];


        foreach ($headers as $key => $value) {
            if (str_contains($value, '{token}')) {
                $headers[$key] = str_replace('{token}', $this->getApiToken(), $value);
            }
        }

        return $headers;
    }

    /**
     * Get API endpoint URL
     *
     * @param string $endpoint
     * @return string
     */
    public function getApiEndpoint(string $endpoint): string
    {
        $config = $this->api_config ?? [];
        $path = $config[$endpoint] ?? $endpoint;

        return rtrim($this->api_url, '/') . '/' . ltrim($path, '/');
    }

    /**
     * Make API request
     *
     * @param string $method
     * @param string $endpoint
     * @param array $data
     * @return array
     */
    public function makeApiRequest(string $method, string $endpoint, array $data = []): array
    {
        $url = $this->getApiEndpoint($endpoint);
        $headers = $this->getApiHeaders();

        $response = Http::withHeaders($headers)
            ->$method($url, $data);

        if (!$response->successful()) {
            throw new \Exception("API request failed: " . $response->body());
        }

        return $response->json();
    }

    /**
     * Fetch categories from API
     *
     * @return array
     */
    public function fetchCategories(): array
    {
        return $this->makeApiRequest('get', 'category_endpoint');
    }

    /**
     * Fetch products from API
     *
     * @param array $params
     * @return array
     */
    public function fetchProducts(array $params = []): array
    {
        return $this->makeApiRequest('get', 'product_endpoint', $params);
    }

    /**
     * Search products
     *
     * @param string $query
     * @param array $params
     * @return array
     */
    public function searchProducts(string $query, array $params = []): array
    {
        $params['query'] = $query;
        return $this->makeApiRequest('get', 'search_endpoint', $params);
    }


}
