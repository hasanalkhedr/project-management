<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'project_id',
        'currency_id',
        'amount',
        'description',
        'date',
        'invoice_number',
        'supplier',
        'supplier_id',
        'category',
        'is_purchase_invoice',
    ];
    protected $casts = [
        'date' => 'date',
        'is_purchase_invoice' => 'boolean',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function materials()
    {
        // Accessed through a specific expense, so it must also work for trashed expenses (view/restore)
        return $this->hasMany(ExpenseMaterial::class)->withoutGlobalScope(ExpenseMaterial::ACTIVE_EXPENSE_SCOPE);
    }
}
