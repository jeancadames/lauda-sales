<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'internal_code',
        'external_code',
        'name',
        'description',
        'stock',
        'last_cost',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'decimal:3',
            'last_cost' => 'decimal:2',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (empty($product->internal_code)) {
                $product->internal_code = (string) Str::ulid();
            }
        });
    }
}
