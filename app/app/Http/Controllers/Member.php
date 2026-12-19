<?php

namespace App\Http\Controllers;

use App\Maintenance;
use Closure;
use Illuminate\Http\Request;

class Member
{
    public function handle(Request $r, Closure $next, string $role = 'any')
    {
        $user = $r->user();
        abort_unless($user->active && $user->email_verified_at && ($role !== 'admin' || $user->admin), 403);
        if ($r->isMethod('GET')) {
            Maintenance::runOnVisit();
        }

        return $next($r);
    }
}
