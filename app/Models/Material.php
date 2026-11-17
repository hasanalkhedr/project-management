<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'material_category_id',
        'unit',
        'reference_price',
        'description',
        'is_active',
    ];

    protected $casts = [
        'reference_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'material_category_id');
    }

    public function expenseMaterials(): HasMany
    {
        return $this->hasMany(ExpenseMaterial::class);
    }
}
