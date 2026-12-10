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
        'name',
        'description',
        'pricing_type',
        'price',
        'is_insurance',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_insurance' => 'boolean',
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
        return $query->where(function ($q) use ($vehicle) {
            $q->whereNull('vehicle_id')
                ->orWhere('vehicle_id', $vehicle->id);
        });
    }

    public function getFormattedPriceAttribute(): string
    {
        $suffix = $this->pricing_type === 'per_day' ? '/ day' : 'flat';
        return '₱' . number_format((float) $this->price, 0) . ' ' . $suffix;
    }
}
