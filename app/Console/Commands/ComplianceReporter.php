<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AuditService;
use App\Services\SecurityMonitoringService;
use Carbon\Carbon;

/**
 * ComplianceReporter Command
 *
 * Comprehensive compliance reporting and GDPR compliance
 * Implements NASA-level compliance monitoring and reporting
 */
class ComplianceReporter extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'compliance:report {type=general : Report type (general, security_events, user_activity, data_access, gdpr_compliance)} {--days=30 : Number of days to report} {--user= : User ID for specific user report} {--export : Export report to JSON file} {--gdpr : GDPR compliance operations}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate comprehensive compliance reports and GDPR compliance operations';

    private AuditService $auditService;
    private SecurityMonitoringService $securityService;

    public function __construct(
        AuditService $auditService,
        SecurityMonitoringService $securityService
    ) {
        parent::__construct();
        $this->auditService = $auditService;
        $this->securityService = $securityService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('gdpr')) {
            $this->handleGDPROperations();
        } else {
            $this->generateComplianceReport();
        }
    }

    /**
     * Generate compliance report
     */
    private function generateComplianceReport(): void
    {
        $reportType = $this->argument('type');
        $days = (int) $this->option('days');
        $startDate = now()->subDays($days);
        $endDate = now();

        $this->info('📊 Compliance Report Generator');
        $this->info('=============================');
        $this->info("Report Type: " . strtoupper(str_replace('_', ' ', $reportType)));
        $this->info("Date Range: {$startDate->format('Y-m-d')} to {$endDate->format('Y-m-d')}");

        $report = $this->auditService->generateComplianceReport($reportType, $startDate, $endDate);

        $this->displayReport($report);

        if ($this->option('export')) {
            $this->exportReport($report, $reportType);
        }

        // Log report generation
        $this->securityService->logSecurityEvent('compliance_report_generated', [
            'report_type' => $reportType,
            'date_range' => $report['date_range'],
            'total_records' => count($report['details'])
        ]);
    }

    /**
     * Display compliance report
     */
    private function displayReport(array $report): void
    {
        $this->info('');
        $this->info('📋 Report Summary:');
        $this->info('=================');

        foreach ($report['summary'] as $key => $value) {
            if (is_array($value)) {
                $this->line("  {$key}:");
                foreach ($value as $subKey => $subValue) {
                    $this->line("    {$subKey}: {$subValue}");
                }
            } else {
                $this->line("  {$key}: {$value}");
            }
        }

        $this->info('');
        $this->info('📈 Report Details:');
        $this->info('=================');

        if (empty($report['details'])) {
            $this->info('No detailed records found for the specified period.');
            return;
        }

        $headers = ['Timestamp', 'Action', 'User ID', 'IP Address', 'Severity'];
        $rows = [];

        foreach (array_slice($report['details'], 0, 20) as $record) {
            $rows[] = [
                Carbon::parse($record->timestamp)->format('Y-m-d H:i:s'),
                $record->action,
                $record->user_id ?? 'N/A',
                $record->ip_address,
                $record->severity ?? 'info'
            ];
        }

        $this->table($headers, $rows);

        if (count($report['details']) > 20) {
            $this->info("... and " . (count($report['details']) - 20) . " more records");
        }
    }

    /**
     * Export report to JSON file
     */
    private function exportReport(array $report, string $reportType): void
    {
        $filename = "compliance_report_{$reportType}_" . now()->format('Y-m-d_H-i-s') . '.json';
        $filepath = storage_path('app/compliance_reports/' . $filename);

        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }

        file_put_contents($filepath, json_encode($report, JSON_PRETTY_PRINT));

        $this->info('');
        $this->info("📁 Report exported to: {$filepath}");
    }

    /**
     * Handle GDPR operations
     */
    private function handleGDPROperations(): void
    {
        $this->info('🔒 GDPR Compliance Operations');
        $this->info('=============================');

        $userId = $this->option('user');
        
        if (!$userId) {
            $this->error('User ID is required for GDPR operations. Use --user=USER_ID');
            return;
        }

        $this->info("Processing GDPR operations for User ID: {$userId}");

        try {
            // Get GDPR compliance data
            $gdprData = $this->auditService->getGDPRComplianceData((int) $userId);

            $this->displayGDPRData($gdprData);

            // Ask for action
            $action = $this->choice(
                'What GDPR action would you like to perform?',
                ['export_data', 'anonymize_data', 'view_status'],
                'view_status'
            );

            switch ($action) {
                case 'export_data':
                    $this->exportGDPRData($gdprData, $userId);
                    break;
                case 'anonymize_data':
                    $this->anonymizeUserData($userId);
                    break;
                case 'view_status':
                    $this->displayGDPRStatus($gdprData);
                    break;
            }

        } catch (\Exception $e) {
            $this->error("Error processing GDPR operations: " . $e->getMessage());
        }
    }

    /**
     * Display GDPR data
     */
    private function displayGDPRData(array $gdprData): void
    {
        $this->info('');
        $this->info('📋 GDPR Compliance Data:');
        $this->info('========================');

        $this->line("User ID: {$gdprData['user_id']}");
        
        // Personal data summary
        if (isset($gdprData['data_export']['personal_data'])) {
            $personalData = $gdprData['data_export']['personal_data'];
            $this->line("Name: " . ($personalData['name'] ?? 'N/A'));
            $this->line("Email: " . ($personalData['email'] ?? 'N/A'));
            $this->line("Created: " . ($personalData['created_at'] ?? 'N/A'));
        }

        // Right to be forgotten status
        if (isset($gdprData['right_to_be_forgotten_status'])) {
            $status = $gdprData['right_to_be_forgotten_status'];
            $this->line("Right to be Forgotten: " . ucfirst($status['status']));
        }

        // Data retention status
        if (isset($gdprData['data_retention_status'])) {
            $retention = $gdprData['data_retention_status'];
            $this->line("Data Retention: " . ucfirst($retention['status']));
            if (isset($retention['days_remaining'])) {
                $this->line("Days Remaining: " . ($retention['days_remaining'] ?? 'N/A'));
            }
        }
    }

    /**
     * Export GDPR data
     */
    private function exportGDPRData(array $gdprData, string $userId): void
    {
        $filename = "gdpr_export_user_{$userId}_" . now()->format('Y-m-d_H-i-s') . '.json';
        $filepath = storage_path('app/gdpr_exports/' . $filename);

        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }

        file_put_contents($filepath, json_encode($gdprData, JSON_PRETTY_PRINT));

        $this->info('');
        $this->info("📁 GDPR data exported to: {$filepath}");

        // Log export
        $this->auditService->logAuditEvent('user_data_exported', [
            'user_id' => $userId,
            'export_file' => $filename
        ], 'medium');
    }

    /**
     * Anonymize user data
     */
    private function anonymizeUserData(string $userId): void
    {
        if ($this->confirm("Are you sure you want to anonymize all data for User ID {$userId}? This action cannot be undone.")) {
            $success = $this->auditService->anonymizeUserData((int) $userId);
            
            if ($success) {
                $this->info("✅ User data successfully anonymized for User ID: {$userId}");
            } else {
                $this->error("❌ Failed to anonymize user data for User ID: {$userId}");
            }
        } else {
            $this->info("Anonymization cancelled.");
        }
    }

    /**
     * Display GDPR status
     */
    private function displayGDPRStatus(array $gdprData): void
    {
        $this->info('');
        $this->info('📊 GDPR Compliance Status:');
        $this->info('==========================');

        // Consent history
        if (isset($gdprData['consent_history'])) {
            $this->line("Consent History: " . count($gdprData['consent_history']) . " records");
        }

        // Data processing history
        if (isset($gdprData['data_processing_history'])) {
            $this->line("Data Processing History: " . count($gdprData['data_processing_history']) . " records");
        }

        // Activity data
        if (isset($gdprData['data_export']['activity_data'])) {
            $this->line("Activity Records: " . count($gdprData['data_export']['activity_data']) . " records");
        }

        // Audit trail
        if (isset($gdprData['data_export']['audit_trail'])) {
            $this->line("Audit Trail Records: " . count($gdprData['data_export']['audit_trail']) . " records");
        }
    }
}
