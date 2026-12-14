<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    public $timestamps = false;
    protected $fillable = [
        'booking_id',
        'transaction_id',
        'amount',
        'payment_method',
        'payment_status',
        'paid_at',
        'created_at'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
        'paid_at' => 'datetime'
    ];

    protected static function booted(): void
    {
        // Timestamps are off, so created_at used MySQL's CURRENT_TIMESTAMP, which is in
        // the DB server's local time while the app reads it as UTC. Set both in app time.
        static::creating(function (Payment $payment) {
            $payment->created_at ??= now();
        });

        static::saving(function (Payment $payment) {
            if (strtolower((string) $payment->payment_status) === 'paid' && !$payment->paid_at) {
                $payment->paid_at = now();
            }
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
