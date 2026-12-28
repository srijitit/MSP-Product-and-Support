<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminApiMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (! session()->has('admin_id')) {
            return response()->json([
                'message' => 'Unauthorized admin access.',
            ], 401);
        }

        return $next($request);
    }
}
