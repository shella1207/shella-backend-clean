<?php

namespace App\Console\Commands;

use App\Models\PortalLogistice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Cleanup Unsigned Contracts
 * 
 * Aziz: Delete contracts that don't have a signed_contract_path - unsigned contracts are invalid 🗑️
 * This ensures data integrity and prevents orphaned contract records
 * 
 * @author Aziz
 */
class CleanupUnsignedContracts extends Command
{
    protected $signature = 'portal-logistics:cleanup-unsigned-contracts 
                            {--dry-run : Show what would be deleted without actually deleting}';

    protected $description = 'Delete contracts that don\'t have a signed_contract_path (unsigned contracts)';

    public function handle()
    {
        $this->info('🔍 Checking for unsigned contracts...');

        // Find all contracts (contract_type is NOT NULL) without signed_contract_path
        $unsignedContracts = PortalLogistice::whereNotNull('contract_type')
            ->whereNull('signed_contract_path')
            ->get();

        if ($unsignedContracts->isEmpty()) {
            $this->info('✅ No unsigned contracts found. All contracts are properly signed.');
            return 0;
        }

        $count = $unsignedContracts->count();
        $this->warn("⚠️  Found {$count} unsigned contract(s):");

        // Display contracts that will be deleted
        foreach ($unsignedContracts as $contract) {
            $this->line("  - Contract ID: {$contract->id}");
            $this->line("    Type: {$contract->contract_type}");
            $this->line("    National ID: {$contract->national_id}");
            $this->line("    Amount: {$contract->amount}");
            $this->line("    Created: {$contract->created_at}");
            $this->line("    Status: " . ($contract->status === null ? 'Pending' : ($contract->status == 1 ? 'Approved' : 'Denied')));
            
            // Check for linked contracts
            if ($contract->linked_rental_contract_id) {
                $this->warn("    ⚠️  Linked to Rental Contract ID: {$contract->linked_rental_contract_id}");
            }
            if ($contract->linked_selling_contract_id) {
                $this->warn("    ⚠️  Linked to Selling Contract ID: {$contract->linked_selling_contract_id}");
            }
            $this->line('');
        }

        if ($this->option('dry-run')) {
            $this->info('🔍 DRY RUN: No contracts were deleted. Use without --dry-run to actually delete.');
            return 0;
        }

        // Ask for confirmation
        if (!$this->confirm("Do you want to delete these {$count} unsigned contract(s)?", true)) {
            $this->info('❌ Cleanup cancelled.');
            return 0;
        }

        // Delete unsigned contracts
        $deleted = 0;
        foreach ($unsignedContracts as $contract) {
            try {
                // Unlink any linked contracts first
                if ($contract->linked_rental_contract_id) {
                    $linkedRental = PortalLogistice::find($contract->linked_rental_contract_id);
                    if ($linkedRental) {
                        $linkedRental->update(['linked_selling_contract_id' => null]);
                        $this->line("  Unlinked rental contract {$contract->linked_rental_contract_id}");
                    }
                }
                
                if ($contract->linked_selling_contract_id) {
                    $linkedSelling = PortalLogistice::find($contract->linked_selling_contract_id);
                    if ($linkedSelling) {
                        $linkedSelling->update(['linked_rental_contract_id' => null]);
                        $this->line("  Unlinked selling contract {$contract->linked_selling_contract_id}");
                    }
                }

                // Delete the contract
                $contract->delete();
                $deleted++;

                Log::info('Deleted unsigned contract', [
                    'contract_id' => $contract->id,
                    'national_id' => $contract->national_id,
                    'contract_type' => $contract->contract_type,
                ]);
            } catch (\Exception $e) {
                $this->error("  ❌ Failed to delete contract {$contract->id}: {$e->getMessage()}");
                Log::error('Failed to delete unsigned contract', [
                    'contract_id' => $contract->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("✅ Successfully deleted {$deleted} unsigned contract(s).");
        return 0;
    }
}

