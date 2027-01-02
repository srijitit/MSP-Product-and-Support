<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminSessionMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminId = $request->session()->get('admin_id');

        $admin = $adminId ? Admin::query()->find($adminId) : null;

        if (! $admin || ! in_array($admin->role, Admin::ROLES, true)) {
            $request->session()->forget('admin_id');
            $request->session()->forget(['admin_role', 'admin_name']);

            return redirect()->route('admin.login');
        }

        $request->session()->put([
            'admin_role' => $admin->role,
            'admin_name' => $admin->name,
        ]);

        return $next($request);
    }
}
