<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Store;
use App\Models\StoreGroup;
use Illuminate\Support\Str;

class GroupStoresByBrand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stores:group-by-brand 
                            {--dry-run : Show what would be grouped without actually doing it}
                            {--force : Force grouping even if stores already have groups}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Group stores with same name and vendor into store groups (for multi-location brands)';

    /**
     * Execute the console command.
     * aziz: Groups stores by name + vendor_id so customers see ONE entry 🔥
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        $this->info('🔍 Finding stores to group...');

        // aziz: Find stores with same name and vendor_id (potential groups) 🔥
        $storesToGroup = Store::select('name', 'vendor_id', 'module_id')
            ->whereNotNull('vendor_id')
            ->groupBy('name', 'vendor_id', 'module_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($storesToGroup->isEmpty()) {
            $this->info('✅ No stores found that need grouping (all stores are unique)');
            return 0;
        }

        $this->info("📊 Found {$storesToGroup->count()} potential store groups");

        $grouped = 0;
        $skipped = 0;

        foreach ($storesToGroup as $groupInfo) {
            $stores = Store::where('name', $groupInfo->name)
                ->where('vendor_id', $groupInfo->vendor_id)
                ->where('module_id', $groupInfo->module_id)
                ->get();

            if ($stores->count() < 2) {
                continue;
            }

            // aziz: Check if stores already have a group (unless force) 💀
            if (!$force) {
                $hasGroup = $stores->whereNotNull('store_group_id')->isNotEmpty();
                if ($hasGroup) {
                    $this->warn("⚠️  Stores with name '{$groupInfo->name}' already have groups - skipping (use --force to override)");
                    $skipped++;
                    continue;
                }
            }

            if ($dryRun) {
                $this->line("📦 Would group {$stores->count()} stores: {$groupInfo->name}");
                foreach ($stores as $store) {
                    $this->line("   - Store ID {$store->id}: {$store->name} (Zone: {$store->zone_id})");
                }
                $grouped++;
                continue;
            }

            // aziz: Create or find store group 🔥
            $storeGroup = StoreGroup::firstOrCreate(
                [
                    'name' => $groupInfo->name,
                    'vendor_id' => $groupInfo->vendor_id,
                    'module_id' => $groupInfo->module_id,
                ],
                [
                    'slug' => Str::slug($groupInfo->name),
                    'status' => 1,
                ]
            );

            // aziz: Assign all stores to this group 💀
            foreach ($stores as $store) {
                $store->store_group_id = $storeGroup->id;
                $store->save();
            }

            $this->info("✅ Grouped {$stores->count()} stores: {$groupInfo->name} (Group ID: {$storeGroup->id})");
            $grouped++;
        }

        $this->newLine();
        $this->info("📊 Summary:");
        $this->info("   ✅ Grouped: {$grouped}");
        if ($skipped > 0) {
            $this->warn("   ⚠️  Skipped: {$skipped}");
        }

        if ($dryRun) {
            $this->warn("\n⚠️  This was a DRY RUN - no changes were made");
            $this->info("   Run without --dry-run to actually group stores");
        }

        return 0;
    }
}
