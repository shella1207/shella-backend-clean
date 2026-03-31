<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Cleanup Incorrect Cuisines Command
 * 
 * aziz: Fixes the mess where menu categories were saved as cuisines 🔥
 * 
 * This command:
 * 1. Identifies menu categories that were incorrectly saved as cuisines (long cat_site_id)
 * 2. Deletes category_store links for incorrect categories
 * 3. Deletes translations for incorrect categories
 * 4. Deletes the incorrect categories themselves
 * 
 * Usage:
 *   php artisan cuisines:cleanup --dry-run    # Preview what will be deleted
 *   php artisan cuisines:cleanup              # Actually delete incorrect cuisines
 * 
 * @author Aziz (24 years old) - fixing the chaos 🔥
 */
class CleanupIncorrectCuisines extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cuisines:cleanup 
                            {--dry-run : Preview what will be deleted without actually deleting}
                            {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cleanup menu categories that were incorrectly saved as cuisines';

    /**
     * Official Hungerstation cuisine IDs (short IDs, 1-3 digits)
     */
    private array $officialCuisineIds = [
        '37', '36', '42', '38', '45', '57', '128', '130', '129', '41', '44', '39', 
        '54', '142', '40', '132', '55', '92', '56', '155', '46', '47', '48', '49', 
        '50', '51', '52', '53', '58', '59', '60', '61', '62', '63', '64', '65', 
        '66', '67', '68', '69', '70', '71', '72', '73', '74', '75', '76', '77', 
        '78', '79', '80', '81', '82', '83', '84', '85', '86', '87', '88', '89', 
        '90', '91', '93', '94', '95', '96', '97', '98', '99', '100', '101', '102', 
        '103', '104', '105', '106', '107', '108', '109', '110', '111', '112', '113', 
        '114', '115', '116', '117', '118', '119', '120', '121', '122', '123', '124', 
        '125', '126', '127', '131', '133', '134', '135', '136', '137', '138', '139', 
        '140', '141', '143', '144', '145', '146', '147', '148', '149', '150', '151', 
        '152', '153', '154', '156', '157', '158', '159', '160', '161', '162', '163', 
        '164', '165', '166', '167', '168', '169', '170', '171', '172', '173', '174', 
        '175', '176', '177', '178', '179', '180', '181', '182', '183', '184', '185', 
        '186', '187', '188', '189', '190', '191', '192', '193', '194', '195', '196', 
        '197', '198', '199', '202'
    ];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $moduleId = 6; // Food module

        $this->info('🧹 Starting Cuisines Cleanup...');
        if ($dryRun) {
            $this->warn('🔍 DRY RUN MODE - No changes will be made');
        }
        $this->newLine();

        // aziz: Find incorrect cuisines (menu categories saved as cuisines) 🔥
        // Criteria: 
        // 1. Long cat_site_id (>3 digits) = menu category, not cuisine
        // 2. Not in official cuisine IDs list
        // 3. No items linked (if it had items, it's a menu category)
        
        // aziz: Find incorrect cuisines - menu categories saved as cuisines 🔥
        $incorrectCategories = Category::where('module_id', $moduleId)
            ->where(function ($query) {
                // Long cat_site_id (>3 digits) = menu category, not cuisine
                $query->whereRaw('LENGTH(cat_site_id) > 3')
                    // OR not in official cuisine IDs
                    ->orWhere(function ($q) {
                        $q->whereNotNull('cat_site_id')
                          ->whereNotIn('cat_site_id', $this->officialCuisineIds);
                    })
                    // OR NULL cat_site_id (invalid)
                    ->orWhereNull('cat_site_id');
            })
            // aziz: Check if category has items - if it has items, it's a menu category (keep it) 🔥
            ->whereRaw('NOT EXISTS (SELECT 1 FROM items WHERE items.category_id = categories.id)')
            ->get();

        $totalIncorrect = $incorrectCategories->count();
        
        $this->info("📊 Found {$totalIncorrect} incorrect categories to cleanup");
        $this->newLine();

        if ($totalIncorrect === 0) {
            $this->info('✅ No incorrect cuisines found! Database is clean.');
            return 0;
        }

        // Show preview
        $this->info('📋 Incorrect Categories (first 20):');
        $preview = $incorrectCategories->take(20)->map(function ($cat) {
            return [
                'ID' => $cat->id,
                'Name' => $cat->name,
                'cat_site_id' => $cat->cat_site_id ?? 'NULL',
                'Length' => $cat->cat_site_id ? strlen($cat->cat_site_id) : 0,
            ];
        });
        $this->table(['ID', 'Name', 'cat_site_id', 'Length'], $preview->toArray());
        
        if ($totalIncorrect > 20) {
            $this->info("... and " . ($totalIncorrect - 20) . " more");
        }

        $this->newLine();

        if ($dryRun) {
            $this->warn('🔍 DRY RUN: Would delete ' . $totalIncorrect . ' incorrect categories');
            $this->info('Run without --dry-run to actually delete them');
            return 0;
        }

        // Confirm deletion (unless --force flag)
        if (!$this->option('force')) {
            if (!$this->confirm("⚠️  Are you sure you want to delete {$totalIncorrect} incorrect categories?", false)) {
                $this->info('❌ Cleanup cancelled');
                return 0;
            }
        }

        $this->newLine();
        $this->info('🗑️  Starting cleanup...');

        $deleted = DB::transaction(function () use ($incorrectCategories) {
            $deletedCount = 0;

            foreach ($incorrectCategories as $category) {
                try {
                    // aziz: Step 1: Delete category_store links 🔥
                    DB::table('category_store')
                        ->where('category_id', $category->id)
                        ->delete();

                    // aziz: Step 2: Delete translations 🔥
                    Translation::where('translationable_type', 'App\Models\Category')
                        ->where('translationable_id', $category->id)
                        ->delete();

                    // aziz: Step 3: Delete the category itself 🔥
                    $category->delete();
                    $deletedCount++;

                    if ($deletedCount % 50 == 0) {
                        $this->line("  Deleted {$deletedCount}/{$incorrectCategories->count()} categories...");
                    }
                } catch (\Exception $e) {
                    Log::error("Error deleting category {$category->id}: " . $e->getMessage());
                    $this->warn("  ⚠️  Failed to delete category {$category->id}: {$e->getMessage()}");
                }
            }

            return $deletedCount;
        });

        $this->newLine();
        $this->info("✅ Cleanup complete! Deleted {$deleted} incorrect categories");

        // Show remaining cuisines count
        $remainingCuisines = Category::where('module_id', $moduleId)
            ->whereIn('cat_site_id', $this->officialCuisineIds)
            ->count();

        $this->newLine();
        $this->info("📊 Remaining official cuisines: {$remainingCuisines}");
        $this->info('💡 Next step: Run `php artisan cuisines:sync` to sync proper cuisines from API');

        return 0;
    }
}
