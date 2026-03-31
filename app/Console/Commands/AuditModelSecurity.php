<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ReflectionClass;

/**
 * Model Security Audit Command
 * 
 * Scans all Eloquent Models in app/Models and identifies mass assignment vulnerabilities.
 * 
 * @author Security Audit System
 */
class AuditModelSecurity extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'audit:models';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit all Eloquent Models for mass assignment security vulnerabilities';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🔍 Starting Model Security Audit...');
        $this->newLine();

        $modelsPath = app_path('Models');
        
        if (!is_dir($modelsPath)) {
            $this->error("Models directory not found: {$modelsPath}");
            return Command::FAILURE;
        }

        $modelFiles = glob($modelsPath . '/*.php');
        
        if (empty($modelFiles)) {
            $this->warn('No model files found in app/Models');
            return Command::FAILURE;
        }

        $results = [];
        $secureCount = 0;
        $guardedCount = 0;
        $vulnerableCount = 0;
        $skippedCount = 0;

        $this->info("Found " . count($modelFiles) . " PHP files to analyze...");
        $this->newLine();

        $progressBar = $this->output->createProgressBar(count($modelFiles));
        $progressBar->start();

        foreach ($modelFiles as $file) {
            $progressBar->advance();
            
            $fileName = basename($file, '.php');
            $fullClassName = "App\\Models\\{$fileName}";
            
            // Skip if class doesn't exist
            if (!class_exists($fullClassName)) {
                $skippedCount++;
                continue;
            }

            try {
                $reflection = new ReflectionClass($fullClassName);
                
                // Check if it extends Eloquent Model
                if (!$reflection->isSubclassOf(\Illuminate\Database\Eloquent\Model::class)) {
                    $skippedCount++;
                    continue;
                }

                // Read file content for analysis
                $fileContent = File::get($file);
                
                // Check for fillable
                $hasFillable = $reflection->hasProperty('fillable');
                $hasGuarded = $reflection->hasProperty('guarded');
                
                $fillableInFile = preg_match('/protected\s+\$fillable\s*=\s*\[/', $fileContent);
                $guardedInFile = preg_match('/protected\s+\$guarded\s*=\s*\[/', $fileContent);
                
                // Determine status
                $status = '🔴 CRITICAL';
                $issue = 'No protection detected';
                
                if ($fillableInFile) {
                    // Check if fillable array is not empty
                    if (preg_match('/protected\s+\$fillable\s*=\s*\[\s*\]/', $fileContent)) {
                        $status = '⚠️ RISK';
                        $issue = 'Empty $fillable array (allows nothing)';
                    } else {
                        $status = '✅ SECURE';
                        $issue = 'Uses $fillable';
                        $secureCount++;
                    }
                } elseif ($guardedInFile) {
                    // Check if guarded is ['*'] (secure) or ['id'] (vulnerable)
                    if (preg_match('/protected\s+\$guarded\s*=\s*\[\s*[\'"]\*[\'"]\s*\]/', $fileContent)) {
                        $status = '✅ SECURE';
                        $issue = 'Uses $guarded = [\'*\']';
                        $secureCount++;
                    } else {
                        $status = '⚠️ RISK';
                        $issue = 'Uses $guarded (Regression - allows mass assignment of all fields except id)';
                        $guardedCount++;
                    }
                } else {
                    $vulnerableCount++;
                }

                $results[] = [
                    'model' => $fileName,
                    'status' => $status,
                    'issue' => $issue,
                    'file' => str_replace(base_path() . '/', '', $file),
                ];

            } catch (\Exception $e) {
                $skippedCount++;
                // Skip abstract classes, interfaces, traits, etc.
                continue;
            }
        }

        $progressBar->finish();
        $this->newLine();
        $this->newLine();

        // Sort results: Critical first, then Risk, then Secure
        usort($results, function($a, $b) {
            $priority = ['🔴' => 1, '⚠️' => 2, '✅' => 3];
            $aPriority = $priority[mb_substr($a['status'], 0, 1)] ?? 999;
            $bPriority = $priority[mb_substr($b['status'], 0, 1)] ?? 999;
            return $aPriority <=> $bPriority;
        });

        // Generate markdown report
        $reportPath = storage_path('security_audit.md');
        $markdown = $this->generateMarkdownReport($results, $secureCount, $guardedCount, $vulnerableCount, $skippedCount);
        
        File::put($reportPath, $markdown);

        // Display summary
        $this->info('📊 Audit Complete!');
        $this->newLine();
        $this->table(
            ['Status', 'Count'],
            [
                ['✅ Secure', $secureCount],
                ['⚠️ Risk (Uses $guarded)', $guardedCount],
                ['🔴 Vulnerable', $vulnerableCount],
                ['⏭️ Skipped', $skippedCount],
                ['📁 Total Models', count($results)],
            ]
        );
        $this->newLine();
        $this->info("📄 Full report saved to: {$reportPath}");
        $this->newLine();

        return Command::SUCCESS;
    }

    /**
     * Generate markdown report
     *
     * @param array $results
     * @param int $secureCount
     * @param int $guardedCount
     * @param int $vulnerableCount
     * @param int $skippedCount
     * @return string
     */
    private function generateMarkdownReport(array $results, int $secureCount, int $guardedCount, int $vulnerableCount, int $skippedCount): string
    {
        $total = count($results);
        $timestamp = now()->format('Y-m-d H:i:s');
        
        $markdown = "# 🔒 Model Security Audit Report\n\n";
        $markdown .= "**Generated:** {$timestamp}\n\n";
        $markdown .= "---\n\n";
        
        // Summary
        $markdown .= "## 📊 Summary\n\n";
        $markdown .= "| Status | Count | Percentage |\n";
        $markdown .= "|--------|-------|------------|\n";
        $markdown .= sprintf("| ✅ Secure | %d | %.1f%% |\n", $secureCount, $total > 0 ? ($secureCount / $total * 100) : 0);
        $markdown .= sprintf("| ⚠️ Risk (Uses \$guarded) | %d | %.1f%% |\n", $guardedCount, $total > 0 ? ($guardedCount / $total * 100) : 0);
        $markdown .= sprintf("| 🔴 Vulnerable | %d | %.1f%% |\n", $vulnerableCount, $total > 0 ? ($vulnerableCount / $total * 100) : 0);
        $markdown .= sprintf("| ⏭️ Skipped | %d | - |\n", $skippedCount);
        $markdown .= sprintf("| **Total Models** | **%d** | **100.0%%** |\n", $total);
        $markdown .= "\n";
        
        // Security Score
        $securityScore = $total > 0 ? ($secureCount / $total * 10) : 0;
        $markdown .= "**Security Score: " . number_format($securityScore, 1) . "/10**\n\n";
        
        if ($securityScore < 10) {
            $markdown .= "⚠️ **Action Required:** " . ($vulnerableCount + $guardedCount) . " models need security fixes.\n\n";
        }
        
        $markdown .= "---\n\n";
        
        // Detailed Results
        $markdown .= "## 📋 Detailed Results\n\n";
        $markdown .= "| Model | Status | Issue | File Path |\n";
        $markdown .= "|-------|--------|-------|-----------|\n";
        
        foreach ($results as $result) {
            $markdown .= sprintf(
                "| %s | %s | %s | `%s` |\n",
                $result['model'],
                $result['status'],
                $result['issue'],
                $result['file']
            );
        }
        
        $markdown .= "\n---\n\n";
        
        // Recommendations
        if ($vulnerableCount > 0 || $guardedCount > 0) {
            $markdown .= "## 🔧 Recommendations\n\n";
            
            if ($vulnerableCount > 0) {
                $markdown .= "### 🔴 Critical: Models with No Protection\n\n";
                $markdown .= "These models are vulnerable to mass assignment attacks. Add `protected \$fillable = [...]` to each:\n\n";
                
                $vulnerableModels = array_filter($results, fn($r) => strpos($r['status'], '🔴') === 0);
                foreach (array_slice($vulnerableModels, 0, 10) as $result) {
                    $markdown .= "- `{$result['model']}` - {$result['file']}\n";
                }
                
                if (count($vulnerableModels) > 10) {
                    $markdown .= sprintf("- ... and %d more\n", count($vulnerableModels) - 10);
                }
                $markdown .= "\n";
            }
            
            if ($guardedCount > 0) {
                $markdown .= "### ⚠️ Risk: Models Using \$guarded\n\n";
                $markdown .= "These models use `\$guarded = ['id']` which allows mass assignment of all fields except `id`. ";
                $markdown .= "Consider replacing with explicit `\$fillable` arrays for better security:\n\n";
                
                $guardedModels = array_filter($results, fn($r) => strpos($r['status'], '⚠️') === 0);
                foreach (array_slice($guardedModels, 0, 10) as $result) {
                    $markdown .= "- `{$result['model']}` - {$result['file']}\n";
                }
                
                if (count($guardedModels) > 10) {
                    $markdown .= sprintf("- ... and %d more\n", count($guardedModels) - 10);
                }
                $markdown .= "\n";
            }
        }
        
        $markdown .= "---\n\n";
        $markdown .= "*Report generated by `php artisan audit:models`*\n";
        
        return $markdown;
    }
}


