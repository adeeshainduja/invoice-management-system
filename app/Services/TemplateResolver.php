<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyTemplate;
use Illuminate\Support\Collection;

class TemplateResolver
{
    /**
     * Resolve the appropriate template based on company, document type, and VAT status.
     *
     * Rules:
     * - Rule A: Fallback to Standard Template when no custom template is selected.
     * - Rule B: Non-VAT invoice uses company's selected custom invoice template, or Standard Template.
     * - Rule C (Priority Override): VAT invoice ALWAYS uses VAT Registered Company - Tax Template.
     * - Rule D: Quotation uses company's selected custom quotation template, or Standard Template.
     *   VAT Registered Company - Tax Template is never used for quotations.
     */
    public static function resolve(
        object|int|null $company,
        string $documentType,
        mixed $document = null
    ): CompanyTemplate {
        $documentType = strtoupper(trim($documentType));

        // Load company model if ID or stdClass provided
        if (is_numeric($company)) {
            $company = Company::find($company);
        } elseif ($company !== null && ! ($company instanceof Company)) {
            $compId = $company->id ?? ($document->company_id ?? (is_array($document) ? ($document['company_id'] ?? null) : null));
            if ($compId) {
                $company = Company::find($compId) ?? $company;
            }
        } elseif ($company === null && $document !== null) {
            $compId = is_object($document) ? ($document->company_id ?? null) : (is_array($document) ? ($document['company_id'] ?? null) : null);
            if ($compId) {
                $company = Company::find($compId);
            }
        }

        if ($documentType === 'INVOICE') {
            // Determine if invoice / transaction is VAT-enabled
            $isVat = self::isVatInvoice($company, $document);

            // Rule C: PRIORITY OVERRIDE FOR VAT INVOICES
            if ($isVat) {
                return self::getVatTaxTemplate();
            }

            // Rule B: NON-VAT INVOICE -> Check assigned template
            if ($company) {
                // 1. Company's assigned invoice_template_id (Takes precedence)
                $assignedId = is_object($company) ? ($company->invoice_template_id ?? null) : null;
                if ($assignedId) {
                    $assignedTpl = CompanyTemplate::find($assignedId);
                    if ($assignedTpl && in_array($assignedTpl->document_type, ['INVOICE', 'BOTH'])) {
                        if ($assignedTpl->is_system) {
                            return $assignedTpl;
                        }
                        if (isset($company->id) && $assignedTpl->company_id == $company->id) {
                            return $assignedTpl;
                        }
                    }
                }

                // 2. Existing document saved template_id (for historical records when viewing/downloading)
                $requestedTemplateId = is_array($document)
                    ? ($document['custom_template_id'] ?? $document['template_id'] ?? null)
                    : (is_object($document) ? ($document->custom_template_id ?? $document->template_id ?? null) : null);

                if ($requestedTemplateId) {
                    $customTpl = CompanyTemplate::where('id', $requestedTemplateId)
                        ->where(function ($q) use ($company) {
                            $companyId = is_object($company) ? $company->id : null;
                            $q->where('company_id', $companyId)->orWhere('is_system', true);
                        })
                        ->whereIn('document_type', ['INVOICE', 'BOTH'])
                        ->first();

                    if ($customTpl) {
                        return $customTpl;
                    }
                }

                // 3. Custom invoice template marked default for this company
                if (isset($company->id)) {
                    $defaultCustom = CompanyTemplate::where('company_id', $company->id)
                        ->where('document_type', 'INVOICE')
                        ->where('is_active', true)
                        ->where('is_default', true)
                        ->first();

                    if ($defaultCustom) {
                        return $defaultCustom;
                    }
                }
            }

            // Rule A: Fallback to Standard Template
            return self::getStandardTemplate();
        }

        // Rule D: QUOTATIONS
        if ($company) {
            // 1. Company's assigned quotation_template_id (Takes precedence)
            $assignedId = is_object($company) ? ($company->quotation_template_id ?? null) : null;
            if ($assignedId) {
                $assignedTpl = CompanyTemplate::find($assignedId);
                if ($assignedTpl && in_array($assignedTpl->document_type, ['QUOTATION', 'BOTH'])) {
                    if ($assignedTpl->is_system && $assignedTpl->system_key !== 'VAT_TAX') {
                        return $assignedTpl;
                    }
                    if (isset($company->id) && $assignedTpl->company_id == $company->id) {
                        return $assignedTpl;
                    }
                }
            }

            // 2. Existing document saved template_id
            $requestedTemplateId = is_array($document)
                ? ($document['custom_template_id'] ?? $document['template_id'] ?? null)
                : (is_object($document) ? ($document->custom_template_id ?? $document->template_id ?? null) : null);

            if ($requestedTemplateId) {
                $customTpl = CompanyTemplate::where('id', $requestedTemplateId)
                    ->where(function ($q) use ($company) {
                        $companyId = is_object($company) ? $company->id : null;
                        $q->where('company_id', $companyId)->orWhere('is_system', true);
                    })
                    ->whereIn('document_type', ['QUOTATION', 'BOTH'])
                    ->first();

                if ($customTpl && ($customTpl->is_system ? $customTpl->system_key !== 'VAT_TAX' : true)) {
                    return $customTpl;
                }
            }

            // 3. Custom quotation template marked default for this company
            if (isset($company->id)) {
                $defaultCustom = CompanyTemplate::where('company_id', $company->id)
                    ->where('document_type', 'QUOTATION')
                    ->where('is_active', true)
                    ->where('is_default', true)
                    ->first();

                if ($defaultCustom) {
                    return $defaultCustom;
                }
            }
        }

        // Fallback to Standard Template for Quotation (VAT Tax template must never be used for quotation)
        return self::getStandardTemplate();
    }

