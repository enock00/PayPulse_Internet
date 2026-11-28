<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'customer_id',
        'payment_id',
        'wifi_package_id',
        'router_id',
        'mac_address',
        'status',
        'starts_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function wifiPackage(): BelongsTo
    {
        return $this->belongsTo(WifiPackage::class);
    }

    /**
     * The router assigned to this subscription.
     */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function deviceChanges(): HasMany
    {
        return $this->hasMany(SubscriptionDeviceChange::class);
    }
}
