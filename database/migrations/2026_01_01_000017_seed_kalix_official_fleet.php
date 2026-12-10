<?php

use App\Models\Addon;
use App\Models\Vehicle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $fleet = [
            ['name' => 'Honda Beat V3', 'year' => '2026', 'category' => 'Motorcycle', 'fuel_type' => 'Gasoline', 'daily_rate' => 450],
            ['name' => 'Honda Click V3', 'year' => '2026', 'category' => 'Motorcycle', 'fuel_type' => 'Gasoline', 'daily_rate' => 600],
            ['name' => 'Honda ADV', 'year' => '2026', 'category' => 'Motorcycle', 'fuel_type' => 'Gasoline', 'daily_rate' => 850],
            ['name' => 'Yamaha Aerox', 'year' => '2026', 'category' => 'Motorcycle', 'fuel_type' => 'Gasoline', 'daily_rate' => 750],
            ['name' => 'Toyota Wigo CVT AT', 'year' => '2026', 'category' => 'Hatchback', 'fuel_type' => 'Gasoline', 'daily_rate' => 1300, 'featured' => true, 'insurance' => 500],
            ['name' => 'Toyota Vios CVT AT', 'year' => '2026', 'category' => 'Sedan', 'fuel_type' => 'Gasoline', 'daily_rate' => 1500, 'featured' => true, 'insurance' => 700],
            ['name' => 'MG ZST AT w/ Sunroof', 'year' => '2026', 'category' => 'Car', 'fuel_type' => 'Gasoline', 'daily_rate' => 1800],
            ['name' => 'Toyota Raize', 'year' => '2026', 'category' => 'Car', 'fuel_type' => 'Gasoline', 'daily_rate' => 1600],
            ['name' => 'Toyota Zenix V AT', 'year' => '2026', 'category' => 'MPUV', 'fuel_type' => 'Gasoline', 'daily_rate' => 2700, 'featured' => true, 'insurance' => 1300],
            ['name' => 'Toyota Avanza AT', 'year' => '2026', 'category' => 'MPUV', 'fuel_type' => 'Gasoline', 'daily_rate' => 2200, 'insurance' => 900],
            ['name' => 'Toyota Innova', 'year' => '2026', 'category' => 'MPUV', 'fuel_type' => 'Diesel', 'daily_rate' => 2500],
            ['name' => 'Mitsubishi Xpander GLS', 'year' => '2026', 'category' => 'MPUV', 'fuel_type' => 'Gasoline', 'daily_rate' => 2500],
            ['name' => 'Toyota Rush', 'year' => '2026', 'category' => 'MPUV', 'fuel_type' => 'Gasoline', 'daily_rate' => 2500],
            ['name' => 'Toyota Fortuner', 'year' => '2026', 'category' => 'SUV', 'fuel_type' => 'Diesel', 'daily_rate' => 3500],
            ['name' => 'Mitsubishi Montero', 'year' => '2026', 'category' => 'SUV', 'fuel_type' => 'Diesel', 'daily_rate' => 3300],
            ['name' => 'Ford Everest Trend 4x2', 'year' => '2026', 'category' => 'SUV', 'fuel_type' => 'Diesel', 'daily_rate' => 3500],
            ['name' => 'Ford Everest Titanium 4x4 w/ Sunroof', 'year' => '2026', 'category' => 'SUV', 'fuel_type' => 'Diesel', 'daily_rate' => 4000],
            ['name' => 'Toyota Hiace Commuter Deluxe MT (Longnose)', 'year' => '2026', 'category' => 'Van', 'fuel_type' => 'Diesel', 'daily_rate' => 3500],
            ['name' => 'Toyota Hiace Commuter Deluxe AT', 'year' => '2026', 'category' => 'Van', 'fuel_type' => 'Diesel', 'daily_rate' => 4000],
            ['name' => 'Flat Nose Manual', 'year' => '2026', 'category' => 'Van', 'fuel_type' => 'Diesel', 'daily_rate' => 3300],
            ['name' => 'Nissan Urvan Premium', 'year' => '2026', 'category' => 'Van', 'fuel_type' => 'Diesel', 'daily_rate' => 3500],
            ['name' => 'Toyota Hilux 4x2', 'year' => '2026', 'category' => 'Pick-up', 'fuel_type' => 'Diesel', 'daily_rate' => 2800],
            ['name' => 'Toyota Hilux 4x4', 'year' => '2026', 'category' => 'Pick-up', 'fuel_type' => 'Diesel', 'daily_rate' => 3500],
            ['name' => 'Ford Ranger 4x2', 'year' => '2026', 'category' => 'Pick-up', 'fuel_type' => 'Diesel', 'daily_rate' => 3300],
            ['name' => 'Ford Ranger 4x4', 'year' => '2026', 'category' => 'Pick-up', 'fuel_type' => 'Diesel', 'daily_rate' => 3500],
            ['name' => 'Nissan Navara Calibre', 'year' => '2026', 'category' => 'Pick-up', 'fuel_type' => 'Diesel', 'daily_rate' => 2800],
        ];

        $insuranceDescription = "₱200,000 Insurance Coverage – Provides coverage of up to ₱200,000, depending on the vehicle's passenger capacity.\n"
            . "How It Works: This insurance provides additional protection in case of an accident. However, please note that the participation fee and applicable deductibles remain your responsibility. Additionally, if the vehicle is unable to operate and remains unused for several days due to an accident, 20% of the daily rental rate will still be charged for each affected day.\n"
            . "Why Is It Important? Having premium insurance gives you added peace of mind and financial protection. In case of an accident involving significant expenses, the insurance can provide up to ₱200,000 in coverage, subject to the policy's terms and conditions.";

        foreach ($fleet as $item) {
            $vehicle = Vehicle::withoutGlobalScopes()->where('name', $item['name'])->first();

            if (! $vehicle) {
                $baseSlug = Str::slug($item['name']);
                $slug = Vehicle::withoutGlobalScopes()->where('slug', $baseSlug)->exists()
                    ? $baseSlug . '-' . Str::lower(Str::random(4))
                    : $baseSlug;

                $vehicle = Vehicle::create([
                    'name' => $item['name'],
                    'slug' => $slug,
                    'year' => $item['year'],
                    'category' => $item['category'],
                    'fuel_type' => $item['fuel_type'],
                    'daily_rate' => $item['daily_rate'],
                    'status' => 'available',
                    'is_featured' => $item['featured'] ?? false,
                ]);
            }

            if ($item['name'] === 'Honda ADV') {
                Addon::firstOrCreate(
                    ['vehicle_id' => $vehicle->id, 'name' => 'Top Box'],
                    [
                        'description' => 'Rear storage top box for Honda ADV.',
                        'pricing_type' => 'per_day',
                        'price' => 200.00,
                        'is_insurance' => false,
                        'is_active' => true,
                    ]
                );
            }

            if (! empty($item['insurance'])) {
                Addon::firstOrCreate(
                    ['vehicle_id' => $vehicle->id, 'is_insurance' => true],
                    [
                        'name' => 'Premium Insurance',
                        'description' => $insuranceDescription,
                        'pricing_type' => 'per_day',
                        'price' => $item['insurance'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        // Keep seeded fleet intact on rollback
    }
};
