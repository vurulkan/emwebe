<?php

namespace App\Http\Controllers;

use App\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    public function index(): Response
    {
        $tasks = DB::table('maintenance_tasks')->orderByRaw('due IS NULL')->orderBy('due')->orderBy('id')->paginate(15);
        $checks = DB::table('maintenance_checks')->whereIn('task_id', $tasks->pluck('id'))->orderByDesc('id')->get()->groupBy('task_id');
        $platforms = DB::table('platform_counts')->orderByDesc('month')->orderBy('platform')->limit(24)->get();

        return response()->view('maintenance', compact('tasks', 'checks', 'platforms'))->header('Cache-Control', 'private, no-store');
    }

    public function scan(): RedirectResponse
    {
        $count = Maintenance::import(Maintenance::inventory(false));

        return redirect('/portal/maintenance')->with('status', __('New or reopened inventory tasks: :count.', ['count' => $count]));
    }

    public function platform(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform' => 'required|string|max:100',
            'month' => ['required', 'date_format:Y-m', 'before_or_equal:'.today()->format('Y-m')],
            'events' => 'required|integer|min:0|max:2147483647',
            'duplicates' => 'required|integer|min:0|lte:events',
            'source' => 'required|string|max:500',
        ], [
            'month.before_or_equal' => __('Record totals for the current or an earlier month.'),
            'duplicates.lte' => __('Overlapping events cannot exceed the platform total.'),
        ]);
        DB::table('platform_counts')->upsert(
            [['platform' => trim($data['platform']), 'month' => $data['month'], 'events' => $data['events'], 'duplicates' => $data['duplicates'], 'source' => $data['source'], 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]],
            ['platform', 'month'],
            ['events', 'duplicates', 'source', 'user_id', 'updated_at'],
        );

        return redirect('/portal/maintenance#platforms')->with('status', __('Platform total saved.'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $task = DB::table('maintenance_tasks')->find($id);
        abort_unless($task, 404);
        $complete = $request->input('action') === 'complete';
        $data = $request->validate([
            'action' => 'required|in:plan,complete',
            'owner' => 'required|string|max:100',
            'version' => 'required|integer',
            'due' => [Rule::requiredIf(! $complete || $task->recurring), 'nullable', 'date_format:Y-m-d', Rule::when($complete, 'after:today')],
            'notes' => [Rule::requiredIf($complete), 'prohibited_if:action,plan', 'nullable', 'string', 'max:1500'],
        ]);
        DB::transaction(function () use ($request, $id, $data, $complete): void {
            $due = $data['due'] ?? null;
            $changed = DB::table('maintenance_tasks')->where('id', $id)->where('version', $data['version'])->update([
                'owner' => $data['owner'], 'due' => $due, 'version' => DB::raw('version + 1'),
            ]);
            abort_unless($changed, 409, __('Task changed. Reload the register before saving.'));
            if ($complete) {
                DB::table('maintenance_checks')->insert([
                    'task_id' => $id, 'user_id' => $request->user()->id, 'owner' => $data['owner'],
                    'notes' => $data['notes'], 'checked_at' => now(), 'next_due' => $due,
                ]);
            }
        });

        return redirect('/portal/maintenance')->with('status', __($complete ? 'Check recorded.' : 'Plan updated.'));
    }
}
