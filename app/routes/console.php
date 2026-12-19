<?php

use App\Maintenance;
use App\Models\User;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('emwebe:media-check', function () {
    if (! app()->environment('local')) {
        return 1;
    }
    $id = (string) Str::uuid();
    dispatch(function () use ($id) {
        $disk = Storage::disk('local');
        $dir = "checks/$id";
        $disk->makeDirectory($dir);
        $src = $disk->path("$dir/input.mp4");
        $dest = $disk->path("$dir/output.mp4");
        Process::run(['ffmpeg', '-y', '-f', 'lavfi', '-i', 'testsrc2=size=1280x720:rate=30', '-t', '3', '-c:v', 'libx264', '-preset', 'ultrafast', $src])->throw();
        $start = microtime(true);
        Process::run(['ffmpeg', '-y', '-i', $src, '-vf', 'scale=-2:480', '-c:v', 'libx264', '-movflags', '+faststart', $dest])->throw();
        $elapsed = round(microtime(true) - $start, 3);
        $probe = Process::run(['ffprobe', '-v', 'error', '-show_entries', 'stream=codec_name,width,height,duration', '-of', 'json', $dest])->throw();
        $disk->put("$dir/report.json", json_encode(['input' => filesize($src), 'output' => filesize($dest), 'seconds' => $elapsed, 'probe' => json_decode($probe->output())]));
        $disk->delete(["$dir/input.mp4", "$dir/output.mp4"]);
    });
    $this->info("storage/app/private/checks/$id/report.json");
})->purpose('Check the local queue and FFmpeg with synthetic footage');

Artisan::command('emwebe:admin', function () {
    $email = strtolower(trim($this->ask('Administrator email')));
    validator(['email' => $email], ['email' => 'required|email|unique:users|max:254'])->validate();
    $user = new User(['email' => $email, 'name' => $this->ask('Name'), 'password' => Str::random(60)]);
    $user->admin = true;
    $user->save();
    Password::sendResetLink(['email' => $email]);
    $this->info('Invitation sent. Check the configured mailbox.');
});

Artisan::command('emwebe:report {month?} {--external=} {--duplicates=}', function (): int {
    $month = $this->argument('month') ?? today()->subMonthNoOverflow()->format('Y-m');
    $external = $this->option('external');
    $duplicates = $this->option('duplicates') ?? ($external === null ? null : '0');
    $valid = preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month)
        && ($external === null ? $duplicates === null : ctype_digit($external) && ctype_digit($duplicates) && $duplicates <= $external);
    if (! $valid) {
        $this->error('Use YYYY-MM. Omit --external to use recorded platform totals, or give cumulative external and overlapping counts with overlaps no greater than external events.');

        return 1;
    }
    $path = "reports/usage-$month.csv";
    Maintenance::export($path, Maintenance::report($month, $external === null ? null : (int) $external, $duplicates === null ? null : (int) $duplicates));
    $this->info($path);

    return 0;
})->purpose('Export monthly guest requests and cumulative project progress. Defaults to the previous month.');

Artisan::command('emwebe:inventory {--online} {--import}', function (): void {
    $path = 'reports/inventory-'.today()->toDateString().'.csv';
    $rows = iterator_to_array(Maintenance::inventory($this->option('online')), false);
    Maintenance::export($path, $rows);
    $this->info($path);
    if ($this->option('import')) {
        $this->info(Maintenance::import(array_slice($rows, 1)).' new or reopened inventory tasks.');
    }
})->purpose('List publications, missing files and permission issues. Use --online for link checks and --import to update the maintenance register.');

Artisan::command('emwebe:reminders {--days=7}', function (): int {
    $tasks = Maintenance::upcoming((int) $this->option('days'));
    $admins = User::where('admin', true)->where('active', true)->pluck('email');
    if ($tasks->isEmpty() || $admins->isEmpty()) {
        $this->info('No reminders to send.');

        return 0;
    }
    $today = today()->toDateString();
    $lines = $tasks->map(fn ($task) => ($task->due < $today ? 'Overdue ' : 'Due ').$task->due.' · '.$task->owner.' · '.$task->title);
    $body = "Maintenance tasks that need attention:\n\n".$lines->implode("\n")."\n\nOpen ".url('/portal/maintenance').' to record each check and set the next date.';
    try {
        foreach ($admins as $email) {
            Mail::raw($body, fn (Message $message) => $message->to($email)->subject('EmWeBe maintenance: '.$tasks->count().' task(s) due'));
        }
    } catch (Throwable $e) {
        report($e);
        $this->error('Reminder email failed. Check the mail settings.');

        return 1;
    }
    $this->info('Sent '.$tasks->count().' task(s) to '.$admins->count().' administrator(s).');

    return 0;
})->purpose('Email active administrators about overdue and upcoming maintenance tasks');

Schedule::command('emwebe:report')->monthlyOn(1, '03:00')->withoutOverlapping(60);
Schedule::command('emwebe:inventory --online --import')->monthlyOn(1, '04:00')->withoutOverlapping(60);
Schedule::command('emwebe:reminders')->weeklyOn(1, '07:00')->withoutOverlapping(60);
