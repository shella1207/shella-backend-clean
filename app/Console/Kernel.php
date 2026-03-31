<?php

namespace App\Console;

use App\Console\Commands\GenerateSupervisorConfig;
use App\Console\Commands\Phase4Verify;
use App\Console\Commands\Phase3Verify;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        GenerateSupervisorConfig::class,
        Phase4Verify::class,
        Phase3Verify::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('fetch:tamimi-products')->daily(); // يتم تشغيله يوميًا
        // $schedule->command('fetch:carrefour-categories')->daily(); // يتم تشغيله يوميًا
        
        // Panda Products - Once daily at 02:00 AM (low traffic time)
        $schedule->command('fetch:panda-products')
            ->dailyAt('02:00') // 2.00 AM daily
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
            
        // Carrefour Products - Once daily at 04:00 AM (after Panda completes)
        $schedule->command('fetch:carrefour-products')
            ->dailyAt('04:00') // 4.00 AM daily (2 hours after Panda)
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
            
        // $schedule->command('fetch:panda-categories')->daily(); // يتم تشغيله يوميًا
        // $schedule->command('fetch:panda-products')->daily(); // يتم تشغيله يوميًا
        // $schedule->command('wallets:lock-unpaid')->everyMinute();

        // ========================================
        // PERFORMANCE MONITORING & QUEUE MANAGEMENT
        // ========================================
        
        // Daily performance report at 6:00 AM
        $schedule->command('app:performance-dashboard --export')
            ->daily()
            ->at('06:00')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Hourly performance check
        $schedule->command('app:performance-dashboard')
            ->hourly()
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Cache warming every 4 hours
        $schedule->command('app:cache-warm')
            ->everyFourHours()
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Database connection pool cleanup every 2 hours
        $schedule->command('app:cleanup-connections')
            ->everyTwoHours()
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();

        // ========================================
        // ANALYTICS SCHEDULING
        // ========================================
        
        // Nightly analytics backfill at 02:00 AM
        $schedule->call(function () {
            \App\Jobs\RecomputeUserAnalyticsJob::dispatch(1); // Backfill for active users
        })->dailyAt('02:00')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Process analytics queue every 10 minutes
        $schedule->command('queue:work --queue=analytics --stop-when-empty')
            ->everyTenMinutes()
            ->withoutOverlapping()
            ->onOneServer();
        
        // Queue monitoring every 15 minutes
        $schedule->command('app:monitor-queues')
            ->everyFifteenMinutes()
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Failed jobs cleanup daily at 2:00 AM
        $schedule->command('queue:flush')
            ->daily()
            ->at('02:00')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Log cleanup weekly on Sunday at 3:00 AM
        $schedule->command('app:cleanup-logs')
            ->weekly()
            ->sundays()
            ->at('03:00')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Memory optimization every 6 hours
        $schedule->command('app:optimize-memory')
            ->everySixHours()
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
            
        // Security performance optimization daily at 4:00 AM
        $schedule->command('app:optimize-security-performance')
            ->daily()
            ->at('04:00')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
            
        // Security performance optimization every 12 hours
        $schedule->command('app:optimize-security-performance --cache-only')
            ->twiceDaily(6, 18) // 6 AM and 6 PM
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
            
        // App timing optimization every 8 hours
        $schedule->command('app:optimize-timing')
            ->cron('0 */8 * * *') // Every 8 hours
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
            
        // ========================================
        // REDIS MONITORING & OPTIMIZATION
        // ========================================
        
        // Redis health check every 5 minutes
        $schedule->command('redis:health-check')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Redis optimization every 2 hours
        $schedule->command('redis:optimize')
            ->everyTwoHours()
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // Redis cleanup every 6 hours
        $schedule->command('redis:health-check --cleanup')
            ->everySixHours()
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
        
        // ========================================
        // PORTAL LOGISTICS - OVERDUE RECEIPTS
        // ========================================
        
        // Check for overdue receipts daily at 9 AM (Riyadh time)
        $schedule->command('portal:check-overdue-receipts')
            ->dailyAt('09:00')
            ->timezone('Asia/Riyadh')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
            
        // ========================================
        // GHOST IN THE MACHINE: CACHE PRE-RENDERING
        // ========================================
        
        // Pre-warm cache every 24 hours (before 48-hour TTL expires)
        // Runs at 2 AM server time (low traffic period)
        $schedule->job(new \App\Jobs\PreRenderAllHomeUnifiedJob())
            ->dailyAt('02:00')
            ->onQueue('cache-warm')
            ->withoutOverlapping()
            ->onOneServer()
            ->runInBackground();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
