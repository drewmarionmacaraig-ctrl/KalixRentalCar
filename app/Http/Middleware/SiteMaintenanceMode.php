<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SiteMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        // Always keep Admin portal, health check, and robots.txt accessible
        if ($request->is('admin') || $request->is('admin/*') || $request->is('up') || $request->is('robots.txt')) {
            return $next($request);
        }

        $settings = SiteSetting::current();

        if (! $settings->maintenance_mode) {
            return $next($request);
        }

        // Allow logged-in Admin to preview the live public site when ?preview=1 is used
        if (Auth::check()) {
            if ($request->query('preview') === '1') {
                $request->session()->put('admin_maintenance_preview', true);
            } elseif ($request->query('preview') === '0') {
                $request->session()->forget('admin_maintenance_preview');
            }

            if ($request->session()->get('admin_maintenance_preview', false)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $settings->maintenance_title ?: SiteSetting::DEFAULT_TITLE,
                'maintenance' => true,
            ], 503)->header('Retry-After', '3600');
        }

        return response()
            ->view('maintenance', [
                'siteSettings' => $settings,
            ], 503)
            ->header('Retry-After', '3600');
    }
}
