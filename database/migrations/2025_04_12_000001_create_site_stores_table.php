<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::create('site_stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('api_url');
            $table->json('api_headers')->nullable();
            $table->json('api_config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Insert all six sites with their details
        DB::table('site_stores')->insert([
            [
                'name' => 'Carrefour',
                'slug' => 'carrefour',
                'api_url' => 'https://api.carrefour.com',
                'api_headers' => json_encode([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer {token}'
                ]),
                'api_config' => json_encode([
                    'category_endpoint' => '/categories',
                    'product_endpoint' => '/products',
                    'search_endpoint' => '/search',
                    'currency' => 'SAR'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Panda',
                'slug' => 'panda',
                'api_url' => 'https://api.panda.com',
                'api_headers' => json_encode([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer {token}'
                ]),
                'api_config' => json_encode([
                    'category_endpoint' => '/categories',
                    'product_endpoint' => '/products',
                    'search_endpoint' => '/search',
                    'currency' => 'SAR'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Tamimi',
                'slug' => 'tamimi',
                'api_url' => 'https://api.tamimi.com',
                'api_headers' => json_encode([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer {token}'
                ]),
                'api_config' => json_encode([
                    'category_endpoint' => '/categories',
                    'product_endpoint' => '/products',
                    'search_endpoint' => '/search',
                    'currency' => 'SAR'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Danube',
                'slug' => 'danube',
                'api_url' => 'https://api.danube.com',
                'api_headers' => json_encode([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer {token}'
                ]),
                'api_config' => json_encode([
                    'category_endpoint' => '/categories',
                    'product_endpoint' => '/products',
                    'search_endpoint' => '/search',
                    'currency' => 'SAR'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Lulu',
                'slug' => 'lulu',
                'api_url' => 'https://api.lulu.com',
                'api_headers' => json_encode([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer {token}'
                ]),
                'api_config' => json_encode([
                    'category_endpoint' => '/categories',
                    'product_endpoint' => '/products',
                    'search_endpoint' => '/search',
                    'currency' => 'SAR'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Othaim',
                'slug' => 'othaim',
                'api_url' => 'https://api.othaim.com',
                'api_headers' => json_encode([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer {token}'
                ]),
                'api_config' => json_encode([
                    'category_endpoint' => '/categories',
                    'product_endpoint' => '/products',
                    'search_endpoint' => '/search',
                    'currency' => 'SAR'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('site_stores');
    }
};
