<?php

namespace App\Models;

use App\Services\TemplateResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'registration_number',
        'address_line_1',
        'address_line_2',
        'city',
        'country',
        'phone',
        'email',
        'website',
        'logo_path',
        'signature_path',
        'stamp_path',
        'tin_number',
        'vat_enabled',
        'vat_registered',
        'vat_number',
        'vat_percentage',
        'tax_registration_number',
        'tax_percentage',
        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'bank_branch',
        'swift_code',
        'quotation_prefix',
        'quotation_next_number',
        'invoice_prefix',
        'invoice_next_number',
        'currency',
        'status',
        'quotation_template_id',
        'invoice_template_id',
    ];

    protected $casts = [
        'vat_enabled' => 'boolean',
        'vat_registered' => 'boolean',
        'vat_percentage' => 'decimal:2',
        'tax_percentage' => 'decimal:2',
        'quotation_next_number' => 'integer',
        'invoice_next_number' => 'integer',
    ];

    public function isVatEnabled(): bool
    {
        return (bool) ($this->vat_enabled ?? $this->vat_registered ?? false);
    }

    public function getVatEnabledAttribute($value): bool
    {
        return (bool) ($value ?? $this->attributes['vat_registered'] ?? false);
    }

    public function setVatEnabledAttribute($value): void
    {
        $bool = (bool) $value;
        $this->attributes['vat_enabled'] = $bool;
        $this->attributes['vat_registered'] = $bool;
    }

    public function setVatRegisteredAttribute($value): void
    {
        $bool = (bool) $value;
        $this->attributes['vat_registered'] = $bool;
        $this->attributes['vat_enabled'] = $bool;
    }

    public function getTaxPercentageAttribute($value): ?float
    {
        if ($value !== null) {
            return (float) $value;
        }

        return isset($this->attributes['vat_percentage']) && $this->attributes['vat_percentage'] !== null
            ? (float) $this->attributes['vat_percentage']
            : null;
    }

    public function setTaxPercentageAttribute($value): void
    {
        $this->attributes['tax_percentage'] = $value;
        if (! isset($this->attributes['vat_percentage']) || $this->attributes['vat_percentage'] === null) {
            $this->attributes['vat_percentage'] = $value;
        }
    }

    public function setVatPercentageAttribute($value): void
    {
        $this->attributes['vat_percentage'] = $value;
        if (! isset($this->attributes['tax_percentage']) || $this->attributes['tax_percentage'] === null) {
            $this->attributes['tax_percentage'] = $value;
        }
    }

    public function getTinAttribute(): ?string
    {
        return $this->attributes['tin_number'] ?? null;
    }

    public function setTinAttribute($value): void
    {
        $this->attributes['tin_number'] = $value;
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function templates(): HasMany
    {
        return $this->hasMany(CompanyTemplate::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function defaultQuotationTemplate()
    {
        return $this->hasOne(CompanyTemplate::class)->where('document_type', 'QUOTATION')->where('is_default', true);
    }

    public function defaultInvoiceTemplate()
    {
        return $this->hasOne(CompanyTemplate::class)->where('document_type', 'INVOICE')->where('is_default', true);
    }

    public function assignedQuotationTemplate()
    {
        return $this->belongsTo(CompanyTemplate::class, 'quotation_template_id');
    }

    public function assignedInvoiceTemplate()
    {
        return $this->belongsTo(CompanyTemplate::class, 'invoice_template_id');
    }

    public function resolveTemplate(string $documentType, mixed $document = null): CompanyTemplate
    {
        return TemplateResolver::resolve($this, $documentType, $document);
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public static function resolveLogoBase64(?string $logoPath): ?string
    {
        if (empty($logoPath)) {
            return null;
        }

        // If already a base64 data URI, return directly
        if (str_starts_with($logoPath, 'data:image/')) {
            return $logoPath;
        }

        $cleaned = ltrim(str_replace('\\', '/', $logoPath), '/');
        $stripped = preg_replace('#^(storage|public)/#', '', $cleaned);

        // 1. Check Laravel's public storage disk
        $disk = Storage::disk('public');
        foreach (array_unique(array_filter([$stripped, $cleaned])) as $path) {
            if ($disk->exists($path)) {
                $contents = $disk->get($path);
                if ($contents !== false && $contents !== '') {
                    $mime = null;
                    try {
                        $mime = $disk->mimeType($path);
                    } catch (\Throwable) {
                        $mime = null;
                    }

                    if (! $mime || $mime === 'application/octet-stream' || $mime === 'text/plain') {
                        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                        $mime = match ($ext) {
                            'png' => 'image/png',
                            'jpg', 'jpeg' => 'image/jpeg',
                            'gif' => 'image/gif',
                            'svg' => 'image/svg+xml',
                            'webp' => 'image/webp',
                            'bmp' => 'image/bmp',
                            default => 'image/png',
                        };
                    }

                    return 'data:'.$mime.';base64,'.base64_encode($contents);
                }
            }
        }

        // 2. Direct filesystem candidates
        $candidates = array_unique(array_filter([
            $disk->path($stripped),
            $disk->path($cleaned),
            storage_path('app/public/'.$stripped),
            storage_path('app/public/'.$cleaned),
            storage_path('app/'.$cleaned),
            public_path('storage/'.$stripped),
            public_path('storage/'.$cleaned),
            public_path($cleaned),
            base_path($cleaned),
        ]));

        foreach ($candidates as $candidate) {
            if (file_exists($candidate) && is_file($candidate)) {
                $contents = @file_get_contents($candidate);
                if ($contents !== false && $contents !== '') {
                    $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
                    $mime = null;
                    if (function_exists('mime_content_type')) {
                        $mime = @mime_content_type($candidate);
                    }
                    if (! $mime || $mime === 'application/octet-stream' || $mime === 'text/plain') {
                        $mime = match ($ext) {
                            'png' => 'image/png',
                            'jpg', 'jpeg' => 'image/jpeg',
                            'gif' => 'image/gif',
                            'svg' => 'image/svg+xml',
                            'webp' => 'image/webp',
                            'bmp' => 'image/bmp',
                            default => 'image/png',
                        };
                    }

                    return 'data:'.$mime.';base64,'.base64_encode($contents);
                }
            }
        }

        return null;
    }

    public function getLogoBase64(): ?string
    {
        return self::resolveLogoBase64($this->logo_path);
    }

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
