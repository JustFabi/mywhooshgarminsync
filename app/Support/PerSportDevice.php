<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Per-sport device identity (local patches 0001+0002, Roby 2026-12-28):
 * cycling/rides and running/treadmill each have their own spoof device,
 * picked on the Devices page and persisted on the user row
 * (users.cycling_device_id / users.running_device_id). The picker wins;
 * DEVICE_CYCLING / DEVICE_RUNNING env names (optional) seed the choice
 * before anything is picked; otherwise the existing selected/default
 * device applies, so upstream behaviour is unchanged until picked.
 * Unknown sport -> fallback device
 * (users.selected_device_id / catalog default) + loud log.
 */
final class PerSportDevice
{
    /** @var array<string, string> category => env var with an optional catalog name */
    private const ENV = [
        'cycling' => 'DEVICE_CYCLING',
        'running' => 'DEVICE_RUNNING',
    ];

    public static function category(?string $sport): string
    {
        $s = strtolower(trim((string) $sport));
        if (preg_match('/cycl|bike|ride|virtualride/', $s)) {
            return 'cycling';
        }
        if (preg_match('/run|treadmill/', $s)) {
            return 'running';
        }
        return 'unknown';
    }

    /**
     * The device currently chosen for a category ('cycling'|'running'):
     * persisted picker first, then env/default catalog name.
     */
    public static function selected(string $category, ?User $user = null): ?Device
    {
        if (! isset(self::ENV[$category])) {
            return null;
        }
        $user ??= LocalUser::get();
        $column = $category.'_device_id';
        if (Schema::hasColumn('users', $column) && $user->{$column}) {
            $device = Device::query()->find($user->{$column});
            if ($device !== null) {
                return $device;
            }
        }
        $name = trim((string) env(self::ENV[$category], ''));
        if ($name !== '') {
            $device = Device::query()->where('name', $name)->first()
                ?? Device::query()->where('name', 'like', '%'.$name.'%')->first();
            if ($device !== null) {
                return $device;
            }
        }

        return $user->selectedDevice ?? Device::default();
    }

    /** @return array{cycling: ?Device, running: ?Device} */
    public static function selections(?User $user = null): array
    {
        $user ??= LocalUser::get();

        return [
            'cycling' => self::selected('cycling', $user),
            'running' => self::selected('running', $user),
        ];
    }

    public static function forActivity(Activity $activity, ?Device $fallback = null, ?callable $log = null): ?Device
    {
        $cat = self::category($activity->sport_type);
        if ($cat === 'unknown') {
            $msg = 'PerSportDevice: unknown sport_type "'.($activity->sport_type ?? 'null').'" for activity #'.$activity->id.' - falling back to selected/default device';
            Log::warning($msg);
            if ($log) { $log('! '.$msg); }
            return $fallback ?? Device::default();
        }
        $device = self::selected($cat, $activity->user);
        if ($device === null) {
            $msg = 'PerSportDevice: no catalog device for '.$cat.' - falling back';
            Log::warning($msg);
            if ($log) { $log('! '.$msg); }
            return $fallback ?? Device::default();
        }
        return $device;
    }
}
