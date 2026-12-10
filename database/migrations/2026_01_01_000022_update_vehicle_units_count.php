<?php

use App\Models\Vehicle;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Vehicle::withoutGlobalScopes()->chunkById(100, function ($vehicles) {
            foreach ($vehicles as $vehicle) {
                $isSingleUnit = preg_match('/(byd|jimny|\bmg\b)/i', (string) $vehicle->name) === 1;
                $targetUnits = $isSingleUnit ? 1 : 7;

                if ((int) $vehicle->units_count !== $targetUnits) {
                    $vehicle->update(['units_count' => $targetUnits]);
                }
            }
        });
    }

    public function down(): void
    {
        Vehicle::withoutGlobalScopes()->where('units_count', 7)->update(['units_count' => 1]);
    }
};
