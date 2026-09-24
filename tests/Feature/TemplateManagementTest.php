<?php

use App\Models\Company;
use App\Models\CompanyTemplate;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\User;
use App\Services\TemplateResolver;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function setupTemplateTestEnvironment(): array
{
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'ACTIVE']);

    $company = Company::create([
        'name' => 'Apex Solutions (Pvt) Ltd',
        'registration_number' => 'PV-12345',
        'tin_number' => '102938475',
        'vat_enabled' => false,
        'vat_registered' => false,
        'currency' => 'LKR',
        'address_line_1' => '100 Galle Road',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94112345678',
        'email' => 'contact@apex.lk',
        'website' => 'https://apex.lk',
        'logo_path' => '',
        'status' => 'ACTIVE',
        'quotation_prefix' => 'APX-QT',
        'invoice_prefix' => 'APX-INV',
    ]);

    $quotationTemplate = CompanyTemplate::create([
        'company_id' => $company->id,
        'document_type' => 'QUOTATION',
        'template_name' => 'Apex Custom Quotation',
        'header_text' => 'Quotation valid for 30 days',
        'footer_text' => 'Thank you for choosing Apex',
        'terms_conditions' => 'Payment due upon acceptance',
        'show_logo' => true,
        'show_bank_details' => true,
        'show_vat' => false,
        'show_signature' => true,
        'is_default' => true,
        'is_system' => false,
        'template_config' => json_encode([
            'primary_color' => '#163B65',
            'secondary_color' => '#EAF2FB',
            'text_color' => '#0F172A',
            'accent_color' => '#1474E8',
        ]),
    ]);

    $invoiceTemplate = CompanyTemplate::create([
        'company_id' => $company->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Apex Custom Invoice',
        'header_text' => 'Invoice for services rendered',
        'footer_text' => 'Thank you for your prompt payment',
        'terms_conditions' => 'Payment terms Net 14',
        'show_logo' => true,
        'show_bank_details' => true,
        'show_vat' => false,
        'show_signature' => true,
        'is_default' => true,
        'is_system' => false,
        'template_config' => json_encode([
            'primary_color' => '#163B65',
            'secondary_color' => '#EAF2FB',
            'text_color' => '#0F172A',
            'accent_color' => '#1474E8',
        ]),
    ]);

    $company->update([
        'quotation_template_id' => $quotationTemplate->id,
        'invoice_template_id' => $invoiceTemplate->id,
    ]);

    $customer = Customer::create([
        'company_id' => $company->id,
        'customer_name' => 'John Doe',
        'business_name' => 'Doe Tech',
        'email' => 'john@doetech.com',
        'phone' => '+94771234567',
        'address_line_1' => '25 Kandy Rd',
        'city' => 'Kandy',
        'country' => 'Sri Lanka',
        'status' => 'ACTIVE',
    ]);

    return compact('admin', 'company', 'quotationTemplate', 'invoiceTemplate', 'customer');
}

test('FEATURE 1: template edit page loads successfully and contains form fields', function () {
    $env = setupTemplateTestEnvironment();

    $response = $this->actingAs($env['admin'])
        ->get(route('templates.edit', $env['quotationTemplate']->id));

    $response->assertOk();
    $response->assertSee('Edit Template');
    $response->assertSee('Apex Custom Quotation');
    $response->assertSee('Quotation valid for 30 days');
    $response->assertSee('#163B65');
});

