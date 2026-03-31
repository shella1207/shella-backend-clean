<?php

namespace App\Console\Commands\Stores;

use App\Services\ProductComparisonService;
use Illuminate\Console\Command;

class HandleDuplicateProducts extends Command
{
    protected $signature = 'products:handle-duplicates';
    protected $description = 'Handle duplicate products by hiding lower priced items';

    public function handle(ProductComparisonService $service)
    {
        $this->info('Starting duplicate products handling...');


        $beforeCount = $service->getDuplicateProductsCount();
        $this->info("Found {$beforeCount} duplicate product groups");


        $service->handleDuplicateProducts();


        $afterCount = $service->getDuplicateProductsCount();
        $this->info("Remaining duplicate product groups: {$afterCount}");

        $this->info('Duplicate products handling completed successfully!');
    }
}
