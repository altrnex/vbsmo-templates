<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Order extends Model
{
    protected $fillable = ['token', 'name', 'email', 'phone', 'address', 'comment', 'status', 'currency', 'total'];

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function changeStatus(string $status): self
    {
        return DB::transaction(function () use ($status) {
            $order = self::lockForUpdate()->findOrFail($this->getKey());
            if ($status === $order->status) {
                return $order;
            }
            if (! array_key_exists($status, $order->statusOptions())) {
                throw ValidationException::withMessages(['status' => 'This status transition is unavailable.']);
            }
            if ($status === 'cancelled') {
                foreach ($order->lines()->whereNotNull('product_id')->orderBy('product_id')->get() as $line) {
                    Product::whereKey($line->product_id)->whereNotNull('stock')->increment('stock', $line->quantity);
                }
            }
            $order->update(['status' => $status]);

            return $order;
        });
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
