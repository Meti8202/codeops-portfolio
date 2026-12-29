<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['dish_id', 'quantity', 'unit_price', 'line_total'];
    protected function casts(): array { return ['quantity' => 'integer', 'unit_price' => 'integer', 'line_total' => 'integer']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function dish(): BelongsTo { return $this->belongsTo(Dish::class); }
}