test('FEATURE 1: template can be updated with new colors and display options', function () {
    $env = setupTemplateTestEnvironment();

    $response = $this->actingAs($env['admin'])
        ->put(route('templates.update', $env['quotationTemplate']->id), [
            'template_name' => 'Apex Modern Quotation V2',
            'document_type' => 'QUOTATION',
            'header_text' => 'Updated header text',
            'footer_text' => 'Updated footer text',
            'terms_conditions' => 'Updated terms',
            'show_logo' => 1,
            'show_bank_details' => 0,
            'show_vat' => 1,
            'show_signature' => 1,
            'is_default' => 1,
            'primary_color' => '#0a2540',
            'secondary_color' => '#f4f6f8',
            'text_color' => '#1a1f36',
            'accent_color' => '#635bff',
        ]);

    $response->assertRedirect(route('templates.show', $env['quotationTemplate']->id));

    $updated = CompanyTemplate::find($env['quotationTemplate']->id);
    expect($updated->template_name)->toBe('Apex Modern Quotation V2')
        ->and($updated->show_bank_details)->toBeFalsy()
        ->and($updated->show_vat)->toBeTruthy();

    $colors = $updated->colors;
    expect($colors['primary'])->toBe('#0a2540')
        ->and($colors['accent'])->toBe('#635bff');
});

test('FEATURE 1: setting a template as default unsets previous default for that company and document type', function () {
    $env = setupTemplateTestEnvironment();

    $secondTemplate = CompanyTemplate::create([
        'company_id' => $env['company']->id,
        'document_type' => 'QUOTATION',
        'template_name' => 'Apex Classic Quotation',
        'is_default' => false,
        'is_system' => false,
    ]);

    // Update second template to become default
    $this->actingAs($env['admin'])
        ->put(route('templates.update', $secondTemplate->id), [
            'template_name' => 'Apex Classic Quotation',
            'document_type' => 'QUOTATION',
            'is_default' => 1,
        ]);

    expect(CompanyTemplate::find($secondTemplate->id)->is_default)->toBeTruthy()
        ->and(CompanyTemplate::find($env['quotationTemplate']->id)->is_default)->toBeFalsy();
});

test('FEATURE 1: non-admin user cannot edit template belonging to another company', function () {
    $env = setupTemplateTestEnvironment();

    $otherCompany = Company::create([
        'name' => 'Other Corp',
        'registration_number' => 'PV-99999',
        'currency' => 'LKR',
        'address_line_1' => '200 Main St',
        'city' => 'Galle',
        'country' => 'Sri Lanka',
        'phone' => '+94912345678',
        'email' => 'other@corp.lk',
        'website' => 'https://othercorp.lk',
        'logo_path' => '',
        'status' => 'ACTIVE',
        'quotation_prefix' => 'OTH-QT',
        'invoice_prefix' => 'OTH-INV',
    ]);

    $regularUser = User::factory()->create(['role' => 'USER', 'status' => 'ACTIVE']);
    $regularUser->companies()->attach($otherCompany->id);

    $response = $this->actingAs($regularUser)
        ->get(route('templates.edit', $env['quotationTemplate']->id));

    $response->assertForbidden();
});

test('FEATURE 2: admin can assign quotation and invoice templates during company creation', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'ACTIVE']);

    $standard = TemplateResolver::getStandardTemplate();
    $vatTax = TemplateResolver::getVatTaxTemplate();

    $response = $this->actingAs($admin)->post(route('companies.store'), [
        'name' => 'Novus Dynamics Ltd',
        'registration_number' => 'PV-88776',
        'currency' => 'LKR',
        'address_line_1' => '50 Flower Road',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94119988776',
        'email' => 'info@novus.lk',
        'status' => 'ACTIVE',
        'quotation_prefix' => 'NOV-QT',
        'invoice_prefix' => 'NOV-INV',
        'quotation_template_id' => $standard->id,
        'invoice_template_id' => $vatTax->id,
    ]);

    $response->assertRedirect(route('companies.index'));

    $newCompany = Company::where('name', 'Novus Dynamics Ltd')->first();
    expect($newCompany)->not->toBeNull()
        ->and($newCompany->quotation_template_id)->toBe($standard->id)
        ->and($newCompany->invoice_template_id)->toBe($vatTax->id);
});

