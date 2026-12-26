<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addons', function (Blueprint $table) {
            $table->boolean('is_mandatory')->default(false)->after('is_insurance');
            $table->string('applies_to_scope', 20)->default('all')->after('vehicle_id');
        });

        // Mark existing Delivery add-on as mandatory (editable in Admin -> Add-ons)
        $deliveryUpdated = DB::table('addons')
            ->where('name', 'like', '%Delivery%')
            ->update([
                'is_mandatory' => true,
                'applies_to_scope' => 'all',
                'is_active' => true,
                'updated_at' => now(),
            ]);

        if ($deliveryUpdated === 0) {
            DB::table('addons')->insert([
                'vehicle_id' => null,
                'applies_to_scope' => 'all',
                'name' => 'Delivery Fee',
                'description' => 'Mandatory vehicle delivery & pickup fee (rate editable in Admin).',
                'pricing_type' => 'flat',
                'price' => 500.00,
                'is_insurance' => false,
                'is_mandatory' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Ensure mandatory Carwash Fee exists for 4-wheel vehicles
        $carwashUpdated = DB::table('addons')
            ->where('name', 'like', '%Carwash%')
            ->orWhere('name', 'like', '%Car Wash%')
            ->update([
                'is_mandatory' => true,
                'applies_to_scope' => 'four_wheels',
                'is_active' => true,
                'updated_at' => now(),
            ]);

        if ($carwashUpdated === 0) {
            DB::table('addons')->insert([
                'vehicle_id' => null,
                'applies_to_scope' => 'four_wheels',
                'name' => 'Carwash Fee',
                'description' => 'Mandatory standard carwash fee for 4-wheel vehicles upon return.',
                'pricing_type' => 'flat',
                'price' => 300.00,
                'is_insurance' => false,
                'is_mandatory' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('addons', function (Blueprint $table) {
            $table->dropColumn(['is_mandatory', 'applies_to_scope']);
        });
    }
};
