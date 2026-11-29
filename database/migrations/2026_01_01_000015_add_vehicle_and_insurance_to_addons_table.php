<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addons', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->text('description')->nullable()->change();
            $table->boolean('is_insurance')->default(false)->after('price');
        });

        Schema::table('booking_addons', function (Blueprint $table) {
            $table->boolean('is_insurance_snapshot')->default(false)->after('pricing_type_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('booking_addons', function (Blueprint $table) {
            $table->dropColumn('is_insurance_snapshot');
        });

        Schema::table('addons', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
            $table->dropColumn(['vehicle_id', 'is_insurance']);
            $table->string('description')->nullable()->change();
        });
    }
};
