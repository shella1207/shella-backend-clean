<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Store;
use App\Models\StoreGroup;
use App\Models\Translation;
use Illuminate\Support\Facades\DB;

class FixStoreGroupNames extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stores:fix-group-names 
                            {--dry-run : Show what would be fixed without actually doing it}
                            {--group-id= : Fix specific group ID only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix name inconsistencies in store groups - standardize Arabic and English names';

    /**
     * Execute the console command.
     * aziz: Standardizes names within each store group 🔥
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $groupId = $this->option('group-id');

        $this->info('🔍 Finding store groups with name mismatches...');

        $query = StoreGroup::with('stores');
        if ($groupId) {
            $query->where('id', $groupId);
        }

        $groups = $query->get();
        $fixed = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($groups as $group) {
            $stores = $group->stores;
            if ($stores->count() < 2) {
                continue;
            }

            // aziz: Find master store (one with most items, or first if tie) 🔥
            $storesWithCounts = $stores->map(function($store) {
                return [
                    'store' => $store,
                    'items_count' => \App\Models\Item::where('store_id', $store->id)->count()
                ];
            })->sortByDesc(function($item) {
                return $item['items_count'];
            });
            
            $masterStore = $storesWithCounts->first()['store'];
            $masterItemsCount = $storesWithCounts->first()['items_count'];

            if (!$masterStore) {
                continue;
            }

            // aziz: Collect all names from all stores in group 🔥
            // aziz: We need to find the BEST Arabic and English names from the group 💀
            $allNamesAr = [];
            $allNamesEn = [];
            $storeNames = [];
            
            foreach ($stores as $store) {
                $storeNames[] = $store->name;
                
                // aziz: Get Arabic translation (or store name if it's Arabic) 🔥
                $nameAr = $this->getTranslation($store->id, 'ar', 'name');
                if (!$nameAr && preg_match('/[\x{0600}-\x{06FF}]/u', $store->name)) {
                    $nameAr = $store->name;
                }
                if ($nameAr && preg_match('/[\x{0600}-\x{06FF}]/u', $nameAr)) {
                    $allNamesAr[] = $nameAr;
                }
                
                // aziz: Get English translation (or store name if it's English) 💀
                $nameEn = $this->getTranslation($store->id, 'en', 'name');
                if (!$nameEn && !preg_match('/[\x{0600}-\x{06FF}]/u', $store->name)) {
                    $nameEn = $store->name;
                }
                if ($nameEn && !preg_match('/[\x{0600}-\x{06FF}]/u', $nameEn)) {
                    $allNamesEn[] = $nameEn;
                }
            }
            
            // aziz: Find best Arabic name - prefer from master store (has items), or most common 🔥
            $masterNameAr = null;
            if (!empty($allNamesAr)) {
                // aziz: First try master store's Arabic name 💀
                $masterAr = $this->getTranslation($masterStore->id, 'ar', 'name');
                if ($masterAr && preg_match('/[\x{0600}-\x{06FF}]/u', $masterAr)) {
                    $masterNameAr = $masterAr;
                } elseif (preg_match('/[\x{0600}-\x{06FF}]/u', $masterStore->name)) {
                    $masterNameAr = $masterStore->name;
                } else {
                    // aziz: Use most common Arabic name from group 🔥
                    $nameArCounts = array_count_values($allNamesAr);
                    $masterNameAr = array_search(max($nameArCounts), $nameArCounts);
                }
            } elseif (preg_match('/[\x{0600}-\x{06FF}]/u', $masterStore->name)) {
                // aziz: Fallback to master store name if it's Arabic 💀
                $masterNameAr = $masterStore->name;
            }
            
            // aziz: Find best English name - prefer from any store with English name 🔥
            $masterNameEn = null;
            if (!empty($allNamesEn)) {
                // aziz: Use most common English name from group 💀
                $nameEnCounts = array_count_values($allNamesEn);
                $masterNameEn = array_search(max($nameEnCounts), $nameEnCounts);
            } elseif (!preg_match('/[\x{0600}-\x{06FF}]/u', $masterStore->name)) {
                // aziz: Fallback to master store name if it's English 🔥
                $masterNameEn = $masterStore->name;
            }
            
            // aziz: If we have Arabic but no English, try to find English from other stores 💀
            if ($masterNameAr && !$masterNameEn) {
                foreach ($stores as $store) {
                    if ($store->id != $masterStore->id && !preg_match('/[\x{0600}-\x{06FF}]/u', $store->name)) {
                        $masterNameEn = $store->name;
                        break;
                    }
                }
            }
            
            // aziz: Final fallbacks 💀
            // aziz: Don't override Arabic if we found it, only fallback if truly missing 🔥
            if (!$masterNameAr || !preg_match('/[\x{0600}-\x{06FF}]/u', $masterNameAr)) {
                // aziz: Check if master store name is Arabic 💀
                if (preg_match('/[\x{0600}-\x{06FF}]/u', $masterStore->name)) {
                    $masterNameAr = $masterStore->name;
                } elseif (!$masterNameAr) {
                    $masterNameAr = $masterStore->name;
                }
            }
            if (!$masterNameEn) {
                $masterNameEn = $masterStore->name;
            }
            
            // aziz: Use Arabic name as base name (preferred) 🔥
            // aziz: Always prefer Arabic if we have it, otherwise use English 💀
            if ($masterNameAr && preg_match('/[\x{0600}-\x{06FF}]/u', $masterNameAr)) {
                $masterName = $masterNameAr;
            } elseif ($masterNameEn) {
                $masterName = $masterNameEn;
            } else {
                $masterName = $masterStore->name;
            }

            // aziz: Check if all stores have same names 🔍
            $needsFix = false;
            $storeIssues = [];

            foreach ($stores as $store) {
                $storeName = $store->name;
                $storeNameAr = $this->getTranslation($store->id, 'ar', 'name') ?? $storeName;
                $storeNameEn = $this->getTranslation($store->id, 'en', 'name') ?? $storeName;

                if ($storeName !== $masterName || 
                    $storeNameAr !== $masterNameAr || 
                    $storeNameEn !== $masterNameEn) {
                    $needsFix = true;
                    $storeIssues[] = [
                        'id' => $store->id,
                        'current_name' => $storeName,
                        'current_ar' => $storeNameAr,
                        'current_en' => $storeNameEn,
                        'items' => \App\Models\Item::where('store_id', $store->id)->count()
                    ];
                }
            }

            if (!$needsFix) {
                continue;
            }

            if ($dryRun) {
                $this->line("📦 Group ID {$group->id}: {$group->name}");
                $this->line("   Master Store: ID {$masterStore->id} ({$masterName}) - {$masterItemsCount} items");
                $this->line("   Master AR: {$masterNameAr}");
                $this->line("   Master EN: {$masterNameEn}");
                foreach ($storeIssues as $issue) {
                    $this->line("   ⚠️  Store {$issue['id']}:");
                    $this->line("      Name: '{$issue['current_name']}' → '{$masterName}'");
                    if ($issue['current_ar'] !== $masterNameAr) {
                        $this->line("      AR: '{$issue['current_ar']}' → '{$masterNameAr}'");
                    }
                    if ($issue['current_en'] !== $masterNameEn) {
                        $this->line("      EN: '{$issue['current_en']}' → '{$masterNameEn}'");
                    }
                }
                $fixed++;
                continue;
            }

            // aziz: Fix all stores in group 🔥
            try {
                DB::beginTransaction();

                foreach ($stores as $store) {
                    // Fix store name - use Arabic as base if available 🔥
                    if ($store->name !== $masterName) {
                        // aziz: Use update() to avoid saving dynamic properties 💀
                        Store::where('id', $store->id)->update(['name' => $masterName]);
                    }

                    // Fix Arabic translation
                    $this->setTranslation($store->id, 'ar', 'name', $masterNameAr);

                    // Fix English translation
                    $this->setTranslation($store->id, 'en', 'name', $masterNameEn);
                }

                // aziz: Update store group name too 💀
                if ($group->name !== $masterName) {
                    $group->name = $masterName;
                    $group->name_ar = $masterNameAr;
                    $group->name_en = $masterNameEn;
                    $group->save();
                }

                DB::commit();

                $this->info("✅ Fixed Group ID {$group->id}: {$group->name} ({$stores->count()} stores)");
                $fixed++;
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("❌ Error fixing Group ID {$group->id}: " . $e->getMessage());
                $errors++;
            }
        }

        $this->newLine();
        $this->info("📊 Summary:");
        $this->info("   ✅ Fixed: {$fixed}");
        if ($skipped > 0) {
            $this->warn("   ⚠️  Skipped: {$skipped}");
        }
        if ($errors > 0) {
            $this->error("   ❌ Errors: {$errors}");
        }

        if ($dryRun) {
            $this->warn("\n⚠️  This was a DRY RUN - no changes were made");
            $this->info("   Run without --dry-run to actually fix names");
        }

        return 0;
    }

    /**
     * aziz: Get translation for store 🔥
     */
    private function getTranslation($storeId, $locale, $key)
    {
        return Translation::where('translationable_type', 'App\Models\Store')
            ->where('translationable_id', $storeId)
            ->where('locale', $locale)
            ->where('key', $key)
            ->value('value');
    }

    /**
     * aziz: Set translation for store (create or update) 🔥
     */
    private function setTranslation($storeId, $locale, $key, $value)
    {
        Translation::updateOrCreate(
            [
                'translationable_type' => 'App\Models\Store',
                'translationable_id' => $storeId,
                'locale' => $locale,
                'key' => $key,
            ],
            [
                'value' => $value,
            ]
        );
    }
}