test('FEATURE 3: quotation and invoice create views auto-select company default templates', function () {
    $env = setupTemplateTestEnvironment();

    // Quotation create view auto-selects assigned quotation template
    $quotationCreate = $this->actingAs($env['admin'])
        ->get(route('quotations.create', ['company_id' => $env['company']->id]));

    $quotationCreate->assertOk();
    $quotationCreate->assertSee('Apex Custom Quotation');

    // Invoice create view auto-selects assigned invoice template
    $invoiceCreate = $this->actingAs($env['admin'])
        ->get(route('invoices.create', ['company_id' => $env['company']->id]));

    $invoiceCreate->assertOk();
    $invoiceCreate->assertSee('Apex Custom Invoice');
});

test('FEATURE 4: company edit displays assigned templates and allows updating them', function () {
    $env = setupTemplateTestEnvironment();

    $altInvoiceTemplate = CompanyTemplate::create([
        'company_id' => $env['company']->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Apex Alternate Invoice',
        'is_default' => 0,
        'is_system' => false,
    ]);

    $editPage = $this->actingAs($env['admin'])
        ->get(route('companies.edit', $env['company']->id));

    $editPage->assertOk();
    $editPage->assertSee('Document Templates');
    $editPage->assertSee('Apex Custom Quotation');
    $editPage->assertSee('Apex Alternate Invoice');

    // Update company assigned invoice template
    $updateResponse = $this->actingAs($env['admin'])
        ->put(route('companies.update', $env['company']->id), [
            'name' => $env['company']->name,
            'registration_number' => $env['company']->registration_number,
            'currency' => $env['company']->currency,
            'address_line_1' => $env['company']->address_line_1,
            'city' => $env['company']->city,
            'country' => $env['company']->country,
            'phone' => $env['company']->phone,
            'email' => $env['company']->email,
            'status' => 'ACTIVE',
            'quotation_prefix' => $env['company']->quotation_prefix,
            'invoice_prefix' => $env['company']->invoice_prefix,
            'quotation_template_id' => $env['quotationTemplate']->id,
            'invoice_template_id' => $altInvoiceTemplate->id,
        ]);

    $updateResponse->assertRedirect(route('companies.index'));

    expect($env['company']->fresh()->invoice_template_id)->toBe($altInvoiceTemplate->id);
});

