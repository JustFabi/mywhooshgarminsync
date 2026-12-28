<?php
namespace App\Http\Controllers;
use App\Support\SyncScheduler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class SchedulerController extends Controller {
    public function update(Request $request): RedirectResponse {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'interval_minutes' => ['required', 'integer', Rule::in(SyncScheduler::INTERVALS)],
        ]);
        SyncScheduler::configure((bool) $data['enabled'], (int) $data['interval_minutes']);
        return back()->with('success', 'Sync scheduler updated: '.($data['enabled'] ? 'every '.$data['interval_minutes'].' minutes' : 'disabled').'.');
    }
    public function run(): RedirectResponse {
        $r = SyncScheduler::run(force: true);
        return back()->with($r['status'] === 'ok' ? 'success' : 'error', 'Sync '.$r['status'].': '.$r['message']);
    }
}
