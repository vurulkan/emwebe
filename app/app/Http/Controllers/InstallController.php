<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class InstallController extends Controller
{
    public function __invoke(Request $request)
    {
        $token = (string) config('auth.setup_token');
        $marker = storage_path('app/installed');
        abort_if(strlen($token) < 32 || is_file($marker), 404);
        $form = fn ($message = '', $status = 200) => response()->view('install', compact('message'), $status, ['Cache-Control' => 'no-store', 'X-Frame-Options' => 'DENY']);
        if (! $request->isMethod('post')) {
            return $form();
        }
        if (! hash_equals($token, (string) $request->post('token'))) {
            return $form('Check the installation key in your private configuration.', 403);
        }
        $input = Validator::make($request->post(), ['name' => 'required|string|max:100', 'email' => 'required|email|max:254', 'password' => 'required|string|confirmed|min:12|max:72']);
        if ($input->fails()) {
            return $form($input->errors()->first(), 422);
        }
        $lock = fopen(storage_path('app/install.lock'), 'c+');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return $form('Installation is already running.', 409);
        }
        try {
            clearstatcache();
            if (is_file($marker)) {
                return $form('Already installed.', 409);
            }
            $tables = Schema::getTableListing();
            $db = hash('sha256', config('database.default').'|'.DB::connection()->getConfig('host').'|'.DB::connection()->getDatabaseName().'|'.$token);
            if ($tables && (! hash_equals($db, stream_get_contents($lock)) || (Schema::hasTable('users') && DB::table('users')->exists()))) {
                return $form('Choose an empty database. Existing data was left untouched.', 409);
            }
            rewind($lock);
            ftruncate($lock, 0);
            fwrite($lock, $db);
            fflush($lock);
            if (Artisan::call('migrate', ['--force' => true]) !== 0) {
                throw new RuntimeException('Migration failed.');
            }
            DB::transaction(function () use ($input) {
                (new DatabaseSeeder)->run();
                $admin = new User($input->validated());
                $admin->admin = true;
                $admin->active = true;
                $admin->email_verified_at = now();
                $admin->save();
            });
            file_put_contents($marker, now()->toIso8601String());

            return redirect('/login');
        } catch (Throwable $e) {
            report($e);

            return $form('Installation failed. Check the database settings, PHP permissions and private logs.', 500);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
