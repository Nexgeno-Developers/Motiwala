<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PruneOldLogFiles extends Command
{
    /**
     * Removes rotated and stale *.log files under storage/logs/.
     * Uses last modification time (safe for laravel-YYYY-MM-DD.log and payment-YYYY-MM-DD.log).
     *
     * Schedule outside Laravel (recommended): run once daily via cron, e.g. at 02:00 —
     *   0 2 * * * cd /path/to/project && php artisan logs:prune-old >> /dev/null 2>&1
     */
    protected $signature = 'logs:prune-old
                            {--days=15 : Delete files whose last modification is older than this many days}';

    protected $description = 'Delete log files in storage/logs older than the configured age';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days)->getTimestamp();
        $dir = storage_path('logs');

        if (! is_dir($dir)) {
            $this->warn('Log directory does not exist: '.$dir);

            return self::SUCCESS;
        }

        $pattern = $dir.DIRECTORY_SEPARATOR.'*.log';
        $files = glob($pattern) ?: [];

        $deleted = 0;
        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }

            $mtime = @filemtime($file);
            if ($mtime === false || $mtime >= $cutoff) {
                continue;
            }

            if (@unlink($file)) {
                $deleted++;
                $this->line('Deleted: '.basename($file));
            }
        }

        $this->info("Pruned {$deleted} log file(s) with mtime older than {$days} day(s).");

        return self::SUCCESS;
    }
}
