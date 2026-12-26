<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddonController extends Controller
{
    public function index(Request $request): View
    {
        $query = Addon::with('vehicle')
            ->orderByDesc('is_mandatory')
            ->orderByDesc('is_delivery_fee')
            ->orderByDesc('is_insurance')
            ->orderBy('name');

        if ($request->input('filter') === 'insurance') {
            $query->where('is_insurance', true);
        } elseif ($request->input('filter') === 'vehicle') {
            $query->whereNotNull('vehicle_id');
        } elseif ($request->input('filter') === 'global') {
            $query->whereNull('vehicle_id');
        }

        return view('admin.addons.index', [
            'addons' => $query->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.addons.form', [
            'addon' => new Addon(['pricing_type' => 'per_day', 'applies_to_scope' => 'all', 'is_active' => true]),
            'vehicles' => Vehicle::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAddon($request);

        Addon::create($validated);

        return redirect()->route('admin.addons.index')->with('success', 'Add-on created.');
    }

    public function edit(Addon $addon): View
    {
        return view('admin.addons.form', [
            'addon' => $addon,
            'vehicles' => Vehicle::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Addon $addon): RedirectResponse
    {
        $validated = $this->validateAddon($request);

        $addon->update($validated);

        return redirect()->route('admin.addons.index')->with('success', 'Add-on updated.');
    }

    public function toggle(Addon $addon): RedirectResponse
    {
        $addon->update(['is_active' => ! $addon->is_active]);

        return back()->with('success', 'Add-on status updated.');
    }

    public function destroy(Addon $addon): RedirectResponse
    {
        $addon->delete();

        return redirect()->route('admin.addons.index')->with('success', 'Add-on deleted.');
    }

    private function validateAddon(Request $request): array
    {
        $validated = $request->validate([
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'applies_to_scope' => ['nullable', 'in:all,four_wheels,motorcycle'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'pricing_type' => ['required', 'in:per_day,flat'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['vehicle_id'] = ! empty($validated['vehicle_id']) ? $validated['vehicle_id'] : null;
        $validated['applies_to_scope'] = $validated['applies_to_scope'] ?? 'all';
        $validated['is_insurance'] = $request->boolean('is_insurance');
        $validated['is_delivery_fee'] = $request->boolean('is_delivery_fee');
        $validated['is_mandatory'] = $validated['is_delivery_fee'] ? false : $request->boolean('is_mandatory');
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
