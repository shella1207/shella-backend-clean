<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ContainerSecurityService;
use App\Services\SecurityMonitoringService;

/**
 * InfrastructureHealthMonitor Command
 *
 * Infrastructure health monitoring and container security
 * Implements NASA-level infrastructure monitoring
 */
class InfrastructureHealthMonitor extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'infrastructure:health {--detailed : Show detailed health information} {--history : Show health history} {--updates : Check security updates}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor infrastructure health and container security';

    private ContainerSecurityService $containerService;
    private SecurityMonitoringService $securityService;

    public function __construct(
        ContainerSecurityService $containerService,
        SecurityMonitoringService $securityService
    ) {
        parent::__construct();
        $this->containerService = $containerService;
        $this->securityService = $securityService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('history')) {
            $this->showHealthHistory();
        } elseif ($this->option('updates')) {
            $this->checkSecurityUpdates();
        } else {
            $this->performHealthCheck();
        }
    }

    /**
     * Perform comprehensive health check
     */
    private function performHealthCheck(): void
    {
        $this->info('🏥 Infrastructure Health Check');
        $this->info('=============================');

        $healthStatus = $this->containerService->performHealthCheck();

        // Overall status
        $statusIcon = $this->getStatusIcon($healthStatus['overall_status']);
        $this->info("Overall Status: {$statusIcon} " . strtoupper($healthStatus['overall_status']));

        if ($this->option('detailed')) {
            $this->showDetailedHealth($healthStatus);
        } else {
            $this->showSummaryHealth($healthStatus);
        }

        // Log health check
        $this->securityService->logSecurityEvent('infrastructure_health_check', [
            'overall_status' => $healthStatus['overall_status'],
            'checks_performed' => count($healthStatus['checks'])
        ]);
    }

    /**
     * Show detailed health information
     */
    private function showDetailedHealth(array $healthStatus): void
    {
        $this->info('');
        $this->info('📊 Detailed Health Information:');

        foreach ($healthStatus['checks'] as $checkName => $checkData) {
            $statusIcon = $this->getStatusIcon($checkData['status']);
            $this->line("  {$statusIcon} " . ucfirst($checkName));

            if (isset($checkData['response_time'])) {
                $this->line("    Response Time: " . round($checkData['response_time'] * 1000, 2) . "ms");
            }

            if (isset($checkData['usage_percentage'])) {
                $this->line("    Usage: " . $checkData['usage_percentage'] . "%");
            }

            if (isset($checkData['error'])) {
                $this->line("    Error: " . $checkData['error']);
            }

            if (isset($checkData['checks']) && is_array($checkData['checks'])) {
                foreach ($checkData['checks'] as $subCheckName => $subCheckData) {
                    $subStatusIcon = $this->getStatusIcon($subCheckData['status']);
                    $this->line("    {$subStatusIcon} " . ucfirst($subCheckName) . ": " . $subCheckData['status']);
                }
            }

            $this->line('');
        }
    }

    /**
     * Show summary health information
     */
    private function showSummaryHealth(array $healthStatus): void
    {
        $this->info('');
        $this->info('📋 Health Summary:');

        $healthyCount = 0;
        $warningCount = 0;
        $unhealthyCount = 0;

        foreach ($healthStatus['checks'] as $checkName => $checkData) {
            $statusIcon = $this->getStatusIcon($checkData['status']);
            $this->line("  {$statusIcon} " . ucfirst($checkName) . ": " . ucfirst($checkData['status']));

            switch ($checkData['status']) {
                case 'healthy':
                    $healthyCount++;
                    break;
                case 'warning':
                    $warningCount++;
                    break;
                case 'unhealthy':
                    $unhealthyCount++;
                    break;
            }
        }

        $this->info('');
        $this->info('📈 Statistics:');
        $this->line("  Healthy: {$healthyCount}");
        $this->line("  Warnings: {$warningCount}");
        $this->line("  Unhealthy: {$unhealthyCount}");
        $this->line("  Total: " . count($healthStatus['checks']));
    }

    /**
     * Show health history
     */
    private function showHealthHistory(): void
    {
        $this->info('📜 Health Check History');
        $this->info('======================');

        $history = $this->containerService->getHealthCheckHistory(10);

        if (empty($history)) {
            $this->info('No health check history available');
            return;
        }

        foreach ($history as $entry) {
            $statusIcon = $this->getStatusIcon($entry['status']);
            $timestamp = \Carbon\Carbon::parse($entry['timestamp'])->format('Y-m-d H:i:s');
            $this->line("{$statusIcon} [{$timestamp}] " . strtoupper($entry['status']));
        }
    }

    /**
     * Check security updates
     */
    private function checkSecurityUpdates(): void
    {
        $this->info('🔒 Security Updates Check');
        $this->info('========================');

        $updateStatus = $this->containerService->checkSecurityUpdates();

        $statusIcon = $this->getUpdateStatusIcon($updateStatus['status']);
        $this->info("Status: {$statusIcon} " . strtoupper(str_replace('_', ' ', $updateStatus['status'])));

        if (isset($updateStatus['message'])) {
            $this->line("Message: " . $updateStatus['message']);
        }

        if (isset($updateStatus['last_check'])) {
            $lastCheck = \Carbon\Carbon::parse($updateStatus['last_check'])->format('Y-m-d H:i:s');
            $this->line("Last Check: {$lastCheck}");
        }

        if (isset($updateStatus['error'])) {
            $this->error("Error: " . $updateStatus['error']);
        }
    }

    /**
     * Get status icon
     */
    private function getStatusIcon(string $status): string
    {
        return match($status) {
            'healthy' => '🟢',
            'warning' => '🟡',
            'unhealthy' => '🔴',
            default => '⚪'
        };
    }

    /**
     * Get update status icon
     */
    private function getUpdateStatusIcon(string $status): string
    {
        return match($status) {
            'up_to_date' => '🟢',
            'updates_available' => '🟡',
            'error' => '🔴',
            default => '⚪'
        };
    }
}
