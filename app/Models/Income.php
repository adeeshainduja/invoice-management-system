<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'category_id',
        'source_type',
        'payment_id',
        'invoice_id',
        'title',
        'amount',
        'vat_enabled',
        'vat_percentage',
        'vat_amount',
        'sscl_enabled',
        'sscl_percentage',
        'sscl_amount',
        'total_amount',
        'payment_method',
        'reference',
        'income_date',
        'created_by',
    ];

    protected $casts = [
        'income_date' => 'date',
        'amount' => 'decimal:2',
        'vat_enabled' => 'boolean',
        'vat_percentage' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'sscl_enabled' => 'boolean',
        'sscl_percentage' => 'decimal:2',
        'sscl_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IncomeCategory::class, 'category_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
