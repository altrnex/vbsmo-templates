<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = ['category_id', 'name', 'slug', 'description', 'price', 'image', 'active', 'stock'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'price' => 'integer', 'stock' => 'integer'];
    }

    public function available(int $quantity): bool
    {
        return $this->active && ($this->stock === null || $quantity <= $this->stock);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
