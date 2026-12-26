<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Vehicle::query()
            ->withCount([
                'bookings as rented_units_count' => fn ($q) => $q->where('status', 'rented'),
                'bookings as reserved_units_count' => fn ($q) => $q->whereIn('status', ['payment_submitted', 'confirmed']),
            ])
            ->orderBy('name');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $s = $request->string('search')->toString();
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('year', 'like', "%{$s}%")
                    ->orWhere('category', 'like', "%{$s}%")
                    ->orWhere('fuel_type', 'like', "%{$s}%");
            });
        }

        return view('admin.vehicles.index', [
            'vehicles' => $query->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.vehicles.form', array_merge([
            'vehicle' => new Vehicle([
                'status' => 'available',
                'year' => '2025-2026',
                'category' => 'Hatchback',
                'fuel_type' => 'Gasoline',
                'units_count' => 1,
            ]),
        ], $this->getFormOptions()));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateVehicle($request);
        $validated['slug'] = Str::slug($validated['name'] . '-' . Str::lower(Str::random(5)));
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('primary_image')) {
            $validated['primary_image_path'] = $request->file('primary_image')->store('vehicles', 'public');
        }

        $vehicle = Vehicle::create($validated);

        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $idx => $file) {
                VehicleImage::create([
                    'vehicle_id' => $vehicle->id,
                    'image_path' => $file->store('vehicles', 'public'),
                    'sort_order' => $idx,
                ]);
            }
        }

        return redirect()->route('admin.vehicles.index')->with('success', 'Vehicle added successfully.');
    }

    public function edit(Vehicle $vehicle): View
    {
        $vehicle->load('images');

        return view('admin.vehicles.form', array_merge([
            'vehicle' => $vehicle,
        ], $this->getFormOptions()));
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $this->validateVehicle($request);
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('primary_image')) {
            $validated['primary_image_path'] = $request->file('primary_image')->store('vehicles', 'public');
        }

        $vehicle->update($validated);

        if ($request->hasFile('gallery_images')) {
            $nextOrder = ($vehicle->images()->max('sort_order') ?? 0) + 1;
            foreach ($request->file('gallery_images') as $file) {
                VehicleImage::create([
                    'vehicle_id' => $vehicle->id,
                    'image_path' => $file->store('vehicles', 'public'),
                    'sort_order' => $nextOrder++,
                ]);
            }
        }

        return redirect()->route('admin.vehicles.index')->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $activeCodes = $vehicle->bookings()
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->pluck('booking_code');

        if ($activeCodes->isNotEmpty()) {
            return back()->withErrors([
                'vehicle' => "Cannot delete {$vehicle->name} because it has active booking(s): " . $activeCodes->implode(', ') . '. Cancel or complete them first, or set the vehicle status to Maintenance.',
            ]);
        }

        $vehicle->delete();

        return redirect()->route('admin.vehicles.index')->with('success', 'Vehicle removed.');
    }

    private function validateVehicle(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'year' => ['required', 'string', 'max:40'],
            'category' => ['required', 'string', 'max:40'],
            'fuel_type' => ['required', 'string', 'max:30'],
            'daily_rate' => ['required', 'numeric', 'min:100'],
            'units_count' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['required', 'in:available,rented,maintenance'],
            'description' => ['nullable', 'string', 'max:2000'],
            'primary_image' => ['nullable', 'image', 'max:20480'],
            'gallery_images.*' => ['nullable', 'image', 'max:20480'],
        ]);
    }

    private function getFormOptions(): array
    {
        $categories = collect(['Motorcycle', 'Hatchback', 'Sedan', 'Car', 'MPUV', 'SUV', 'Van', 'Pick-up'])
            ->merge(Vehicle::query()->distinct()->pluck('category'))
            ->filter()
            ->unique()
            ->values();

        $fuelTypes = collect(['Gasoline', 'Diesel', 'Hybrid', 'Electric'])
            ->merge(Vehicle::query()->distinct()->pluck('fuel_type'))
            ->filter()
            ->unique()
            ->values();

        return [
            'categories' => $categories,
            'fuelTypes' => $fuelTypes,
        ];
    }
}
