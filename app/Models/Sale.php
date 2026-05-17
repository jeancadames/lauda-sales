<?php

namespace App\Models;

use App\Enums\InvoiceTemplate;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'cashier_id',
        'customer_id',
        'invoice_number',
        'customer_name',
        'customer_tax_id',
        'mode',
        'status',
        'subtotal',
        'discount_total',
        'tax_total',
        'total',
        'payment_method',
        'paid_cash',
        'paid_card',
        'paid_transfer',
        'change_due',
        'invoice_template',
        'notes',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_cash' => 'decimal:2',
            'paid_card' => 'decimal:2',
            'paid_transfer' => 'decimal:2',
            'change_due' => 'decimal:2',
            'status' => SaleStatus::class,
            'payment_method' => PaymentMethod::class,
            'invoice_template' => InvoiceTemplate::class,
            'paid_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
