<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminApiMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminId = $request->session()->get('admin_id');

        if (! $adminId || ! Admin::query()->whereKey($adminId)->exists()) {
            $request->session()->forget('admin_id');

            return response()->json([
                'message' => 'Unauthorized admin access.',
            ], 401);
        }

        return $next($request);
    }
}
