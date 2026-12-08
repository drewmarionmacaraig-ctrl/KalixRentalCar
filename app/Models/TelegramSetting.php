<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'is_enabled',
        'bot_token',
        'chat_id',
        'notify_on_inquiry',
        'notify_on_booking',
        'notify_on_contract',
        'notify_on_payment',
        'notify_on_status_change',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'notify_on_inquiry' => 'boolean',
        'notify_on_booking' => 'boolean',
        'notify_on_contract' => 'boolean',
        'notify_on_payment' => 'boolean',
        'notify_on_status_change' => 'boolean',
    ];

    /**
     * Get or initialize the singleton Telegram configuration row.
     */
    public static function current(): self
    {
        return static::firstOrCreate([], [
            'is_enabled' => true,
            'notify_on_inquiry' => true,
            'notify_on_booking' => true,
            'notify_on_contract' => true,
            'notify_on_payment' => true,
            'notify_on_status_change' => true,
        ]);
    }

    /**
     * Resolve active bot token (Admin setting first, falling back to config/.env).
     */
    public function resolvedBotToken(): ?string
    {
        $token = trim((string) ($this->bot_token ?: config('services.telegram.bot_token')));

        return $token !== '' ? $token : null;
    }

    /**
     * Parse one or more target chat IDs separated by commas or whitespace.
     *
     * @return list<string>
     */
    public function resolvedChatIds(?string $override = null): array
    {
        $raw = trim((string) ($override ?? ($this->chat_id ?: config('services.telegram.chat_id'))));
        if ($raw === '') {
            return [];
        }

        return array_values(array_filter(
            preg_split('/[\s,]+/', $raw) ?: [],
            fn ($id) => $id !== ''
        ));
    }

    /**
     * Determine whether notifications can currently be sent.
     */
    public function isConfigured(): bool
    {
        return $this->is_enabled
            && $this->resolvedBotToken() !== null
            && $this->resolvedChatIds() !== [];
    }
}
