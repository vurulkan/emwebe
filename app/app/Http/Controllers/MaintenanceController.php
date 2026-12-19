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

        return response()->view('maintenance', compact('tasks', 'checks'))->header('Cache-Control', 'private, no-store');
    }

    public function scan(): RedirectResponse
    {
        $count = 0;
        foreach (Maintenance::inventory(false) as $row) {
            [, $post, , , $path, $check, $result] = $row;
            if (! str_starts_with($result, 'review') && $result !== 'missing publication') {
                continue;
            }
            $source = "inventory/$post/$check/$result";
            $count += DB::table('maintenance_tasks')->insertOrIgnore([
                'source' => $source,
                'title' => trim("$check / $result $path"),
                'owner' => 'Publishing lead',
                'due' => today()->toDateString(),
            ]);
            if (! in_array($result, ['review offline', 'review manually'], true)) {
                $count += DB::table('maintenance_tasks')->where('source', $source)->whereNull('due')->update(['due' => today()->toDateString(), 'version' => DB::raw('version + 1')]);
            }
        }

        return redirect('/portal/maintenance')->with('status', "$count new or reopened inventory tasks.");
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
            abort_unless($changed, 409, 'Task changed. Reload the register before saving.');
            if ($complete) {
                DB::table('maintenance_checks')->insert([
                    'task_id' => $id, 'user_id' => $request->user()->id, 'owner' => $data['owner'],
                    'notes' => $data['notes'], 'checked_at' => now(), 'next_due' => $due,
                ]);
            }
        });

        return redirect('/portal/maintenance')->with('status', $complete ? 'Check recorded.' : 'Plan updated.');
    }
}
