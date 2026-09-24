<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'document_type',
        'template_name',
        'header_text',
        'footer_text',
        'terms_conditions',
        'show_logo',
        'show_bank_details',
        'show_vat',
        'show_signature',
        'template_config',
        'is_default',
        'is_system',
        'system_key',
        'is_active',
    ];

    protected $casts = [
        'show_logo' => 'boolean',
        'show_bank_details' => 'boolean',
        'show_vat' => 'boolean',
        'show_signature' => 'boolean',
        'template_config' => 'array',
        'is_default' => 'boolean',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }

    public function scopeCustom($query)
    {
        return $query->where('is_system', false);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function getColorsAttribute(): array
    {
        $config = is_array($this->template_config)
            ? $this->template_config
            : (json_decode($this->template_config ?? '', true) ?: []);

        return [
            'primary' => $config['primary_color'] ?? '#163B65',
            'secondary' => $config['secondary_color'] ?? '#EAF2FB',
            'text' => $config['text_color'] ?? '#0F172A',
            'accent' => $config['accent_color'] ?? '#1474E8',
        ];
    }
}
