<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReview extends Model
{
    protected $fillable = ['customer_id', 'order_id', 'rating', 'title', 'body', 'is_visible', 'response', 'responded_by', 'moderated_at'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'is_visible' => 'boolean', 'moderated_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }
}
