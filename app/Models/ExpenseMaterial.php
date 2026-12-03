<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseMaterial extends Model
{
    public const ACTIVE_EXPENSE_SCOPE = 'active_expense';

    protected static function booted(): void
    {
        // Line items of a soft-deleted expense must never be counted in any materials query
        static::addGlobalScope(self::ACTIVE_EXPENSE_SCOPE, fn (Builder $query) => $query->whereHas('expense'));
    }

    protected static ?string $modelLabel = 'مادة';
    protected static ?string $pluralModelLabel = 'المواد';

    protected $fillable = [
        'expense_id',
        'material_id',
        'quantity',
        'unit',
        'unit_price',
        'total_price',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
