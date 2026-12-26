<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Addon extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'applies_to_scope',
        'name',
        'description',
        'pricing_type',
        'price',
        'is_insurance',
        'is_mandatory',
        'is_delivery_fee',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_insurance' => 'boolean',
        'is_mandatory' => 'boolean',
        'is_delivery_fee' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForVehicle($query, Vehicle $vehicle)
    {
        $allowedScopes = strtolower((string) $vehicle->category) === 'motorcycle'
            ? ['all', 'motorcycle']
            : ['all', 'four_wheels'];

        return $query->where(function ($q) use ($vehicle, $allowedScopes) {
            $q->where('vehicle_id', $vehicle->id)
                ->orWhere(function ($global) use ($allowedScopes) {
                    $global->whereNull('vehicle_id')
                        ->whereIn('applies_to_scope', $allowedScopes);
                });
        });
    }

    public function getScopeLabelAttribute(): string
    {
        return match ($this->applies_to_scope) {
            'four_wheels' => '4-Wheels Only',
            'motorcycle' => 'Motorcycles Only',
            default => 'All Vehicles',
        };
    }

    public function getFormattedPriceAttribute(): string
    {
        $suffix = $this->pricing_type === 'per_day' ? '/ day' : 'flat';
        return '₱' . number_format((float) $this->price, 0) . ' ' . $suffix;
    }
}