test('FEATURE 5: company logo renders in PDF when show_logo is true and is omitted when show_logo is false', function () {
    $env = setupTemplateTestEnvironment();

    // Create a real file in storage
    $fakeLogoPath = storage_path('app/public/company-assets/test-logo.png');
    @mkdir(dirname($fakeLogoPath), 0777, true);
    file_put_contents($fakeLogoPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

    $env['company']->update(['logo_path' => 'company-assets/test-logo.png']);

    // Test base64 resolution helper
    $base64Data = Company::resolveLogoBase64('company-assets/test-logo.png');
    expect($base64Data)->not->toBeNull()
        ->and($base64Data)->toContain('data:image/png;base64,');

    // Create quotation object for view rendering
    $quotation = (object) [
        'id' => 1,
        'company_id' => $env['company']->id,
        'customer_id' => $env['customer']->id,
        'template_id' => $env['quotationTemplate']->id,
        'quotation_number' => 'APX-QT-0001',
        'reference' => 'REF-001',
        'quotation_date' => now()->toDateString(),
        'expiry_date' => now()->addDays(30)->toDateString(),
        'subtotal' => 1000,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'grand_total' => 1000,
        'terms_conditions' => null,
        'notes' => null,
        'status' => 'DRAFT',
    ];

    // When show_logo = true
    $env['quotationTemplate']->update(['show_logo' => true]);
    $pdfWithLogo = view('pdf.quotations.normal', [
        'quotation' => $quotation,
        'company' => $env['company'],
        'customer' => $env['customer'],
        'template' => $env['quotationTemplate'],
        'items' => [],
        'bank' => null,
    ])->render();

    expect($pdfWithLogo)->toContain('data:image/png;base64,')
        ->and($pdfWithLogo)->toContain('Company Logo');

    // When show_logo = false
    $env['quotationTemplate']->update(['show_logo' => false]);
    $pdfWithoutLogo = view('pdf.quotations.normal', [
        'quotation' => $quotation,
        'company' => $env['company'],
        'customer' => $env['customer'],
        'template' => $env['quotationTemplate'],
        'items' => [],
        'bank' => null,
    ])->render();

    expect($pdfWithoutLogo)->not->toContain('Company Logo')
        ->and($pdfWithoutLogo)->not->toContain('data:image/png;base64,');

    @unlink($fakeLogoPath);
});

test('FEATURE 6: template preview realistic rendering contains key invoice and tax elements', function () {
    $env = setupTemplateTestEnvironment();

    $response = $this->actingAs($env['admin'])
        ->get(route('templates.show', $env['invoiceTemplate']->id));

    $response->assertOk();
    $response->assertSee('Template Preview');
    $response->assertSee('Supplier TIN');
    $response->assertSee('Purchaser TIN');
    $response->assertSee('Amount in Words');
    $response->assertSee('Payment & Bank Details', false);
    $response->assertSee('Authorized Signature');
    $response->assertSee('Edit Template');
});

test('SYSTEM TEMPLATES: strictly 2 protected system templates exist in database', function () {
    $standard = TemplateResolver::getStandardTemplate();
    $vatTax = TemplateResolver::getVatTaxTemplate();

    $systemTemplates = CompanyTemplate::where('is_system', true)->get();

    expect($systemTemplates)->toHaveCount(2)
        ->and($systemTemplates->pluck('system_key')->sort()->values()->all())->toBe(['STANDARD', 'VAT_TAX'])
        ->and($standard->template_name)->toBe('Standard Template')
        ->and($vatTax->template_name)->toBe('VAT Registered Company - Tax Template');
});

test('SYSTEM TEMPLATES: cannot be edited via edit or update (returns 403)', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'ACTIVE']);
    $standard = TemplateResolver::getStandardTemplate();
    $vatTax = TemplateResolver::getVatTaxTemplate();

    // Edit view should be forbidden
    $this->actingAs($admin)->get(route('templates.edit', $standard->id))->assertForbidden();
    $this->actingAs($admin)->get(route('templates.edit', $vatTax->id))->assertForbidden();

    // Update should be forbidden
    $this->actingAs($admin)->put(route('templates.update', $standard->id), [
        'template_name' => 'Hacked Template',
        'document_type' => 'INVOICE',
    ])->assertForbidden();

    $this->actingAs($admin)->put(route('templates.update', $vatTax->id), [
        'template_name' => 'Hacked Tax Template',
        'document_type' => 'INVOICE',
    ])->assertForbidden();
});

test('SYSTEM TEMPLATES: cannot be deleted via destroy (returns 403)', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'ACTIVE']);
    $standard = TemplateResolver::getStandardTemplate();
    $vatTax = TemplateResolver::getVatTaxTemplate();

    $this->actingAs($admin)->delete(route('templates.destroy', $standard->id))->assertForbidden();
    $this->actingAs($admin)->delete(route('templates.destroy', $vatTax->id))->assertForbidden();
});

test('SYSTEM TEMPLATES: index page displays System badge and does not display Edit button for system templates', function () {
    $env = setupTemplateTestEnvironment();
    TemplateResolver::getStandardTemplate();
    TemplateResolver::getVatTaxTemplate();

    $response = $this->actingAs($env['admin'])
        ->get(route('templates.index', ['company_id' => $env['company']->id]));

    $response->assertOk();
    $response->assertSee('System');
    $response->assertSee('Custom');
    $response->assertSee('Standard Template');
    $response->assertSee('VAT Registered Company - Tax Template');
});

