<?php

namespace App\Console\Commands;

use App\Services\CategorySimilarityService;
use Illuminate\Console\Command;

class ProcessCategorySimilarity extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'category:map {site_id} {external_category_id} {external_category_name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';
    protected $similarityService;
    public function __construct(CategorySimilarityService $similarityService)
    {
        parent::__construct();
        $this->similarityService = $similarityService;
    }


    /**
     * Execute the console command.
     */
    public function handle()
    {
        $siteId = $this->argument('site_id');
        $externalCategoryId = $this->argument('external_category_id');
        $externalCategoryName = $this->argument('external_category_name');

        $this->info("Processing category: $externalCategoryName");

        try {
            $mapping = $this->similarityService->processCategory(
                (int) $siteId,
                $externalCategoryId,
                $externalCategoryName
            );

            $this->info("Mapping created successfully:");
            $this->line("Mapped to internal category ID: {$mapping->category_id}");
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }
    }
}
