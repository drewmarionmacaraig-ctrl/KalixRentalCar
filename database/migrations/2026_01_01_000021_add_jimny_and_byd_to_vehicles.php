<?php

use App\Models\Vehicle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $newVehicles = [
            [
                'name' => 'Jimny 3 door',
                'year' => '2026',
                'category' => 'SUV',
                'fuel_type' => 'Gasoline',
                'daily_rate' => 3500.00,
                'units_count' => 1,
                'primary_image_path' => 'images/fleet/suzuki-jimny-3-door.jpg',
            ],
            [
                'name' => 'Jimny 5 doors',
                'year' => '2026',
                'category' => 'SUV',
                'fuel_type' => 'Gasoline',
                'daily_rate' => 4000.00,
                'units_count' => 1,
                'primary_image_path' => 'images/fleet/suzuki-jimny-5-doors.webp',
            ],
            [
                'name' => 'BYD SEAL 5 w sunroof',
                'year' => '2026',
                'category' => 'Sedan',
                'fuel_type' => 'Hybrid',
                'daily_rate' => 2800.00,
                'units_count' => 1,
                'primary_image_path' => 'images/fleet/byd-seal-5-dmi-premium.jpg',
            ],
        ];

        foreach ($newVehicles as $item) {
            if (Vehicle::withoutGlobalScopes()->where('name', $item['name'])->exists()) {
                continue;
            }

            $baseSlug = Str::slug($item['name']);
            $slug = Vehicle::withoutGlobalScopes()->where('slug', $baseSlug)->exists()
                ? $baseSlug . '-' . Str::lower(Str::random(4))
                : $baseSlug;

            Vehicle::create([
                'name' => $item['name'],
                'slug' => $slug,
                'year' => $item['year'],
                'category' => $item['category'],
                'fuel_type' => $item['fuel_type'],
                'daily_rate' => $item['daily_rate'],
                'units_count' => $item['units_count'],
                'status' => 'available',
                'primary_image_path' => $item['primary_image_path'],
            ]);
        }
    }

    public function down(): void
    {
        // Keep vehicles intact on rollback
    }
};
