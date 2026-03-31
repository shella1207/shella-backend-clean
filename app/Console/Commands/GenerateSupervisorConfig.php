<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateSupervisorConfig extends Command
{
    /**
     * aziz: generating supervisor config so the queue workers stop sleeping on the job 😴➡️🧑‍🏭
     */
    protected $signature = 'config:generate-supervisor';

    protected $description = 'Print a Supervisor program config (laravel-worker.ini) for queue workers.';

    public function handle(): int
    {
        $phpBinary = PHP_BINARY;
        $basePath = base_path();

        $config = "[program:laravel-worker]\n"
            . "process_name=%(program_name)s_%(process_num)02d\n"
            . "command={$phpBinary} {$basePath}/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600\n"
            . "autostart=true\n"
            . "autorestart=true\n"
            . "stopwaitsecs=3600\n"
            . "user=root\n"
            . "numprocs=4\n"
            . "redirect_stderr=true\n"
            . "stdout_logfile={$basePath}/storage/logs/worker.log\n";

        $this->line($config);

        return self::SUCCESS;
    }
}
