<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    protected $fillable = [
        'maintenance_mode',
        'maintenance_title',
        'maintenance_message',
        'maintenance_eta',
    ];

    protected $casts = [
        'maintenance_mode' => 'boolean',
    ];

    public const DEFAULT_TITLE = "We're Taking a Quick Maintenance Break";

    public const DEFAULT_MESSAGE = 'Kalix Car Rental Palawan is currently updating our fleet and booking system. We will be back online shortly! For urgent reservations or inquiries, call or message us directly at 0907-883-8861.';

    public static function current(): self
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return new self([
                    'maintenance_mode' => false,
                    'maintenance_title' => self::DEFAULT_TITLE,
                    'maintenance_message' => self::DEFAULT_MESSAGE,
                ]);
            }

            return static::first() ?? static::create([
                'maintenance_mode' => false,
                'maintenance_title' => self::DEFAULT_TITLE,
                'maintenance_message' => self::DEFAULT_MESSAGE,
            ]);
        } catch (\Throwable) {
            return new self([
                'maintenance_mode' => false,
                'maintenance_title' => self::DEFAULT_TITLE,
                'maintenance_message' => self::DEFAULT_MESSAGE,
            ]);
        }
    }
}
