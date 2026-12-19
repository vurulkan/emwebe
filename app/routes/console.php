<?php

use App\Maintenance;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Process;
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

Artisan::command('emwebe:report {month} {--external=0} {--duplicates=0}', function (): int {
    $month = $this->argument('month');
    $external = $this->option('external');
    $duplicates = $this->option('duplicates');
    if (! preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month) || ! ctype_digit($external) || ! ctype_digit($duplicates) || $duplicates > $external) {
        $this->error('Use YYYY-MM and cumulative external and overlapping counts, with overlaps no greater than external events.');

        return 1;
    }
    $path = "reports/usage-$month.csv";
    Maintenance::export($path, Maintenance::report($month, (int) $external, (int) $duplicates));
    $this->info($path);

    return 0;
})->purpose('Export monthly guest requests and cumulative project progress');

Artisan::command('emwebe:inventory {--online}', function (): void {
    $path = 'reports/inventory-'.today()->toDateString().'.csv';
    Maintenance::export($path, Maintenance::inventory($this->option('online')));
    $this->info($path);
})->purpose('List publications, missing files and permission issues. Use --online for Padlet and YouTube checks.');
