<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetTimezone
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check()) {
            $user  = auth()->user();
            $owner = $user->isOwner() ? $user : $user->owner;
            $tz    = $owner?->timezone ?? config('app.timezone');

            if ($tz && $tz !== date_default_timezone_get()) {
                date_default_timezone_set($tz);
            }
        }

        return $next($request);
    }
}
