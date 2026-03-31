<?php

namespace App\Services;

use App\Console\Commands\FetchCarrefourCategories;
use App\Console\Commands\FetchCarrefourProducts;
use App\Console\Commands\FetchPandaCategories;
use App\Console\Commands\FetchPandaProducts;
use App\Console\Commands\FetchTamimiCategories;
use App\Console\Commands\FetchTamimiProducts;
use Illuminate\Support\Facades\Log;

class FetchAllStoresService
{

    private array $fetchCommands = [
        'carrefour' => [
            'categories' => FetchCarrefourCategories::class,
            'products' => FetchCarrefourProducts::class
        ],
        'panda' => [
            'categories' => FetchPandaCategories::class,
            'products' => FetchPandaProducts::class
        ],
        'tamimi' => [
            'categories' => FetchTamimiCategories::class,
            'products' => FetchTamimiProducts::class
        ],
    ];


    public function fetchAll(): void
    {
        foreach ($this->fetchCommands as $store => $commands) {
            try {
                $this->fetchStoreData($store, $commands);
            } catch (\Exception $e) {
                Log::error("Error fetching data for store {$store}: " . $e->getMessage());
            }
        }
    }


    private function fetchStoreData(string $store, array $commands): void
    {
        Log::info("Starting data fetch for store: {$store}");

        // جلب التصنيفات
        if (isset($commands['categories'])) {
            $this->executeCommand($commands['categories']);
        }

        // جلب المنتجات
        if (isset($commands['products'])) {
            $this->executeCommand($commands['products']);
        }

        Log::info("Completed data fetch for store: {$store}");
    }


    private function executeCommand(string $commandClass): void
    {
        try {
            $command = app($commandClass);
            $command->handle();
        } catch (\Exception $e) {
            Log::error("Error executing command {$commandClass}: " . $e->getMessage());
            throw $e;
        }
    }


    public function fetchStore(string $store): void
    {
        if (!isset($this->fetchCommands[$store])) {
            throw new \InvalidArgumentException("Store {$store} not found");
        }

        $this->fetchStoreData($store, $this->fetchCommands[$store]);
    }


    public function fetchAllCategories(): void
    {
        foreach ($this->fetchCommands as $store => $commands) {
            if (isset($commands['categories'])) {
                try {
                    $this->executeCommand($commands['categories']);
                } catch (\Exception $e) {
                    Log::error("Error fetching categories for store {$store}: " . $e->getMessage());
                }
            }
        }
    }


    public function fetchAllProducts(): void
    {
        foreach ($this->fetchCommands as $store => $commands) {
            if (isset($commands['products'])) {
                try {
                    $this->executeCommand($commands['products']);
                } catch (\Exception $e) {
                    Log::error("Error fetching products for store {$store}: " . $e->getMessage());
                }
            }
        }
    }
} 