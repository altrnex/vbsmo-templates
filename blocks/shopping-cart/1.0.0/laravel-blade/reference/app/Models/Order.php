<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['token', 'name', 'email', 'phone', 'address', 'comment', 'status', 'currency', 'total'];

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function statusOptions(): array
    {
        return match ($this->status) {
            'new' => ['new' => 'New', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled'],
            'confirmed' => ['confirmed' => 'Confirmed', 'done' => 'Done', 'cancelled' => 'Cancelled'],
            default => [$this->status => ucfirst($this->status)],
        };
    }
}
