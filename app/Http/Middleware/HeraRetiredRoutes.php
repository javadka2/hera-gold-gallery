<?php

namespace App\Http\Middleware;

use App\Support\HeraRetiredFeatures;
use Closure;
use Illuminate\Http\Request;

class HeraRetiredRoutes
{
    public function handle(Request $request, Closure $next)
    {
        abort_if(HeraRetiredFeatures::denied((string) $request->route()?->getName()), 404);

        $user = $request->is('api/*') ? $request->user('sanctum') : $request->user();
        if ($user && HeraRetiredFeatures::demoEmail($user->email) && ! $request->routeIs('login', 'logout', 'impersonation.leave')) {
            abort(403);
        }

        return $next($request);
    }
}
