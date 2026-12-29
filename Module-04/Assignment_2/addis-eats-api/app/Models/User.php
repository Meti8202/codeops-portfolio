<?php

namespace App\Models;

use App\Enum\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'telebirr_number', 'role', 'restaurant_id', 'notification_preferences'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'notification_preferences' => 'array',
        ];
    }

    public function wants(string $category, string $channel): bool
    {
        $defaults = ['order_updates' => ['mail' => true, 'sms' => false], 'account' => ['mail' => true, 'sms' => false]];
        return (bool) data_get($this->notification_preferences, $category.'.'.$channel, $defaults[$category][$channel] ?? false);
    }

    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
}
