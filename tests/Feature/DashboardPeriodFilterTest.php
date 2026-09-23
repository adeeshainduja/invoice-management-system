<?php

use App\Models\Company;
use App\Models\CompanyTemplate;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function makeTestQuotation(array $attributes)
{
    return Quotation::create(array_merge([
        'subtotal' => 1000,
        'grand_total' => 1000,
        'status' => 'DRAFT',
        'company_snapshot' => ['name' => 'Acme Corp'],
        'customer_snapshot' => ['name' => 'John Doe'],
        'template_snapshot' => ['name' => 'Standard Invoice'],
    ], $attributes));
}

function makeTestInvoice(array $attributes)
{
    return Invoice::create(array_merge([
        'due_date' => '2026-09-30',
        'subtotal' => 1000,
        'grand_total' => 1000,
        'amount_paid' => 0,
        'balance_amount' => 1000,
        'status' => 'ISSUED',
        'company_snapshot' => ['name' => 'Acme Corp'],
        'customer_snapshot' => ['name' => 'John Doe'],
        'template_snapshot' => ['name' => 'Standard Invoice'],
    ], $attributes));
}

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $this->company = Company::create([
        'name' => 'Acme Corp',
        'registration_number' => 'REG-12345',
        'address_line_1' => '123 Main St',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94112345678',
        'email' => 'acme@example.com',
        'website' => 'https://acme.example.com',
        'logo_path' => 'logos/acme.png',
        'quotation_prefix' => 'QT-',
        'invoice_prefix' => 'INV-',
        'status' => 'ACTIVE',
        'currency' => 'LKR',
    ]);

    $this->template = CompanyTemplate::create([
        'company_id' => $this->company->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Standard Invoice',
        'is_default' => true,
    ]);

    $this->customer = Customer::create([
        'company_id' => $this->company->id,
        'customer_name' => 'John Doe',
        'business_name' => 'Doe Enterprises',
        'email' => 'john@example.com',
        'address_line_1' => '456 Commercial Rd',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'status' => 'ACTIVE',
        'created_at' => Carbon::parse('2026-09-15 10:00:00'),
    ]);
});

test('dashboard page renders period filter with month and year dropdowns and apply button', function () {
    $response = $this->actingAs($this->admin)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('id="dashboardPeriodForm"', false);
    $response->assertSee('id="filterMonth"', false);
    $response->assertSee('id="filterYear"', false);
    $response->assertSee('id="btnFilterApply"', false);
    $response->assertSee('All Months');
    $response->assertSee('January');
    $response->assertSee('September');
    $response->assertSee('December');
});