    /**
     * Determine whether an invoice/transaction has VAT enabled.
     */
    public static function isVatInvoice(?object $company, mixed $document): bool
    {
        // 1. Explicit flag on document
        if (is_array($document) && isset($document['vat_enabled'])) {
            return (bool) $document['vat_enabled'];
        }
        if (is_object($document) && isset($document->vat_enabled)) {
            return (bool) $document->vat_enabled;
        }

        // 2. Explicit vat_amount on document
        if (is_array($document) && isset($document['vat_amount']) && (float) $document['vat_amount'] > 0) {
            return true;
        }
        if (is_object($document) && isset($document->vat_amount) && (float) $document->vat_amount > 0) {
            return true;
        }

        // 3. Fallback to company VAT registration status
        if ($company) {
            if ($company instanceof Company) {
                return $company->isVatEnabled();
            }

            return (bool) ($company->vat_enabled ?? $company->vat_registered ?? false);
        }

        return false;
    }

    /**
     * Get the protected Standard Template.
     */
    public static function getStandardTemplate(): CompanyTemplate
    {
        $template = CompanyTemplate::where('is_system', true)
            ->where('system_key', 'STANDARD')
            ->first();

        if (! $template) {
            $template = CompanyTemplate::where('is_system', true)->first();
        }

        if (! $template) {
            $template = CompanyTemplate::where('template_name', 'Standard Template')->first();
        }

        if (! $template) {
            $template = CompanyTemplate::create([
                'company_id' => null,
                'document_type' => 'BOTH',
                'template_name' => 'Standard Template',
                'header_text' => 'Standard Commercial Document',
                'footer_text' => 'Thank you for your business.',
                'terms_conditions' => 'Payment terms: Due upon receipt.',
                'show_logo' => true,
                'show_bank_details' => true,
                'show_vat' => false,
                'show_signature' => true,
                'is_default' => false,
                'is_system' => true,
                'system_key' => 'STANDARD',
            ]);
        }

        return $template;
    }

    /**
     * Get the protected VAT Registered Company - Tax Template.
     */
    public static function getVatTaxTemplate(): CompanyTemplate
    {
        $template = CompanyTemplate::where('is_system', true)
            ->where('system_key', 'VAT_TAX')
            ->first();

        if (! $template) {
            $template = CompanyTemplate::where('template_name', 'VAT Registered Company - Tax Template')->first();
        }

        if (! $template) {
            $template = CompanyTemplate::create([
                'company_id' => null,
                'document_type' => 'INVOICE',
                'template_name' => 'VAT Registered Company - Tax Template',
                'header_text' => 'TAX INVOICE',
                'footer_text' => 'Thank you for your business with a VAT registered entity.',
                'terms_conditions' => 'All tax rates and VAT computations comply with statutory requirements.',
                'show_logo' => true,
                'show_bank_details' => true,
                'show_vat' => true,
                'show_signature' => true,
                'is_default' => false,
                'is_system' => true,
                'system_key' => 'VAT_TAX',
            ]);
        }

        return $template;
    }

    /**
     * Get available quotation templates for dropdown selection.
     */
    public static function getAvailableQuotationTemplates(?int $companyId = null): Collection
    {
        $standard = self::getStandardTemplate();

        if ($companyId) {
            $ownTemplates = CompanyTemplate::where('company_id', $companyId)
                ->whereIn('document_type', ['QUOTATION', 'BOTH'])
                ->where('is_system', false)
                ->where('is_active', true)
                ->orderBy('template_name')
                ->get();

            $otherTemplates = CompanyTemplate::where('is_system', false)
                ->whereIn('document_type', ['QUOTATION', 'BOTH'])
                ->where('company_id', '!=', $companyId)
                ->where('is_active', true)
                ->orderBy('template_name')
                ->get()
                ->unique('template_name')
                ->filter(function ($other) use ($ownTemplates) {
                    return ! $ownTemplates->contains('template_name', $other->template_name);
                });

            $custom = $ownTemplates->concat($otherTemplates);
        } else {
            $custom = CompanyTemplate::where('is_system', false)
                ->whereIn('document_type', ['QUOTATION', 'BOTH'])
                ->where('is_active', true)
                ->orderBy('template_name')
                ->get()
                ->unique('template_name')
                ->values();
        }

        return collect([$standard])->concat($custom);
    }

    /**
     * Get available invoice templates for dropdown selection.
     */
    public static function getAvailableInvoiceTemplates(?int $companyId = null): Collection
    {
        $standard = self::getStandardTemplate();
        $vatTax = self::getVatTaxTemplate();

        if ($companyId) {
            $ownTemplates = CompanyTemplate::where('company_id', $companyId)
                ->whereIn('document_type', ['INVOICE', 'BOTH'])
                ->where('is_system', false)
                ->where('is_active', true)
                ->orderBy('template_name')
                ->get();

            $otherTemplates = CompanyTemplate::where('is_system', false)
                ->whereIn('document_type', ['INVOICE', 'BOTH'])
                ->where('company_id', '!=', $companyId)
                ->where('is_active', true)
                ->orderBy('template_name')
                ->get()
                ->unique('template_name')
                ->filter(function ($other) use ($ownTemplates) {
                    return ! $ownTemplates->contains('template_name', $other->template_name);
                });

            $custom = $ownTemplates->concat($otherTemplates);
        } else {
            $custom = CompanyTemplate::where('is_system', false)
                ->whereIn('document_type', ['INVOICE', 'BOTH'])
                ->where('is_active', true)
                ->orderBy('template_name')
                ->get()
                ->unique('template_name')
                ->values();
        }

        return collect([$standard])->concat($custom)->concat([$vatTax]);
    }
}
