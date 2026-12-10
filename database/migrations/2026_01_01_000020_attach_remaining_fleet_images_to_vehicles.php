<?php

use App\Models\Vehicle;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $mapping = [
            'Toyota Vios CVT AT' => 'images/fleet/toyota-vios.jpg',
            'Mitsubishi Montero' => 'images/fleet/mitsubishi-montero.jpg',
            'Toyota Hiace Commuter Deluxe MT (Longnose)' => 'images/fleet/toyota-hiace-commuter.jpg',
            'Toyota Hiace Commuter Deluxe AT' => 'images/fleet/toyota-hiace-commuter.jpg',
            'Nissan Urvan Premium' => 'images/fleet/nissan-urvan.jpg',
            'Toyota Hilux 4x2' => 'images/fleet/toyota-hilux-4x2.webp',
            'Ford Ranger 4x2' => 'images/fleet/ford-ranger-4x2.jpg',
            'Ford Ranger 4x4' => 'images/fleet/ford-ranger-4x4.jpg',
            'Nissan Navara Calibre' => 'images/fleet/nissan-navara-calibre.webp',
        ];

        foreach ($mapping as $name => $path) {
            $vehicle = Vehicle::withoutGlobalScopes()->where('name', $name)->first();
            if ($vehicle && empty($vehicle->primary_image_path)) {
                $vehicle->update(['primary_image_path' => $path]);
            }
        }
    }

    public function down(): void
    {
        // Keep attached vehicle images intact on rollback
    }
};
