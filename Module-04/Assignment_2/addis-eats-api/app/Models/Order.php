<?php

namespace App\Models;

use App\Enum\OrderStatus;
use App\Enum\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['user_id', 'driver_id', 'restaurant_id', 'area', 'delivery_area', 'status', 'subtotal', 'delivery_fee', 'total', 'total_amount'];
    protected function casts(): array { return ['status' => OrderStatus::class, 'subtotal' => 'integer', 'delivery_fee' => 'integer', 'total' => 'integer', 'total_amount' => 'integer']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function driver(): BelongsTo { return $this->belongsTo(User::class, 'driver_id'); }
    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::Admin => $query,
            UserRole::RestaurantOwner => $query->where('restaurant_id', $user->restaurant_id),
            default => $query->where('user_id', $user->id),
        };
    }
}
