<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminPanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $legacyRoles = ['Admin', 'Area_Manager', 'Branch_Manager', 'SR', 'Technician', 'Trainee', 'Lead_Collector'];

        if ($user && (in_array($user->role, $legacyRoles, true) || $user->can('dashboard'))) {
            return $next($request);
        }

        abort(403, 'Unauthorized action.');
    }
}