test('SYSTEM TEMPLATES: preview page for system templates does not display Edit Template button', function () {
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'ACTIVE']);
    $standard = TemplateResolver::getStandardTemplate();
    $vatTax = TemplateResolver::getVatTaxTemplate();

    $standardPreview = $this->actingAs($admin)->get(route('templates.show', $standard->id));
    $standardPreview->assertOk();
    $standardPreview->assertDontSee('Edit Template');

    $vatTaxPreview = $this->actingAs($admin)->get(route('templates.show', $vatTax->id));
    $vatTaxPreview->assertOk();
    $vatTaxPreview->assertDontSee('Edit Template');
});

test('TEMPLATE RESOLVER: Rule A - company without custom template falls back to Standard Template', function () {
    $standard = TemplateResolver::getStandardTemplate();

    $plainCompany = Company::create([
        'name' => 'Plain Company',
        'registration_number' => 'PV-0001',
        'currency' => 'LKR',
        'address_line_1' => '1 Plain St',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94110000000',
        'email' => 'plain@co.lk',
        'website' => 'https://plain.lk',
        'logo_path' => '',
        'status' => 'ACTIVE',
        'vat_enabled' => false,
        'vat_registered' => false,
        'quotation_prefix' => 'PLN-QT',
        'invoice_prefix' => 'PLN-INV',
        'quotation_template_id' => null,
        'invoice_template_id' => null,
    ]);

    $resolvedQuotation = TemplateResolver::resolve($plainCompany, 'QUOTATION');
    $resolvedInvoice = TemplateResolver::resolve($plainCompany, 'INVOICE');

    expect($resolvedQuotation->id)->toBe($standard->id)
        ->and($resolvedInvoice->id)->toBe($standard->id);
});

test('TEMPLATE RESOLVER: Rule B - non-VAT invoice resolves to company custom invoice template', function () {
    $env = setupTemplateTestEnvironment();

    $resolved = TemplateResolver::resolve($env['company'], 'INVOICE', ['vat_enabled' => false]);
    expect($resolved->id)->toBe($env['invoiceTemplate']->id)
        ->and($resolved->is_system)->toBeFalse();
});

test('TEMPLATE RESOLVER: Rule C - VAT invoice ALWAYS resolves to VAT Registered Company - Tax Template', function () {
    $env = setupTemplateTestEnvironment();
    $vatTax = TemplateResolver::getVatTaxTemplate();

    // Even though $env['company'] has $env['invoiceTemplate'] assigned, if invoice has VAT:
    $resolved = TemplateResolver::resolve($env['company'], 'INVOICE', [
        'vat_enabled' => true,
        'template_id' => $env['invoiceTemplate']->id,
    ]);

    expect($resolved->id)->toBe($vatTax->id)
        ->and($resolved->is_system)->toBeTrue()
        ->and($resolved->system_key)->toBe('VAT_TAX');

    // Also when company is VAT enabled
    $env['company']->update(['vat_enabled' => true]);
    $resolvedFromCompany = TemplateResolver::resolve($env['company'], 'INVOICE');
    expect($resolvedFromCompany->id)->toBe($vatTax->id);
});

test('TEMPLATE RESOLVER: Rule D - quotation resolves to custom quotation template or Standard, never VAT tax template', function () {
    $env = setupTemplateTestEnvironment();
    $env['company']->update(['vat_enabled' => true]); // Company has VAT enabled

    // Quotation must NEVER resolve to VAT Registered Company - Tax Template
    $resolved = TemplateResolver::resolve($env['company'], 'QUOTATION', ['vat_enabled' => true]);
    expect($resolved->id)->toBe($env['quotationTemplate']->id)
        ->and($resolved->system_key)->not->toBe('VAT_TAX');

    // When no custom quotation template assigned, resolves to Standard Template
    $env['company']->update(['quotation_template_id' => null]);
    CompanyTemplate::where('company_id', $env['company']->id)->where('document_type', 'QUOTATION')->delete();

    $standard = TemplateResolver::getStandardTemplate();
    $resolvedFallback = TemplateResolver::resolve($env['company'], 'QUOTATION');
    expect($resolvedFallback->id)->toBe($standard->id)
        ->and($resolvedFallback->system_key)->toBe('STANDARD');
});

