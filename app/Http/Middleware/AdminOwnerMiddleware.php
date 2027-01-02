<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOwnerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('admin_role') !== 'owner') {
            abort(403, 'Owner access is required.');
        }

        return $next($request);
    }
}