test('dashboard defaults to current month and current year when no filter is provided', function () {
    Carbon::setTestNow('2026-09-23 12:00:00');

    // Create August quotation and September quotation
    makeTestQuotation([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_number' => 'QT-001',
        'quotation_date' => '2026-08-15',
        'grand_total' => 5000,
        'subtotal' => 5000,
        'status' => 'SENT',
        'created_by' => $this->admin->id,
    ]);

    makeTestQuotation([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_number' => 'QT-002',
        'quotation_date' => '2026-09-10',
        'grand_total' => 6000,
        'subtotal' => 6000,
        'status' => 'ACCEPTED',
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->admin)->get(route('dashboard'));

    $response->assertOk();
    $response->assertViewHas('selectedMonth', 9);
    $response->assertViewHas('selectedYear', 2026);
    $response->assertViewHas('quotationCount', 1);

    Carbon::setTestNow();
});

test('dashboard filters data for September 2026', function () {
    // Quotations
    makeTestQuotation([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_number' => 'QT-SEP',
        'quotation_date' => '2026-09-05',
        'grand_total' => 10000,
        'subtotal' => 10000,
        'status' => 'ACCEPTED',
        'created_by' => $this->admin->id,
    ]);

    makeTestQuotation([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_number' => 'QT-AUG',
        'quotation_date' => '2026-08-20',
        'grand_total' => 8000,
        'subtotal' => 8000,
        'status' => 'DRAFT',
        'created_by' => $this->admin->id,
    ]);

    // Invoices
    $sepInvoice = makeTestInvoice([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_number' => 'INV-SEP',
        'invoice_date' => '2026-09-08',
        'due_date' => '2026-09-20',
        'subtotal' => 15000,
        'grand_total' => 15000,
        'amount_paid' => 15000,
        'balance_amount' => 0,
        'status' => 'PAID',
        'created_by' => $this->admin->id,
    ]);

    makeTestInvoice([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_number' => 'INV-JUL',
        'invoice_date' => '2026-07-12',
        'due_date' => '2026-07-25',
        'subtotal' => 8000,
        'grand_total' => 8000,
        'amount_paid' => 0,
        'balance_amount' => 8000,
        'status' => 'ISSUED',
        'created_by' => $this->admin->id,
    ]);

    // Payment in September
    Payment::create([
        'invoice_id' => $sepInvoice->id,
        'payment_date' => '2026-09-12',
        'amount' => 15000,
        'payment_method' => 'BANK_TRANSFER',
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->admin)->get(route('dashboard', [
        'month' => 9,
        'year' => 2026,
    ]));

    $response->assertOk();
    $response->assertViewHas('quotationCount', 1);
    $response->assertViewHas('invoiceCount', 1);
    $response->assertViewHas('payments', 15000.0);
    $response->assertViewHas('monthlyLabels', ['Sep 2026']);
    $response->assertViewHas('monthlyQuotations', [1]);
    $response->assertViewHas('monthlyInvoices', [1]);
});

test('dashboard yearly overview shows all 12 months when All Months is selected', function () {
    // Create invoices in March and September 2026
    makeTestInvoice([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_number' => 'INV-MAR',
        'invoice_date' => '2026-03-10',
        'due_date' => '2026-03-25',
        'subtotal' => 12000,
        'grand_total' => 12000,
        'amount_paid' => 12000,
        'balance_amount' => 0,
        'status' => 'PAID',
        'created_by' => $this->admin->id,
    ]);

    makeTestInvoice([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_number' => 'INV-SEP-2',
        'invoice_date' => '2026-09-15',
        'due_date' => '2026-09-30',
        'subtotal' => 18000,
        'grand_total' => 18000,
        'amount_paid' => 18000,
        'balance_amount' => 0,
        'status' => 'PAID',
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->admin)->get(route('dashboard', [
        'month' => 'all',
        'year' => 2026,
    ]));

    $response->assertOk();
    $response->assertViewHas('selectedMonth', 'all');
    $response->assertViewHas('selectedYear', 2026);
    $response->assertViewHas('invoiceCount', 2);

    $labels = $response->viewData('monthlyLabels');
    expect($labels)->toBe(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']);

    $invoicesMonthly = $response->viewData('monthlyInvoices');
    expect($invoicesMonthly[2])->toBe(1); // March (index 2)
    expect($invoicesMonthly[8])->toBe(1); // September (index 8)
});

test('dashboard filters only August 2026 records when August is selected', function () {
    makeTestQuotation([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_number' => 'QT-AUG-1',
        'quotation_date' => '2026-08-10',
        'grand_total' => 5000,
        'subtotal' => 5000,
        'status' => 'DRAFT',
        'created_by' => $this->admin->id,
    ]);

    makeTestQuotation([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_number' => 'QT-SEP-1',
        'quotation_date' => '2026-09-10',
        'grand_total' => 7000,
        'subtotal' => 7000,
        'status' => 'DRAFT',
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->admin)->get(route('dashboard', [
        'month' => 8,
        'year' => 2026,
    ]));

    $response->assertOk();
    $response->assertViewHas('selectedMonth', 8);
    $response->assertViewHas('selectedYear', 2026);
    $response->assertViewHas('quotationCount', 1);
});

test('dashboard handles AJAX request and returns dynamic JSON payload', function () {
    makeTestQuotation([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_number' => 'QT-AJAX',
        'quotation_date' => '2026-09-10',
        'grand_total' => 25000,
        'subtotal' => 25000,
        'status' => 'ACCEPTED',
        'created_by' => $this->admin->id,
    ]);

    $invoice = makeTestInvoice([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_number' => 'INV-AJAX',
        'invoice_date' => '2026-09-14',
        'due_date' => '2026-09-28',
        'subtotal' => 20000,
        'grand_total' => 20000,
        'amount_paid' => 20000,
        'balance_amount' => 0,
        'status' => 'PAID',
        'created_by' => $this->admin->id,
    ]);

    Payment::create([
        'invoice_id' => $invoice->id,
        'payment_date' => '2026-09-14',
        'amount' => 20000,
        'payment_method' => 'BANK_TRANSFER',
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->admin)
        ->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])
        ->get(route('dashboard', [
            'month' => 9,
            'year' => 2026,
            'company_id' => $this->company->id,
        ]));

    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'selectedMonth' => 9,
        'selectedYear' => 2026,
        'quotationCount' => 1,
        'invoiceCount' => 1,
        'payments' => '20,000.00',
        'invoiceStatus' => [
            'paid' => 1,
            'partial' => 0,
            'unpaid' => 0,
        ],
    ]);

    $data = $response->json();
    expect($data['monthlyLabels'])->toBe(['Sep 2026']);
    expect($data['recentQuotations'])->toHaveCount(1);
    expect($data['recentInvoices'])->toHaveCount(1);
});
