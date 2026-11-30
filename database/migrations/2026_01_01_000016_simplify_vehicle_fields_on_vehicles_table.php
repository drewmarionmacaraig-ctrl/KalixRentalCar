<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('brand')->nullable()->change();
            $table->string('model')->nullable()->change();
            $table->string('year', 40)->nullable()->change();
            $table->string('transmission', 40)->nullable()->change();
            $table->unsignedTinyInteger('seats')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep nullable/string to avoid data loss
    }
};