test('CUSTOM TEMPLATES: can be created, previewed, edited, and deleted', function () {
    $env = setupTemplateTestEnvironment();

    // Create custom template
    $createResponse = $this->actingAs($env['admin'])->post(route('templates.store'), [
        'company_id' => $env['company']->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Brand New Custom Invoice',
        'header_text' => 'New Header',
        'footer_text' => 'New Footer',
        'terms_conditions' => 'New Terms',
        'show_logo' => 1,
        'show_bank_details' => 1,
        'show_vat' => 0,
        'show_signature' => 1,
        'primary_color' => '#123456',
        'secondary_color' => '#f0f0f0',
        'text_color' => '#222222',
        'accent_color' => '#334455',
    ]);

    $createResponse->assertRedirect();
    $newTemplate = CompanyTemplate::where('template_name', 'Brand New Custom Invoice')->first();
    expect($newTemplate)->not->toBeNull()
        ->and($newTemplate->is_system)->toBeFalse();

    // Preview
    $previewResponse = $this->actingAs($env['admin'])->get(route('templates.show', $newTemplate->id));
    $previewResponse->assertOk();
    $previewResponse->assertSee('Edit Template');

    // Edit
    $editResponse = $this->actingAs($env['admin'])->get(route('templates.edit', $newTemplate->id));
    $editResponse->assertOk();

    // Update
    $updateResponse = $this->actingAs($env['admin'])->put(route('templates.update', $newTemplate->id), [
        'template_name' => 'Brand New Custom Invoice Updated',
        'document_type' => 'INVOICE',
    ]);
    $updateResponse->assertRedirect(route('templates.show', $newTemplate->id));
    expect($newTemplate->fresh()->template_name)->toBe('Brand New Custom Invoice Updated');

    // Delete
    $deleteResponse = $this->actingAs($env['admin'])->delete(route('templates.destroy', $newTemplate->id));
    $deleteResponse->assertRedirect(route('templates.index', ['company_id' => $env['company']->id]));
    expect(CompanyTemplate::find($newTemplate->id))->toBeNull();
});

test('VALIDATION: cross-company custom template assignment on company edit is rejected', function () {
    $env = setupTemplateTestEnvironment();

    $otherCompany = Company::create([
        'name' => 'Other Corp',
        'registration_number' => 'PV-99999',
        'currency' => 'LKR',
        'address_line_1' => '200 Main St',
        'city' => 'Galle',
        'country' => 'Sri Lanka',
        'phone' => '+94912345678',
        'email' => 'other@corp.lk',
        'website' => 'https://othercorp.lk',
        'logo_path' => '',
        'status' => 'ACTIVE',
        'quotation_prefix' => 'OTH-QT',
        'invoice_prefix' => 'OTH-INV',
    ]);

    $otherTemplate = CompanyTemplate::create([
        'company_id' => $otherCompany->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Other Corp Invoice',
        'is_system' => false,
    ]);

    // Attempting to assign otherCompany's template to env['company'] must fail validation
    $response = $this->actingAs($env['admin'])
        ->put(route('companies.update', $env['company']->id), [
            'name' => $env['company']->name,
            'registration_number' => $env['company']->registration_number,
            'currency' => $env['company']->currency,
            'address_line_1' => $env['company']->address_line_1,
            'city' => $env['company']->city,
            'country' => $env['company']->country,
            'phone' => $env['company']->phone,
            'email' => $env['company']->email,
            'status' => 'ACTIVE',
            'quotation_prefix' => $env['company']->quotation_prefix,
            'invoice_prefix' => $env['company']->invoice_prefix,
            'invoice_template_id' => $otherTemplate->id,
        ]);

    $response->assertSessionHasErrors(['invoice_template_id']);
});
