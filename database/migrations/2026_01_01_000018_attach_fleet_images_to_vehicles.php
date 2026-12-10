<?php

use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $mapping = [
            'Honda Beat V3' => 'images/fleet/honda-beat-v3.jpg',
            'Honda Click V3' => 'images/fleet/honda-click-v3.jpg',
            'Honda ADV' => 'images/fleet/honda-adv.jpg',
            'Yamaha Aerox' => 'images/fleet/yamaha-aerox.jpg',
            'Toyota Wigo CVT AT' => 'images/fleet/toyota-wigo.webp',
            'MG ZST AT w/ Sunroof' => 'images/fleet/mg-zst.jpg',
            'Toyota Raize' => 'images/fleet/toyota-raize.jpg',
            'Toyota Zenix V AT' => 'images/fleet/toyota-zenix.jpg',
            'Toyota Avanza AT' => 'images/fleet/toyota-avanza.jpg',
            'Toyota Innova' => 'images/fleet/toyota-innova.jpg',
            'Mitsubishi Xpander GLS' => 'images/fleet/mitsubishi-xpander-gls.jpg',
            'Toyota Rush' => 'images/fleet/toyota-rush.jpg',
            'Toyota Fortuner' => 'images/fleet/toyota-fortuner.png',
            'Ford Everest Trend 4x2' => 'images/fleet/ford-everest-trend.jpg',
            'Ford Everest Titanium 4x4 w/ Sunroof' => 'images/fleet/ford-everest-titanium.jpg',
            'Flat Nose Manual' => 'images/fleet/flat-nose.jpg',
        ];

        foreach ($mapping as $name => $path) {
            $vehicle = Vehicle::withoutGlobalScopes()->where('name', $name)->first();
            if ($vehicle && empty($vehicle->primary_image_path)) {
                $vehicle->update(['primary_image_path' => $path]);
            }

            if ($name === 'Toyota Raize' && $vehicle) {
                VehicleImage::firstOrCreate(
                    ['vehicle_id' => $vehicle->id, 'image_path' => 'images/fleet/toyota-raize-side.jpg'],
                    ['sort_order' => 1]
                );
            }
        }
    }

    public function down(): void
    {
        // Keep vehicle images intact on rollback
    }
};
