<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Item;
use App\Models\Offer;
use Illuminate\Support\Facades\DB;

class AssignItemsToOffers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'offers:assign-items {--clean : Clean existing assignments first}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign items to correct offers based on their discount ranges';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting item assignment to offers based on discount ranges...');

        // Clean existing assignments if requested
        if ($this->option('clean')) {
            $this->info('Cleaning existing item-offer assignments...');
            DB::table('item_offer')->truncate();
            $this->info('Existing assignments cleared.');
        }

        // Get all items with discounts
        $items = Item::where('discount', '>', 0)
                    ->whereNotNull('discount')
                    ->where('status', 1)
                    ->get();

        $this->info("Found {$items->count()} items with discounts");

        $assignedCount = 0;
        $skippedCount = 0;

        foreach ($items as $item) {
            // Find the correct offer for this item's discount
            $offer = Offer::findOfferForDiscount($item->discount);

            if ($offer) {
                // Check if item is already assigned to this offer
                $existingAssignment = DB::table('item_offer')
                    ->where('item_id', $item->id)
                    ->where('offer_id', $offer->id)
                    ->exists();

                if (!$existingAssignment) {
                    // Assign item to the correct offer
                    DB::table('item_offer')->insert([
                        'item_id' => $item->id,
                        'offer_id' => $offer->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $assignedCount++;
                    $this->line("Assigned item {$item->id} (discount: {$item->discount}%) to offer {$offer->id} ({$offer->name})");
                } else {
                    $skippedCount++;
                }
            } else {
                $this->warn("No offer found for item {$item->id} with discount {$item->discount}%");
                $skippedCount++;
            }
        }

        $this->info("Assignment completed!");
        $this->info("Items assigned: {$assignedCount}");
        $this->info("Items skipped: {$skippedCount}");

        // Show summary by offer
        $this->info("\nSummary by offer:");
        $offers = Offer::withCount('items')->get();
        foreach ($offers as $offer) {
            $this->line("Offer {$offer->id} ({$offer->name}): {$offer->items_count} items (range: {$offer->discount_min}% - {$offer->discount_max}%)");
        }

        return Command::SUCCESS;
    }
}
