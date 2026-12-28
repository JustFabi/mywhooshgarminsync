<?php
namespace App\Console\Commands;
use App\Support\SyncScheduler;
use Illuminate\Console\Command;
/** Daemon loop for in-app periodic sync; run next to the web server. */
class MyWhooshScheduler extends Command {
    protected $signature = 'mywhoosh:scheduler {--once : Run one due-check and exit} {--force : Run a sync now regardless of schedule}';
    protected $description = 'In-app scheduler: periodically runs mywhoosh:cron (interval from dashboard/env)';
    public function handle(): int {
        if ($this->option('once') || $this->option('force')) {
            $r = SyncScheduler::run((bool) $this->option('force'));
            $this->line($r['status'].': '.$r['message']);
            return $r['status'] === 'failed' ? self::FAILURE : self::SUCCESS;
        }
        $this->info('mywhoosh scheduler started (interval '.SyncScheduler::intervalMinutes().' min, enabled='.(SyncScheduler::enabled() ? 'yes' : 'no').')');
        $stop = false;
        if (function_exists('pcntl_signal')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, function () use (&$stop) { $stop = true; });
            pcntl_signal(SIGINT, function () use (&$stop) { $stop = true; });
        }
        while (!$stop) {
            try {
                $r = SyncScheduler::run();
                if (!in_array($r['status'], ['not-due', 'disabled'], true)) $this->line(now()->toDateTimeString().' '.$r['status'].': '.$r['message']);
            } catch (\Throwable $e) { $this->error($e->getMessage()); }
            for ($i = 0; $i < 20 && !$stop; $i++) sleep(1);
        }
        return self::SUCCESS;
    }
}
