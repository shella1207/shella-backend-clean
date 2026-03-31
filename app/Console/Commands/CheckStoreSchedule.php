<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Models\StoreSchedule;
use App\Services\CuisineSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Check and fix store schedule
 * 
 * aziz: Diagnostic script to check why store 219 schedule is showing as closed 🔥
 * This script will:
 * 1. Check current schedule in database
 * 2. Fetch schedule from API
 * 3. Show comparison
 * 4. Optionally fix it (set 24 hours for all days)
 * 
 * @author Aziz (24 years old) - debugging like a boss 🔥
 */
class CheckStoreSchedule extends Command
{
    protected $signature = 'store:check-schedule 
                            {store_id : The store ID to check}
                            {--fix : Fix the schedule if it\'s wrong (set 24 hours for all days)}
                            {--api : Fetch schedule from API and show comparison}';

    protected $description = 'Check and optionally fix store schedule (especially for 24-hour stores)';

    public function handle()
    {
        $storeId = $this->argument('store_id');
        $shouldFix = $this->option('fix');
        $checkApi = $this->option('api');

        $this->info("🔍 Checking schedule for store ID: {$storeId}");
        $this->newLine();

        // Check if store exists
        $store = Store::find($storeId);
        if (!$store) {
            $this->error("❌ Store with ID {$storeId} not found!");
            return 1;
        }

        $externalId = $store->external_store_id ?: 'N/A';
        $this->info("📦 Store: {$store->name} (External ID: {$externalId})");
        $this->newLine();

        // Check current schedule in database
        $this->info("📊 CURRENT SCHEDULE IN DATABASE:");
        $this->line(str_repeat('━', 80));
        
        $schedules = StoreSchedule::where('store_id', $storeId)
            ->orderBy('day')
            ->get();

        $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        
        if ($schedules->isEmpty()) {
            $this->warn("⚠️  NO SCHEDULE ENTRIES FOUND! Store appears CLOSED.");
        } else {
            $this->table(
                ['Day', 'Opening Time', 'Closing Time', 'Status'],
                $schedules->map(function ($schedule) use ($dayNames) {
                    $opening = $schedule->opening_time ?? 'NULL';
                    $closing = $schedule->closing_time ?? 'NULL';
                    $is24h = ($opening === '00:00:00' && $closing === '23:59:59') || 
                             ($opening === '00:00:00' && $closing === null);
                    $status = $is24h ? '✅ 24H' : ($opening && $closing ? '✅ Open' : '❌ Closed');
                    return [
                        $dayNames[$schedule->day] ?? "Day {$schedule->day}",
                        $opening,
                        $closing,
                        $status
                    ];
                })->toArray()
            );
        }

        $this->newLine();

        // Check API if requested
        if ($checkApi && $store->external_store_id) {
            $this->info("🌐 FETCHING SCHEDULE FROM API:");
            $this->line(str_repeat('━', 80));
            
            try {
                $syncService = new CuisineSyncService();
                $storeData = $syncService->fetchStoreCompleteData($store->external_store_id);
                
                if ($storeData && isset($storeData['schedule'])) {
                    $apiSchedule = $storeData['schedule'];
                    
                    if (empty($apiSchedule)) {
                        $this->info("✅ API returns EMPTY schedule array - Store should be 24/7");
                    } else {
                        $this->info("📋 API Schedule:");
                        $this->table(
                            ['Day', 'Opening Time', 'Closing Time'],
                            array_map(function ($item) use ($dayNames) {
                                return [
                                    $dayNames[$item['day']] ?? "Day {$item['day']}",
                                    $item['opening_time'] ?? 'NULL',
                                    $item['closing_time'] ?? 'NULL'
                                ];
                            }, $apiSchedule)
                        );
                    }
                } else {
                    $this->warn("⚠️  No schedule data in API response");
                }
            } catch (\Exception $e) {
                $this->error("❌ Error fetching from API: " . $e->getMessage());
            }
            
            $this->newLine();
        }

        // Fix schedule if requested
        if ($shouldFix) {
            $this->info("🔧 FIXING SCHEDULE (Setting 24 hours for all days)...");
            
            if (!$this->confirm("Are you sure you want to set 24-hour schedule for all days?")) {
                $this->info("Cancelled.");
                return 0;
            }

            try {
                DB::beginTransaction();
                
                // Delete existing schedules
                StoreSchedule::where('store_id', $storeId)->delete();
                
                // Insert 24-hour schedule for all days
                $days = [0, 1, 2, 3, 4, 5, 6];
                $scheduleData = [];
                
                foreach ($days as $day) {
                    $scheduleData[] = [
                        'store_id' => $storeId,
                        'day' => $day,
                        'opening_time' => '00:00:00',
                        'closing_time' => '23:59:59',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                
                StoreSchedule::insert($scheduleData);
                
                DB::commit();
                
                $this->info("✅ Schedule fixed! Store is now set to 24 hours for all days.");
                
                // Show updated schedule
                $this->newLine();
                $this->info("📊 UPDATED SCHEDULE:");
                $updatedSchedules = StoreSchedule::where('store_id', $storeId)
                    ->orderBy('day')
                    ->get();
                
                $this->table(
                    ['Day', 'Opening Time', 'Closing Time'],
                    $updatedSchedules->map(function ($schedule) use ($dayNames) {
                        return [
                            $dayNames[$schedule->day] ?? "Day {$schedule->day}",
                            $schedule->opening_time,
                            $schedule->closing_time
                        ];
                    })->toArray()
                );
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("❌ Error fixing schedule: " . $e->getMessage());
                return 1;
            }
        } else {
            $this->info("💡 Tip: Use --fix flag to automatically set 24-hour schedule for all days");
            $this->info("💡 Tip: Use --api flag to compare with API data");
        }

        return 0;
    }
}

