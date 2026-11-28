<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WifiPackage extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'price',
        'duration_minutes',
        'speed_mbps',
        'data_limit_mb',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'speed_mbps' => 'integer',
            'data_limit_mb' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
{
    return $this->hasMany(Subscription::class);
}
}
