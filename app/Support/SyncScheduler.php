<?php
namespace App\Support;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * In-app periodic sync. A small daemon (`php artisan mywhoosh:scheduler`,
 * started by the Docker entrypoint next to the web server) checks every
 * few seconds whether a sync is due and runs `mywhoosh:cron`. This makes
 * `docker compose up` alone enough — no host cron/systemd needed (those
 * remain a supported alternative; run only ONE scheduler to avoid
 * duplicate work, the lock below also guards against overlap).
 *
 * Config: dashboard toggle/interval (persisted in settings table) win
 * over env SYNC_ENABLED / SYNC_INTERVAL_MINUTES (default on, 15 min).
 * MyWhoosh single-session: stored token is reused (no login per cycle);
 * fresh login only on 401/403, and if the app holds the session login is
 * refused and the cycle is skipped with backoff — ride is not kicked.
 */
final class SyncScheduler {
    public const INTERVALS = [15, 30, 60, 120, 360, 1440]; // 15 default: token reuse makes interval low-risk; 5 removed

    public static function enabled(): bool {
        $v = Setting::getValue('sync_enabled');
        if ($v !== null) return $v === '1';
        return filter_var(env('SYNC_ENABLED', true), FILTER_VALIDATE_BOOL);
    }
    public static function intervalMinutes(): int {
        $v = (int) (Setting::getValue('sync_interval_minutes') ?? env('SYNC_INTERVAL_MINUTES', 15));
        return in_array($v, self::INTERVALS, true) ? $v : 15;
    }
    public static function lastRunAt(): ?CarbonImmutable {
        $v = Setting::getValue('sync_last_run_at');
        return $v ? CarbonImmutable::parse($v) : null;
    }
    public static function nextRunAt(): ?CarbonImmutable {
        if (!self::enabled()) return null;
        $last = self::lastRunAt();
        if ($last === null) return CarbonImmutable::now();
        $next = $last->addMinutes(self::intervalMinutes());
        $backoff = Setting::getValue('sync_backoff_until');
        if ($backoff) { $b = CarbonImmutable::parse($backoff); if ($b->isAfter($next)) $next = $b; }
        return $next->isPast() ? CarbonImmutable::now() : $next;
    }
    public static function state(): array {
        return [
            'enabled' => self::enabled(),
            'interval_minutes' => self::intervalMinutes(),
            'intervals' => self::INTERVALS,
            'last_run_at' => self::lastRunAt()?->toIso8601String(),
            'next_run_at' => self::nextRunAt()?->toIso8601String(),
            'last_status' => Setting::getValue('sync_last_status'),
            'last_message' => Setting::getValue('sync_last_message'),
            'backoff_until' => Setting::getValue('sync_backoff_until'),
        ];
    }
    public static function configure(bool $enabled, int $interval): void {
        if (!in_array($interval, self::INTERVALS, true)) throw new \InvalidArgumentException('Unsupported sync interval');
        Setting::putValue('sync_enabled', $enabled ? '1' : '0');
        Setting::putValue('sync_interval_minutes', (string) $interval);
        Setting::putValue('sync_backoff_until',''); Setting::putValue('sync_fail_streak','0');
    }
    /** @return array{status:string,message:string} */
    public static function run(bool $force = false): array {
        if (!$force && !self::enabled()) return ['status' => 'disabled', 'message' => 'Scheduler disabled'];
        if (!$force) {
            $last = self::lastRunAt();
            if ($last !== null && self::nextRunAt()?->isFuture()) {
                return ['status' => 'not-due', 'message' => 'Next sync at '.self::nextRunAt()?->toDateTimeString()];
            }
        }
        $lockPath = storage_path('app/mywhoosh-sync.lock');
        @mkdir(dirname($lockPath), 0775, true);
        $fh = fopen($lockPath, 'c');
        if ($fh === false || !flock($fh, LOCK_EX | LOCK_NB)) {
            return ['status' => 'skipped-overlap', 'message' => 'Another sync is already running'];
        }
        try {
            $started = CarbonImmutable::now();
            Setting::putValue('sync_last_run_at', $started->toIso8601String());
            $code = Artisan::call('mywhoosh:cron', ['--days' => 7]);
            $out = trim((string) Artisan::output());
            $lines = array_values(array_filter(array_map('trim', explode("\n", $out))));
            $message = $lines === [] ? 'Sync finished' : end($lines);
            $unconfigured = $code !== 0 && (stripos($message, 'not connected') !== false);
            $status = $code === 0 ? 'ok' : ($unconfigured ? 'skipped-unconfigured' : 'failed');
            if ($unconfigured) $message = 'Waiting for setup — connect MyWhoosh and Garmin to start syncing.';
            Setting::putValue('sync_last_status', $status);
            Setting::putValue('sync_last_message', mb_substr($message, 0, 500));
            self::applyBackoff($status, $message);
            Log::info('mywhoosh scheduler run', ['status' => $status, 'message' => $message, 'forced' => $force]);
            return ['status' => $status, 'message' => $message];
        } catch (\Throwable $e) {
            self::applyBackoff('failed', $e->getMessage());
            Setting::putValue('sync_last_status', 'failed');
            Setting::putValue('sync_last_message', mb_substr($e->getMessage(), 0, 500));
            Log::warning('mywhoosh scheduler failed', ['error' => $e->getMessage()]);
            return ['status' => 'failed', 'message' => $e->getMessage()];
        } finally {
            flock($fh, LOCK_UN); fclose($fh);
        }
    }

    /** Exponential backoff+jitter after busy/failed cycles so a long ride
     *  (>1h) is not probed every interval. Cap 2h. Success clears it. */
    public static function applyBackoff(string $status, string $message): void {
        $busy = stripos($message,'session active')!==false || stripos($message,'Skipped:')===0;
        if (($status==='ok' && !$busy) || $status==='skipped-unconfigured') { Setting::putValue('sync_fail_streak','0'); Setting::putValue('sync_backoff_until',''); return; }
        $streak = (int)(Setting::getValue('sync_fail_streak') ?? 0) + 1;
        Setting::putValue('sync_fail_streak',(string)$streak);
        $mins = min(120, 15 * (2 ** min($streak-1,3))) + random_int(0,5);
        Setting::putValue('sync_backoff_until', CarbonImmutable::now()->addMinutes($mins)->toIso8601String());
        Log::info('mywhoosh scheduler backoff', ['minutes'=>$mins,'streak'=>$streak,'busy'=>$busy]);
    }
    public static function backoffMinutesForStreak(int $streak): int { return min(120, 15 * (2 ** min(max($streak-1,0),3))); }
}
