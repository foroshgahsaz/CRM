<?php

namespace App\Console\Commands;

use App\Services\SystemErrorLogger;
use Illuminate\Console\Command;

class PruneSystemErrorLogs extends Command
{
    protected $signature = 'crm:prune-system-error-logs';

    protected $description = 'Delete system error log entries older than 24 hours.';

    public function handle(SystemErrorLogger $logger): int
    {
        $deleted = $logger->pruneExpired();

        $this->info('Removed '.$deleted.' expired system error log row(s).');

        return self::SUCCESS;
    }
}
