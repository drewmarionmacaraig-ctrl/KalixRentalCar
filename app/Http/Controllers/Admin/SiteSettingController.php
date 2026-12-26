<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_mode' => ['nullable', 'boolean'],
            'maintenance_title' => ['nullable', 'string', 'max:160'],
            'maintenance_message' => ['nullable', 'string', 'max:1000'],
            'maintenance_eta' => ['nullable', 'string', 'max:120'],
        ]);

        $settings = SiteSetting::current();
        $enableMaintenance = $request->boolean('maintenance_mode');

        $settings->update([
            'maintenance_mode' => $enableMaintenance,
            'maintenance_title' => trim((string) ($validated['maintenance_title'] ?? '')) ?: SiteSetting::DEFAULT_TITLE,
            'maintenance_message' => trim((string) ($validated['maintenance_message'] ?? '')) ?: SiteSetting::DEFAULT_MESSAGE,
            'maintenance_eta' => trim((string) ($validated['maintenance_eta'] ?? '')) ?: null,
        ]);

        if (! $enableMaintenance) {
            $request->session()->forget('admin_maintenance_preview');
        }

        return back()->with(
            'success',
            $enableMaintenance
                ? 'Maintenance Break is now ON. Public visitors now see the maintenance page.'
                : 'Maintenance Break is now OFF. Your website is back LIVE!'
        );
    }
}
