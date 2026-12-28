<?php
namespace App\Http\Controllers;
use App\Models\Activity;
use App\Models\Device;
use App\Support\ConnectionState;
use App\Support\GarminDevices;
use App\Support\LocalUser;
use App\Support\PerSportDevice;
use App\Support\SyncScheduler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SetupController extends Controller
{
    public function index(): Response
    {
        $user = LocalUser::get();
        GarminDevices::seed();
        $sel = PerSportDevice::selections($user);
        return Inertia::render('Setup', [
            'mywhoosh' => ConnectionState::myWhoosh($user),
            'garmin' => ConnectionState::garmin($user),
            'sportMode' => $user->sport_mode ?? 'both',
            'devices' => Device::query()->orderBy('name')->get(['id','name','product_id'])
                ->map(fn (Device $d) => ['id'=>$d->id,'name'=>$d->name,'product_id'=>(int)$d->product_id]),
            'selectedRide' => $sel['cycling']?->id,
            'selectedRun' => $sel['running']?->id,
            'scheduler' => SyncScheduler::state(),
            'stats' => [
                'total' => Activity::query()->where('user_id',$user->id)->count(),
                'synced' => Activity::query()->where('user_id',$user->id)->where('status',Activity::STATUS_SYNCED)->count(),
                'pending' => Activity::query()->where('user_id',$user->id)->where('status',Activity::STATUS_PENDING)->count(),
            ],
        ]);
    }
    public function sportMode(Request $request): RedirectResponse
    {
        $data = $request->validate(['sport_mode' => 'required|in:ride,run,both']);
        LocalUser::get()->update(['sport_mode' => $data['sport_mode']]);
        return back()->with('success', 'Sport mode saved');
    }
}
