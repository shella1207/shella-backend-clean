<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use ReflectionClass;

/**
 * Auto-Fix Model Security Command
 * 
 * Automatically adds $fillable arrays to models that lack mass assignment protection.
 * 
 * @author Security Auto-Fix System
 */
class FixModelSecurity extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'security:fix-fillable {--dry-run : Show what would be fixed without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically add $fillable arrays to vulnerable Eloquent Models';

    /**
     * Columns to exclude from fillable array
     */
    private $excludedColumns = ['id', 'created_at', 'updated_at', 'deleted_at'];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->warn('🔍 DRY RUN MODE - No files will be modified');
            $this->newLine();
        } else {
            $this->info('🔧 Starting Auto-Fix for Model Security...');
            $this->newLine();
        }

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

        $fixed = [];
        $skipped = [];
        $errors = [];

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
                $skipped[] = ['model' => $fileName, 'reason' => 'Class does not exist'];
                continue;
            }

            try {
                $reflection = new ReflectionClass($fullClassName);
                
                // Check if it extends Eloquent Model
                if (!$reflection->isSubclassOf(\Illuminate\Database\Eloquent\Model::class)) {
                    $skipped[] = ['model' => $fileName, 'reason' => 'Not an Eloquent Model'];
                    continue;
                }

                // Read file content
                $fileContent = File::get($file);
                
                // Check if $fillable already exists
                if (preg_match('/protected\s+\$fillable\s*=\s*\[/', $fileContent)) {
                    $skipped[] = ['model' => $fileName, 'reason' => 'Already has $fillable'];
                    continue;
                }

                // Check if $guarded exists (we'll skip these for now to avoid conflicts)
                if (preg_match('/protected\s+\$guarded\s*=\s*\[/', $fileContent)) {
                    $skipped[] = ['model' => $fileName, 'reason' => 'Has $guarded (manual fix required)'];
                    continue;
                }

                // Get table name from model
                // First, try to read from file if $table property is defined
                $tableName = null;
                if (preg_match('/protected\s+\$table\s*=\s*[\'"]([^\'"]+)[\'"]/', $fileContent, $matches)) {
                    $tableName = $matches[1];
                } else {
                    // Use Laravel's default convention: plural snake_case of class name
                    // e.g., AccountTransaction -> account_transactions
                    $tableName = \Illuminate\Support\Str::snake(\Illuminate\Support\Str::pluralStudly($fileName));
                }

                // Get columns from database
                try {
                    $columns = Schema::getColumnListing($tableName);
                } catch (\Exception $e) {
                    $errors[] = ['model' => $fileName, 'error' => "Cannot get columns: {$e->getMessage()}"];
                    continue;
                }

                if (empty($columns)) {
                    $errors[] = ['model' => $fileName, 'error' => 'No columns found in table'];
                    continue;
                }

                // Filter out excluded columns
                $fillableColumns = array_filter($columns, function($column) {
                    return !in_array($column, $this->excludedColumns);
                });

                if (empty($fillableColumns)) {
                    $errors[] = ['model' => $fileName, 'error' => 'No fillable columns after filtering'];
                    continue;
                }

                // Sort columns alphabetically for consistency
                sort($fillableColumns);

                // Generate $fillable array code
                $fillableCode = $this->generateFillableCode($fillableColumns);

                // Find insertion point
                $newContent = $this->insertFillable($fileContent, $fillableCode);

                if ($newContent === null) {
                    $errors[] = ['model' => $fileName, 'error' => 'Could not find insertion point'];
                    continue;
                }

                // Write file if not dry run
                if (!$dryRun) {
                    File::put($file, $newContent);
                }

                $fixed[] = [
                    'model' => $fileName,
                    'table' => $tableName,
                    'columns' => count($fillableColumns),
                    'code' => $fillableCode
                ];

            } catch (\Exception $e) {
                $errors[] = ['model' => $fileName, 'error' => $e->getMessage()];
            }
        }

        $progressBar->finish();
        $this->newLine();
        $this->newLine();

        // Display results
        $this->displayResults($fixed, $skipped, $errors, $dryRun);

        return Command::SUCCESS;
    }

    /**
     * Generate $fillable array code
     *
     * @param array $columns
     * @return string
     */
    private function generateFillableCode(array $columns): string
    {
        $indent = '    ';
        $code = $indent . "/**\n";
        $code .= $indent . " * The attributes that are mass assignable.\n";
        $code .= $indent . " *\n";
        $code .= $indent . " * @var array\n";
        $code .= $indent . " */\n";
        $code .= $indent . "protected \$fillable = [\n";
        
        foreach ($columns as $column) {
            $code .= $indent . "    '{$column}',\n";
        }
        
        $code .= $indent . "];\n";
        
        return $code;
    }

    /**
     * Insert $fillable code into file content
     *
     * @param string $content
     * @param string $fillableCode
     * @return string|null
     */
    private function insertFillable(string $content, string $fillableCode): ?string
    {
        // Find class declaration: "class ModelName extends Model" or "class ModelName"
        if (!preg_match('/class\s+(\w+)(?:\s+extends\s+[^{]+)?\s*\{/', $content, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $classBracePos = $matches[0][1] + strlen($matches[0][0]) - 1; // Position of opening brace

        // Find the position after the opening brace
        $insertPos = $classBracePos + 1;

        // Check if there's a "use" statement for traits right after the brace
        // Pattern: "use TraitName;" or "use Trait1, Trait2;"
        $afterBrace = substr($content, $insertPos, 1000); // Check next 1000 chars
        
        // Simple approach: find the first blank line after opening brace (after any use statements)
        // This will be our insertion point
        if (preg_match('/\n\s*\n/', $afterBrace, $blankMatch, PREG_OFFSET_CAPTURE)) {
            // Found a blank line - insert after it
            $insertPos = $insertPos + $blankMatch[0][1] + strlen($blankMatch[0][0]);
        } else {
            // No blank line found, look for first property or method after use statements
            // Find end of use statements first
            $useEndPos = $insertPos;
            if (preg_match_all('/^\s*use\s+[^;]+;/m', $afterBrace, $useMatches, PREG_OFFSET_CAPTURE)) {
                // Get position after last use statement
                $lastUse = end($useMatches[0]);
                $useEndPos = $insertPos + $lastUse[1] + strlen($lastUse[0]);
            }
            
            // Find next line that's not a use statement
            $afterUse = substr($content, $useEndPos, 200);
            if (preg_match('/\n/', $afterUse, $newlineMatch, PREG_OFFSET_CAPTURE)) {
                $insertPos = $useEndPos + $newlineMatch[0][1] + 1;
            } else {
                $insertPos = $useEndPos;
            }
            
            // Ensure we have a newline before our code
            if (substr($content, $insertPos - 1, 1) !== "\n") {
                $fillableCode = "\n" . $fillableCode;
            }
        }

        // Insert the code
        $newContent = substr_replace($content, $fillableCode, $insertPos, 0);

        return $newContent;
    }

    /**
     * Display results
     *
     * @param array $fixed
     * @param array $skipped
     * @param array $errors
     * @param bool $dryRun
     * @return void
     */
    private function displayResults(array $fixed, array $skipped, array $errors, bool $dryRun): void
    {
        $this->info('📊 Results Summary:');
        $this->newLine();

        if (!empty($fixed)) {
            $status = $dryRun ? 'Would fix' : 'Fixed';
            $this->info("✅ {$status}: " . count($fixed) . " models");
            
            if ($this->option('verbose')) {
                $this->newLine();
                $this->table(
                    ['Model', 'Table', 'Columns'],
                    array_map(function($item) {
                        return [$item['model'], $item['table'], $item['columns']];
                    }, $fixed)
                );
            } else {
                // Show first 10
                $this->line("   " . implode(', ', array_slice(array_column($fixed, 'model'), 0, 10)));
                if (count($fixed) > 10) {
                    $this->line("   ... and " . (count($fixed) - 10) . " more");
                }
            }
            $this->newLine();
        }

        if (!empty($skipped)) {
            $this->comment("⏭️  Skipped: " . count($skipped) . " models");
            
            if ($this->option('verbose')) {
                $this->newLine();
                $skipReasons = array_count_values(array_column($skipped, 'reason'));
                foreach ($skipReasons as $reason => $count) {
                    $this->line("   - {$reason}: {$count}");
                }
            }
            $this->newLine();
        }

        if (!empty($errors)) {
            $this->error("❌ Errors: " . count($errors) . " models");
            
            if ($this->option('verbose')) {
                $this->newLine();
                $this->table(
                    ['Model', 'Error'],
                    array_map(function($item) {
                        return [$item['model'], $item['error']];
                    }, $errors)
                );
            } else {
                // Show first 5 errors
                foreach (array_slice($errors, 0, 5) as $error) {
                    $this->line("   - {$error['model']}: {$error['error']}");
                }
                if (count($errors) > 5) {
                    $this->line("   ... and " . (count($errors) - 5) . " more");
                }
            }
            $this->newLine();
        }

        if ($dryRun && !empty($fixed)) {
            $this->newLine();
            $this->warn('💡 Run without --dry-run to apply these fixes');
        } elseif (!$dryRun && !empty($fixed)) {
            $this->newLine();
            $this->info('✅ All fixes applied successfully!');
            $this->info('💡 Run "php artisan audit:models" to verify the fixes');
        }
    }
}

