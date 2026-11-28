<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'customer_id',
        'wifi_package_id',
        'package_name',
        'reference',
        'checkout_token',
        'amount',
        'duration_minutes',
        'speed_mbps',
        'data_limit_mb',
        'currency',
        'phone_number',
        'payment_method',
        'provider',
        'merchant_request_id',
        'checkout_request_id',
        'mpesa_receipt_number',
        'status',
        'activation_status',
        'result_code',
        'result_description',
        'paid_at',
        'activation_attempted_at',
        'reconciliation_attempts',
        'last_reconciled_at',
        'activated_at',
        'expires_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'activation_attempted_at' => 'datetime',
            'last_reconciled_at' => 'datetime',
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'reconciliation_attempts' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function wifiPackage(): BelongsTo
    {
        return $this->belongsTo(WifiPackage::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }
}
