<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'payment_type',
        'payment_method',
        'sender_method',
        'sender_name',
        'amount',
        'reference_number',
        'proof_image_path',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'verified_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_image_path && $this->booking_id
            ? route('admin.bookings.payment-proof', ['booking' => $this->booking_id, 'payment' => $this->id])
            : null;
    }

    public function resolvedPaymentMethod(): ?PaymentMethod
    {
        if (! $this->payment_method || $this->payment_method === 'credit_card') {
            return null;
        }

        return PaymentMethod::where('code', $this->payment_method)->first();
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        if ($this->payment_method === 'credit_card') {
            return 'Credit Card';
        }

        return $this->resolvedPaymentMethod()?->name
            ?? strtoupper(str_replace('_', ' ', (string) $this->payment_method));
    }

    public function getSentToDetailsAttribute(): ?string
    {
        $method = $this->resolvedPaymentMethod();
        if (! $method) {
            return $this->payment_method === 'credit_card' ? 'Credit Card / POS' : null;
        }

        $parts = array_filter([
            $method->account_name,
            $method->account_number,
        ]);

        return $parts ? implode(' • ', $parts) : null;
    }

    public function getSentFromSummaryAttribute(): ?string
    {
        $parts = array_filter([
            $this->sender_method,
            $this->sender_name,
        ]);

        return $parts ? implode(' • ', $parts) : null;
    }
}
