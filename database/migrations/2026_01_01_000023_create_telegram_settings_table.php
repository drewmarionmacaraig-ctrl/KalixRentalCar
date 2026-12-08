<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->string('bot_token')->nullable();
            $table->string('chat_id')->nullable();
            $table->boolean('notify_on_inquiry')->default(true);
            $table->boolean('notify_on_booking')->default(true);
            $table->boolean('notify_on_contract')->default(true);
            $table->boolean('notify_on_payment')->default(true);
            $table->boolean('notify_on_status_change')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_settings');
    }
};
