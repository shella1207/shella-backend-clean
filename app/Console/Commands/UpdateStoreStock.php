<?php
/**
 * UpdateStoreStock Command
 * 
 * Aziz: Bulk update stock for all items in a specific store 📦
 * This command allows updating stock levels for all items in a store at once
 * Super useful when you need to restock or fix inventory issues quickly 🔥
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Item;
use App\Models\Store;

class UpdateStoreStock extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'store:update-stock {store_id} {stock_value} {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update stock for all items in a specific store';

    /**
     * Execute the console command.
     * 
     * Aziz: Main handler - updates all items in the store to the new stock value 💪
     */
    public function handle()
    {
        $storeId = $this->argument('store_id');
        $stockValue = $this->argument('stock_value');

        // Aziz: Validate that store exists first, no point updating ghost stores 👻
        $store = Store::find($storeId);
        
        if (!$store) {
            $this->error("❌ Store with ID {$storeId} not found!");
            return 1;
        }

        $this->info("🏪 Store found: {$store->name} (ID: {$store->id})");

        // Aziz: Get all items for this store before updating 📊
        $items = Item::where('store_id', $storeId)->get();
        $itemCount = $items->count();

        if ($itemCount === 0) {
            $this->warn("⚠️  No items found for store {$storeId}");
            return 0;
        }

        $this->info("📦 Found {$itemCount} items to update");
        
        // Aziz: Ask for confirmation before mass updating - safety first! 🛡️
        // Unless --force flag is used, then we skip confirmation and YOLO 🚀
        if (!$this->option('force')) {
            if (!$this->confirm("Update all {$itemCount} items to stock level {$stockValue}?")) {
                $this->info("❌ Operation cancelled");
                return 0;
            }
        }

        // Aziz: Update all items at once using query builder - fast and efficient ⚡
        $updated = Item::where('store_id', $storeId)->update(['stock' => $stockValue]);

        $this->info("✅ Successfully updated {$updated} items!");
        $this->info("🎉 All items in '{$store->name}' now have stock: {$stockValue}");

        return 0;
    }
}
