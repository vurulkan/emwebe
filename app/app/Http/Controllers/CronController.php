<?php

namespace App\Http\Controllers;

use App\Maintenance;
use Illuminate\Http\Response;

/**
 * Lets any hosting panel's URL task, or an external pinger, trigger due maintenance work.
 * The work runs after the response is sent, with the web server's PHP version and file permissions.
 */
class CronController extends Controller
{
    public function __invoke(string $token): Response
    {
        $expected = (string) config('auth.cron_token');
        abort_if(strlen($expected) < 32 || ! hash_equals($expected, $token), 404);
        if (Maintenance::due()) {
            Maintenance::runAfterResponse();
        }

        return response('Accepted', 202, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
    }
}
