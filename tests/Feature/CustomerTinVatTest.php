<?php

use App\Models\Company;
use App\Models\CompanyTemplate;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

test('Customer TIN and VAT numbers are independent across create, edit, invoice, preview, pdf and quotation', function () {
    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $company = Company::create([
        'name' => 'Alpha Global (Pvt) Ltd',
        'registration_number' => 'PV-12345',
        'tin_number' => 'COMP-TIN-999',
        'vat_enabled' => true,
        'vat_registered' => true,
        'vat_number' => 'COMP-VAT-888',
        'tax_percentage' => 18.00,
        'address_line_1' => '10 Galle Road',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94112345678',
        'email' => 'contact@alphaglobal.lk',
        'website' => 'https://alphaglobal.lk',
        'logo_path' => 'logos/alpha.png',
        'quotation_prefix' => 'QT-',
        'invoice_prefix' => 'INV-',
        'currency' => 'LKR',
        'status' => 'ACTIVE',
    ]);

    CompanyTemplate::create([
        'company_id' => $company->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Standard Invoice',
        'is_default' => true,
    ]);

    $quoTemplate = CompanyTemplate::create([
        'company_id' => $company->id,
        'document_type' => 'QUOTATION',
        'template_name' => 'Standard Quotation',
        'is_default' => true,
    ]);

    // ==========================================
    // TEST 1: Create customer
    // ==========================================
    $createData = [
        'company_id' => $company->id,
        'customer_name' => 'Customer One',
        'business_name' => 'Business One',
        'registration_number' => 'REG-001',
        'tin_number' => 'TIN-001',
        'vat_number' => 'VAT-001',
        'email' => 'cust1@example.com',
        'phone' => '+94771234567',
        'address_line_1' => '123 Main Street',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'status' => 'ACTIVE',
    ];

    $response = $this->actingAs($admin)->post(route('customers.store'), $createData);
    $response->assertRedirect();

    $customer = Customer::where('business_name', 'Business One')->first();
    expect($customer)->not->toBeNull()
        ->and($customer->registration_number)->toBe('REG-001')
        ->and($customer->tin_number)->toBe('TIN-001')
        ->and($customer->vat_number)->toBe('VAT-001');

    // Customer show view shows distinct Registration, TIN, VAT numbers
    $showCustResponse = $this->actingAs($admin)->get(route('customers.show', $customer->id));
    $showCustResponse->assertOk();
    $showCustResponse->assertSee('REG-001');
    $showCustResponse->assertSee('TIN-001');
    $showCustResponse->assertSee('VAT-001');

    // ==========================================
    // TEST 2: Edit customer. Change only TIN: TIN-002
    // ==========================================
    $updateData1 = [
        'company_id' => $company->id,
        'customer_name' => 'Customer One',
        'business_name' => 'Business One',
        'registration_number' => 'REG-001',
        'tin_number' => 'TIN-002',
        'vat_number' => 'VAT-001',
        'email' => 'cust1@example.com',
        'phone' => '+94771234567',
        'address_line_1' => '123 Main Street',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'status' => 'ACTIVE',
    ];

    $editResponse1 = $this->actingAs($admin)->put(route('customers.update', $customer->id), $updateData1);
    $editResponse1->assertRedirect();

    $customer->refresh();
    expect($customer->registration_number)->toBe('REG-001')
        ->and($customer->tin_number)->toBe('TIN-002')
        ->and($customer->vat_number)->toBe('VAT-001');

    // ==========================================
    // TEST 3: Change only VAT: VAT-002
    // ==========================================
    $updateData2 = [
        'company_id' => $company->id,
        'customer_name' => 'Customer One',
        'business_name' => 'Business One',
        'registration_number' => 'REG-001',
        'tin_number' => 'TIN-002',
        'vat_number' => 'VAT-002',
        'email' => 'cust1@example.com',
        'phone' => '+94771234567',
        'address_line_1' => '123 Main Street',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'status' => 'ACTIVE',
    ];

    $editResponse2 = $this->actingAs($admin)->put(route('customers.update', $customer->id), $updateData2);
    $editResponse2->assertRedirect();

    $customer->refresh();
    expect($customer->registration_number)->toBe('REG-001')
        ->and($customer->tin_number)->toBe('TIN-002')
        ->and($customer->vat_number)->toBe('VAT-002');

    // ==========================================
    // TEST 4: Create an invoice for this customer
    // ==========================================
    $invoiceData = [
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'invoice_date' => '2026-10-01',
        'due_date' => '2026-10-31',
        'subject' => 'Project Services',
        'items' => [
            [
                'item_name' => 'Consulting',
                'description' => 'Development consulting',
                'quantity' => 1,
                'unit' => 'hours',
                'unit_price' => 10000,
                'discount_type' => 'NONE',
                'discount_value' => 0,
                'tax_percentage' => 18,
            ],
        ],
    ];

    $invStoreResponse = $this->actingAs($admin)->post(route('invoices.store'), $invoiceData);
    $invStoreResponse->assertRedirect();

    $invoice = Invoice::where('customer_id', $customer->id)->first();
    expect($invoice)->not->toBeNull();

    // Verify invoice show view displays TIN Number: TIN-002 and VAT Number: VAT-002
    $invShowResponse = $this->actingAs($admin)->get(route('invoices.show', $invoice->id));
    $invShowResponse->assertOk();
    $invShowResponse->assertSee('TIN-002');
    $invShowResponse->assertSee('VAT-002');

    // ==========================================
    // TEST 5: Open invoice preview
    // ==========================================
    $previewData = [
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'invoice_date' => '2026-10-01',
        'due_date' => '2026-10-31',
        'items' => [
            [
                'item_name' => 'Consulting',
                'quantity' => 1,
                'unit_price' => 10000,
                'discount_type' => 'NONE',
                'discount_value' => 0,
                'tax_percentage' => 18,
            ],
        ],
    ];

    $previewResponse = $this->actingAs($admin)->post(route('invoices.preview'), $previewData);
    $previewResponse->assertOk();
    $previewResponse->assertSee('TIN-002');
    $previewResponse->assertSee('VAT-002');

    // ==========================================
    // TEST 6: Export invoice PDF
    // ==========================================
    $pdfViewResponse = view('pdf.invoices.tax-invoice', [
        'invoice' => $invoice,
        'company' => $company,
        'customer' => $customer,
        'items' => $invoice->items,
        'template' => null,
        'bank' => null,
        'payments' => collect(),
    ])->render();

    expect($pdfViewResponse)->toContain('TIN-002')
        ->and($pdfViewResponse)->toContain('VAT-002');

    // Verify purchaser section specifically:
    // Purchaser TIN must be TIN-002, NOT VAT-002
    expect($pdfViewResponse)->toMatch('/Purchaser TIN:\s*<\/span>\s*<span class="field-value">\s*TIN-002\s*<\/span>/');
    expect($pdfViewResponse)->not->toMatch('/Purchaser TIN:\s*<\/span>\s*<span class="field-value">\s*VAT-002\s*<\/span>/');

    // ==========================================
    // TEST 7: Open quotation for the same customer
    // ==========================================
    $quotation = Quotation::create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'quotation_number' => 'QT-0001',
        'quotation_date' => '2026-10-01',
        'expiry_date' => '2026-10-31',
        'subtotal' => 10000,
        'tax_percentage' => 18,
        'tax_amount' => 1800,
        'grand_total' => 11800,
        'template_id' => $quoTemplate->id,
        'template_snapshot' => $quoTemplate->toArray(),
        'status' => 'SENT',
        'vat_enabled' => true,
        'customer_snapshot' => $customer->toArray(),
        'company_snapshot' => $company->toArray(),
        'created_by' => $admin->id,
    ]);

    $quoShowResponse = $this->actingAs($admin)->get(route('quotations.show', $quotation->id));
    $quoShowResponse->assertOk();
    $quoShowResponse->assertSee('TIN-002');
    $quoShowResponse->assertSee('VAT-002');

    $taxQuoPdfView = view('pdf.quotations.tax-quotation', [
        'quotation' => $quotation,
        'company' => $company,
        'customer' => $customer,
        'items' => collect(),
        'template' => null,
        'bank' => null,
    ])->render();

    expect($taxQuoPdfView)->toMatch('/Purchaser TIN:\s*<\/span>\s*<span class="field-value">\s*TIN-002\s*<\/span>/');
    expect($taxQuoPdfView)->not->toMatch('/Purchaser TIN:\s*<\/span>\s*<span class="field-value">\s*VAT-002\s*<\/span>/');
});
