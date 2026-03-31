<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

/**
 * AuditService
 *
 * Comprehensive audit logging for compliance and security monitoring
 * Implements NASA-level audit trail and compliance reporting
 */
class AuditService
{
    private SecurityMonitoringService $securityService;
    private const AUDIT_CACHE_PREFIX = 'audit_';
    private const COMPLIANCE_CACHE_PREFIX = 'compliance_';

    public function __construct(SecurityMonitoringService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Log comprehensive audit event
     */
    public function logAuditEvent(string $action, array $data = [], string $severity = 'info'): void
    {
        $auditLog = [
            'action' => $action,
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now()->toISOString(),
            'data' => json_encode($this->sanitizeAuditData($data)),
            'session_id' => session()->getId(),
            'request_id' => request()->header('X-Request-ID') ?? $this->generateRequestId(),
            'severity' => $severity,
            'url' => request()->fullUrl(),
            'method' => request()->method(),
            'status_code' => $this->getResponseStatusCode(),
            'execution_time' => $this->getExecutionTime(),
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ];

        // Store in database
        $this->storeAuditLog($auditLog);

        // Log to security channel
        $this->securityService->logSecurityEvent('audit_event_logged', [
            'action' => $action,
            'severity' => $severity,
            'user_id' => $auditLog['user_id']
        ]);

        // Cache recent audit events
        $this->cacheAuditEvent($auditLog);

        // Send to external audit system if configured
        $this->sendToExternalAuditSystem($auditLog);
    }

    /**
     * Get comprehensive audit trail
     */
    public function getAuditTrail(int $userId = null, Carbon $startDate = null, Carbon $endDate = null, array $filters = []): array
    {
        $query = DB::table('audit_logs');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('timestamp', [$startDate, $endDate]);
        }

        // Apply filters
        if (isset($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (isset($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }

        if (isset($filters['ip_address'])) {
            $query->where('ip_address', $filters['ip_address']);
        }

        $auditLogs = $query->orderBy('timestamp', 'desc')->get();

        return [
            'total_records' => count($auditLogs),
            'date_range' => [
                'start' => $startDate?->toISOString(),
                'end' => $endDate?->toISOString()
            ],
            'filters_applied' => $filters,
            'records' => $auditLogs
        ];
    }

    /**
     * Generate compliance report
     */
    public function generateComplianceReport(string $reportType = 'general', Carbon $startDate = null, Carbon $endDate = null): array
    {
        $startDate = $startDate ?? now()->subDays(30);
        $endDate = $endDate ?? now();

        $report = [
            'report_type' => $reportType,
            'generated_at' => now()->toISOString(),
            'date_range' => [
                'start' => $startDate->toISOString(),
                'end' => $endDate->toISOString()
            ],
            'summary' => [],
            'details' => []
        ];

        switch ($reportType) {
            case 'security_events':
                $report['summary'] = $this->getSecurityEventsSummary($startDate, $endDate);
                $report['details'] = $this->getSecurityEventsDetails($startDate, $endDate);
                break;

            case 'user_activity':
                $report['summary'] = $this->getUserActivitySummary($startDate, $endDate);
                $report['details'] = $this->getUserActivityDetails($startDate, $endDate);
                break;

            case 'data_access':
                $report['summary'] = $this->getDataAccessSummary($startDate, $endDate);
                $report['details'] = $this->getDataAccessDetails($startDate, $endDate);
                break;

            case 'gdpr_compliance':
                $report['summary'] = $this->getGDPRComplianceSummary($startDate, $endDate);
                $report['details'] = $this->getGDPRComplianceDetails($startDate, $endDate);
                break;

            default:
                $report['summary'] = $this->getGeneralComplianceSummary($startDate, $endDate);
                $report['details'] = $this->getGeneralComplianceDetails($startDate, $endDate);
        }

        // Cache report
        $cacheKey = self::COMPLIANCE_CACHE_PREFIX . $reportType . '_' . $startDate->format('Y-m-d') . '_' . $endDate->format('Y-m-d');
        Cache::put($cacheKey, $report, 3600); // 1 hour

        return $report;
    }

    /**
     * Get GDPR compliance data
     */
    public function getGDPRComplianceData(int $userId): array
    {
        $user = \App\Models\User::find($userId);
        
        if (!$user) {
            throw new \InvalidArgumentException('User not found');
        }

        return [
            'user_id' => $userId,
            'data_export' => $this->exportUserData($user),
            'consent_history' => $this->getConsentHistory($userId),
            'data_processing_history' => $this->getDataProcessingHistory($userId),
            'right_to_be_forgotten_status' => $this->getRightToBeForgottenStatus($userId),
            'data_retention_status' => $this->getDataRetentionStatus($userId)
        ];
    }

    /**
     * Anonymize user data for GDPR compliance
     */
    public function anonymizeUserData(int $userId): bool
    {
        try {
            $user = \App\Models\User::find($userId);
            
            if (!$user) {
                return false;
            }

            // Anonymize user data
            $user->update([
                'email' => $this->anonymizeEmail($user->email),
                'name' => $this->anonymizeName($user->name),
                'phone' => $this->anonymizePhone($user->phone ?? ''),
                'address' => $this->anonymizeAddress($user->address ?? ''),
                'deleted_at' => now()
            ]);

            // Anonymize related data
            $this->anonymizeRelatedData($userId);

            // Log anonymization
            $this->logAuditEvent('user_data_anonymized', [
                'user_id' => $userId,
                'reason' => 'GDPR compliance - right to be forgotten'
            ], 'high');

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to anonymize user data', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Export user data for GDPR compliance
     */
    public function exportUserData(\App\Models\User $user): array
    {
        return [
            'personal_data' => $this->getPersonalData($user),
            'activity_data' => $this->getActivityData($user->id),
            'preferences' => $this->getUserPreferences($user->id),
            'audit_trail' => $this->getAuditTrail($user->id)['records']
        ];
    }

    /**
     * Store audit log in database
     */
    private function storeAuditLog(array $auditLog): void
    {
        try {
            DB::table('audit_logs')->insert($auditLog);
        } catch (\Exception $e) {
            Log::error('Failed to store audit log', [
                'error' => $e->getMessage(),
                'audit_data' => $auditLog
            ]);
        }
    }

    /**
     * Cache audit event
     */
    private function cacheAuditEvent(array $auditLog): void
    {
        $cacheKey = self::AUDIT_CACHE_PREFIX . 'recent_' . date('Y-m-d');
        $recentEvents = Cache::get($cacheKey, []);
        
        $recentEvents[] = [
            'action' => $auditLog['action'],
            'timestamp' => $auditLog['timestamp'],
            'user_id' => $auditLog['user_id'],
            'severity' => $auditLog['severity']
        ];

        // Keep only last 100 events
        $recentEvents = array_slice($recentEvents, -100);
        Cache::put($cacheKey, $recentEvents, 86400); // 24 hours
    }

    /**
     * Send to external audit system
     */
    private function sendToExternalAuditSystem(array $auditLog): void
    {
        // In production, this would send to external SIEM or audit system
        // For now, we'll just log it
        if (config('security.audit.external_system_enabled', false)) {
            Log::channel('audit')->info('External audit event', $auditLog);
        }
    }

    /**
     * Sanitize audit data
     */
    private function sanitizeAuditData(array $data): array
    {
        $sensitiveFields = ['password', 'token', 'secret', 'key', 'credential'];
        
        return array_map(function($value) use ($sensitiveFields) {
            if (is_array($value)) {
                return $this->sanitizeAuditData($value);
            }
            
            if (is_string($value)) {
                foreach ($sensitiveFields as $field) {
                    if (stripos($value, $field) !== false) {
                        return '[REDACTED]';
                    }
                }
            }
            
            return $value;
        }, $data);
    }

    /**
     * Generate request ID
     */
    private function generateRequestId(): string
    {
        return uniqid('req_', true);
    }

    /**
     * Get response status code
     */
    private function getResponseStatusCode(): ?int
    {
        try {
            return response()->getStatusCode();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get execution time
     */
    private function getExecutionTime(): float
    {
        return defined('LARAVEL_START') ? microtime(true) - LARAVEL_START : 0;
    }

    /**
     * Get security events summary
     */
    private function getSecurityEventsSummary(Carbon $startDate, Carbon $endDate): array
    {
        $events = DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->where('severity', 'high')
            ->get();

        return [
            'total_security_events' => count($events),
            'critical_events' => $events->where('severity', 'critical')->count(),
            'high_severity_events' => $events->where('severity', 'high')->count(),
            'medium_severity_events' => $events->where('severity', 'medium')->count(),
            'top_actions' => $events->groupBy('action')->map->count()->sortDesc()->take(5)
        ];
    }

    /**
     * Get security events details
     */
    private function getSecurityEventsDetails(Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->whereIn('severity', ['high', 'critical'])
            ->orderBy('timestamp', 'desc')
            ->limit(50)
            ->get()
            ->toArray();
    }

    /**
     * Get user activity summary
     */
    private function getUserActivitySummary(Carbon $startDate, Carbon $endDate): array
    {
        $activities = DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->get();

        return [
            'total_activities' => count($activities),
            'unique_users' => $activities->unique('user_id')->count(),
            'most_active_users' => $activities->groupBy('user_id')->map->count()->sortDesc()->take(10),
            'top_actions' => $activities->groupBy('action')->map->count()->sortDesc()->take(10)
        ];
    }

    /**
     * Get user activity details
     */
    private function getUserActivityDetails(Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->orderBy('timestamp', 'desc')
            ->limit(100)
            ->get()
            ->toArray();
    }

    /**
     * Get data access summary
     */
    private function getDataAccessSummary(Carbon $startDate, Carbon $endDate): array
    {
        $dataAccess = DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->whereIn('action', ['data_read', 'data_write', 'data_delete', 'data_export'])
            ->get();

        return [
            'total_data_access' => count($dataAccess),
            'read_operations' => $dataAccess->where('action', 'data_read')->count(),
            'write_operations' => $dataAccess->where('action', 'data_write')->count(),
            'delete_operations' => $dataAccess->where('action', 'data_delete')->count(),
            'export_operations' => $dataAccess->where('action', 'data_export')->count()
        ];
    }

    /**
     * Get data access details
     */
    private function getDataAccessDetails(Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->whereIn('action', ['data_read', 'data_write', 'data_delete', 'data_export'])
            ->orderBy('timestamp', 'desc')
            ->limit(50)
            ->get()
            ->toArray();
    }

    /**
     * Get GDPR compliance summary
     */
    private function getGDPRComplianceSummary(Carbon $startDate, Carbon $endDate): array
    {
        $gdprEvents = DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->whereIn('action', ['user_data_anonymized', 'user_data_exported', 'consent_given', 'consent_withdrawn'])
            ->get();

        return [
            'total_gdpr_events' => count($gdprEvents),
            'data_anonymizations' => $gdprEvents->where('action', 'user_data_anonymized')->count(),
            'data_exports' => $gdprEvents->where('action', 'user_data_exported')->count(),
            'consent_given' => $gdprEvents->where('action', 'consent_given')->count(),
            'consent_withdrawn' => $gdprEvents->where('action', 'consent_withdrawn')->count()
        ];
    }

    /**
     * Get GDPR compliance details
     */
    private function getGDPRComplianceDetails(Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->whereIn('action', ['user_data_anonymized', 'user_data_exported', 'consent_given', 'consent_withdrawn'])
            ->orderBy('timestamp', 'desc')
            ->limit(50)
            ->get()
            ->toArray();
    }

    /**
     * Get general compliance summary
     */
    private function getGeneralComplianceSummary(Carbon $startDate, Carbon $endDate): array
    {
        $allEvents = DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->get();

        return [
            'total_events' => count($allEvents),
            'unique_users' => $allEvents->unique('user_id')->count(),
            'unique_ips' => $allEvents->unique('ip_address')->count(),
            'severity_distribution' => $allEvents->groupBy('severity')->map->count(),
            'top_actions' => $allEvents->groupBy('action')->map->count()->sortDesc()->take(10)
        ];
    }

    /**
     * Get general compliance details
     */
    private function getGeneralComplianceDetails(Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('audit_logs')
            ->whereBetween('timestamp', [$startDate, $endDate])
            ->orderBy('timestamp', 'desc')
            ->limit(100)
            ->get()
            ->toArray();
    }

    /**
     * Anonymize email
     */
    private function anonymizeEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) === 2) {
            $username = $parts[0];
            $domain = $parts[1];
            $anonymizedUsername = substr($username, 0, 1) . str_repeat('*', strlen($username) - 1);
            return $anonymizedUsername . '@' . $domain;
        }
        return 'anonymous@example.com';
    }

    /**
     * Anonymize name
     */
    private function anonymizeName(string $name): string
    {
        $words = explode(' ', $name);
        $anonymizedWords = array_map(function($word) {
            return substr($word, 0, 1) . str_repeat('*', strlen($word) - 1);
        }, $words);
        return implode(' ', $anonymizedWords);
    }

    /**
     * Anonymize phone
     */
    private function anonymizePhone(string $phone): string
    {
        if (strlen($phone) > 4) {
            return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
        }
        return '***';
    }

    /**
     * Anonymize address
     */
    private function anonymizeAddress(string $address): string
    {
        return '[ADDRESS ANONYMIZED]';
    }

    /**
     * Get personal data
     */
    private function getPersonalData(\App\Models\User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? null,
            'address' => $user->address ?? null,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at
        ];
    }

    /**
     * Get activity data
     */
    private function getActivityData(int $userId): array
    {
        return DB::table('audit_logs')
            ->where('user_id', $userId)
            ->orderBy('timestamp', 'desc')
            ->limit(100)
            ->get()
            ->toArray();
    }

    /**
     * Get user preferences
     */
    private function getUserPreferences(int $userId): array
    {
        // This would typically come from a user_preferences table
        return [
            'language' => 'en',
            'timezone' => 'UTC',
            'notifications_enabled' => true
        ];
    }

    /**
     * Get consent history
     */
    private function getConsentHistory(int $userId): array
    {
        return DB::table('audit_logs')
            ->where('user_id', $userId)
            ->whereIn('action', ['consent_given', 'consent_withdrawn'])
            ->orderBy('timestamp', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Get data processing history
     */
    private function getDataProcessingHistory(int $userId): array
    {
        return DB::table('audit_logs')
            ->where('user_id', $userId)
            ->whereIn('action', ['data_read', 'data_write', 'data_delete'])
            ->orderBy('timestamp', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Get right to be forgotten status
     */
    private function getRightToBeForgottenStatus(int $userId): array
    {
        $anonymizationEvent = DB::table('audit_logs')
            ->where('user_id', $userId)
            ->where('action', 'user_data_anonymized')
            ->latest('timestamp')
            ->first();

        return [
            'status' => $anonymizationEvent ? 'completed' : 'pending',
            'anonymized_at' => $anonymizationEvent?->timestamp ?? null,
            'request_date' => null // Would come from a separate table
        ];
    }

    /**
     * Get data retention status
     */
    private function getDataRetentionStatus(int $userId): array
    {
        $user = \App\Models\User::find($userId);
        $retentionDays = config('security.gdpr.data_retention_days', 2555);
        $createdAt = $user?->created_at;
        
        if (!$createdAt) {
            return ['status' => 'unknown', 'days_remaining' => null];
        }

        $daysSinceCreation = now()->diffInDays($createdAt);
        $daysRemaining = $retentionDays - $daysSinceCreation;

        return [
            'status' => $daysRemaining > 0 ? 'active' : 'expired',
            'days_remaining' => max(0, $daysRemaining),
            'created_at' => $createdAt->toISOString(),
            'retention_limit' => $retentionDays
        ];
    }

    /**
     * Anonymize related data
     */
    private function anonymizeRelatedData(int $userId): void
    {
        // Anonymize related tables - this would be expanded based on your data model
        DB::table('audit_logs')
            ->where('user_id', $userId)
            ->update([
                'data' => json_encode(['anonymized' => true, 'original_user_id' => $userId])
            ]);
    }
}
