<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'book_title',
        'author_name',
        'description',
        'cover_image',
        'price',
        'available_quantity',
        'reserved_quantity',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'available_quantity' => 'integer',
            'reserved_quantity' => 'integer',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'book_category');
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')
            ->withTimestamps();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    protected function freeQuantity(): Attribute
    {
        return Attribute::get(fn () => $this->available_quantity - $this->reserved_quantity);
    }
}
