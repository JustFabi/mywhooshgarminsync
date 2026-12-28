<?php

namespace App\Http\Controllers;

use App\Support\ConnectionState;
use App\Support\GarminDevices;
use App\Support\LocalUser;
use App\Support\PerSportDevice;
use App\Models\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WatchController extends Controller
{
    public function index(Request $request): Response
    {
        $user = LocalUser::get();

        // Keep the catalog fresh; cheap for 36 rows.
        GarminDevices::seed();

        $selections = PerSportDevice::selections($user);
        $sport = in_array($request->query('sport'), ['ride', 'run'], true)
            ? $request->query('sport') : 'ride';

        return Inertia::render('Watches', [
            'devices' => Device::query()
                ->orderBy('name')
                ->get(['id', 'name', 'product_id', 'is_default'])
                ->map(fn (Device $d) => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'product_id' => (int) $d->product_id,
                    'is_default' => $d->is_default,
                ]),
            'selected' => $user->selected_device_id,
            'selectedRide' => $selections['cycling']?->id,
            'selectedRun' => $selections['running']?->id,
            'sport' => $sport,
            'mywhoosh' => ConnectionState::myWhoosh($user),
            'garmin' => ConnectionState::garmin($user),
        ]);
    }

    public function select(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'device_id' => 'required|integer|exists:devices,id',
            'sport' => 'nullable|in:cycling,running,fallback',
        ]);

        $device = Device::query()->findOrFail($data['device_id']);
        $sport = $data['sport'] ?? 'fallback';
        $column = match ($sport) {
            'cycling' => 'cycling_device_id',
            'running' => 'running_device_id',
            default => 'selected_device_id',
        };
        $label = match ($sport) {
            'cycling' => 'Ride device',
            'running' => 'Run device',
            default => 'Fallback device',
        };
        LocalUser::get()->update([$column => $device->id]);

        return back()->with('success', $label.' set to '.$device->name.' for new syncs');
    }
}
