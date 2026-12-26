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
            $table->boolean('is_delivery_fee')->default(false)->after('is_mandatory');
        });

        // Switch Delivery Fee from global always-mandatory to mandatory-on-delivery only
        DB::table('addons')
            ->where('name', 'like', '%Delivery%')
            ->update([
                'name' => 'Delivery Fee',
                'description' => 'Mandatory vehicle delivery fee when delivery is selected (rate editable in Admin).',
                'is_mandatory' => false,
                'is_delivery_fee' => true,
                'applies_to_scope' => 'all',
                'is_active' => true,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::table('addons', function (Blueprint $table) {
            $table->dropColumn('is_delivery_fee');
        });
    }
};
