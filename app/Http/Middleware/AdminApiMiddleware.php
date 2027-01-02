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

        $admin = $adminId ? Admin::query()->find($adminId) : null;

        if (! $admin) {
            $request->session()->forget('admin_id');

            return response()->json([
                'message' => 'Unauthorized admin access.',
            ], 401);
        }

        if ($admin->role !== Admin::ROLE_OWNER) {
            return response()->json([
                'message' => 'Owner access is required.',
            ], 403);
        }

        return $next($request);
    }
}
