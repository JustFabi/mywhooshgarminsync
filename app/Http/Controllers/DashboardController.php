<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Device;
use App\Support\ConnectionState;
use App\Support\LocalUser;
use App\Support\PerSportDevice;
use App\Support\SyncScheduler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = LocalUser::get();
        if (! $request->boolean('skip')
            && (ConnectionState::myWhoosh($user) === null || ConnectionState::garmin($user) === null)) {
            return redirect()->route('setup.index');
        }

        $base = Activity::query()->where('user_id', $user->id);

        $stats = [
            'total' => (clone $base)->count(),
            'pending' => (clone $base)->where('status', Activity::STATUS_PENDING)->count(),
            'synced' => (clone $base)->where('status', Activity::STATUS_SYNCED)->count(),
            'failed' => (clone $base)->where('status', Activity::STATUS_FAILED)->count(),
        ];

        $bySport = [];
        foreach (['cycling' => 'Rides', 'running' => 'Runs', 'unknown' => 'Other'] as $cat => $label) {
            $items = (clone $base)->get()->filter(fn (Activity $a) => PerSportDevice::category($a->sport_type) === $cat);
            $recentCat = $items->sortByDesc('start_at')->take(3)->map(fn (Activity $a) => [
                'id' => $a->id, 'title' => $a->title ?? 'Activity',
                'start_at' => optional($a->start_at)->toIso8601String(),
                'status' => $a->status, 'distance_km' => $a->distance_km,
                'duration' => $a->duration, 'sport_type' => $a->sport_type,
                'device' => $a->device?->name,
            ])->values();
            $bySport[$cat] = [
                'label' => $label, 'count' => $items->count(),
                'device' => $cat === 'unknown' ? ($user->selectedDevice ?? Device::default())?->name
                    : PerSportDevice::selected($cat, $user)?->name,
                'synced' => $items->where('status', Activity::STATUS_SYNCED)->count(),
                'distance_km' => round((float) $items->sum('distance_km'), 1),
                'duration_seconds' => (int) $items->sum('duration_seconds'),
                'recent' => $recentCat,
            ];
        }

        $watch = $user->selectedDevice ?? Device::default();
        $selections = PerSportDevice::selections($user);
        $shape = fn (?Device $d) => $d !== null ? [
            'id' => $d->id, 'name' => $d->name, 'product_id' => (int) $d->product_id,
        ] : null;

        $recent = (clone $base)
            ->orderByDesc('start_at')
            ->limit(5)
            ->with('device')
            ->get()
            ->map(fn (Activity $a) => [
                'id' => $a->id,
                'title' => $a->title ?? 'Activity',
                'start_at' => optional($a->start_at)->toIso8601String(),
                'status' => $a->status,
                'distance_km' => $a->distance_km,
                'device' => $a->device?->name,
                'sport_type' => $a->sport_type,
                'duration' => $a->duration,
            ]);

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'mywhoosh' => ConnectionState::myWhoosh($user),
            'garmin' => ConnectionState::garmin($user),
            'watch' => $watch !== null ? [
                'id' => $watch->id,
                'name' => $watch->name,
                'product_id' => (int) $watch->product_id,
            ] : null,
            'recent' => $recent,
            'bySport' => $bySport,
            'rideDevice' => $shape($selections['cycling']),
            'runDevice' => $shape($selections['running']),
            'scheduler' => SyncScheduler::state(),
        ]);
    }
}
