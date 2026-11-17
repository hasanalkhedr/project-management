<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;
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
        return $this->hasMany(ExpenseMaterial::class);
    }
}
