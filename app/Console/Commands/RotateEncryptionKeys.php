<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DataEncryptionService;
use App\Services\SecurityMonitoringService;

/**
 * RotateEncryptionKeys Command
 *
 * Rotates encryption keys for enhanced security
 * Implements NASA-level key management
 */
class RotateEncryptionKeys extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'security:rotate-keys {--force : Force key rotation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rotate encryption keys for enhanced security';

    private DataEncryptionService $encryptionService;
    private SecurityMonitoringService $securityService;

    public function __construct(
        DataEncryptionService $encryptionService,
        SecurityMonitoringService $securityService
    ) {
        parent::__construct();
        $this->encryptionService = $encryptionService;
        $this->securityService = $securityService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔐 Starting encryption key rotation...');

        // Check if key rotation is enabled
        if (!config('security.encryption.key_rotation', false)) {
            $this->warn('⚠️  Key rotation is disabled in configuration');
            if (!$this->option('force')) {
                return 1;
            }
        }

        // Check last rotation time
        $lastRotation = cache('last_key_rotation');
        $rotationInterval = config('security.encryption.key_rotation_interval', 90);
        
        if ($lastRotation && !$this->option('force')) {
            $nextRotation = \Carbon\Carbon::parse($lastRotation)->addDays($rotationInterval);
            if (now()->lt($nextRotation)) {
                $this->warn("⚠️  Keys were rotated recently. Next rotation scheduled for: {$nextRotation->format('Y-m-d H:i:s')}");
                return 1;
            }
        }

        try {
            // Perform key rotation
            $success = $this->encryptionService->rotateKeys();
            
            if ($success) {
                // Update rotation timestamps
                cache(['last_key_rotation' => now()->toISOString()], now()->addDays($rotationInterval));
                cache(['next_key_rotation' => now()->addDays($rotationInterval)->toISOString()], now()->addDays($rotationInterval));
                
                $this->info('✅ Encryption keys rotated successfully!');
                $this->info("📅 Next rotation scheduled for: " . now()->addDays($rotationInterval)->format('Y-m-d H:i:s'));
                
                // Log security event
                $this->securityService->logSecurityEvent('encryption_keys_rotated_manual', [
                    'rotated_by' => 'artisan_command',
                    'rotation_date' => now()->toISOString(),
                    'next_rotation' => now()->addDays($rotationInterval)->toISOString()
                ]);
                
                return 0;
            } else {
                $this->error('❌ Key rotation failed!');
                return 1;
            }
        } catch (\Exception $e) {
            $this->error('❌ Key rotation failed: ' . $e->getMessage());
            return 1;
        }
    }
}
