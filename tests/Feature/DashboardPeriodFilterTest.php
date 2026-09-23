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

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $this->company = Company::factory()->create([
        'status' => 'ACTIVE',
        'currency' => 'LKR',
    ]);

    $this->template = CompanyTemplate::factory()->create([
        'company_id' => $this->company->id,
    ]);

    $this->customer = Customer::factory()->create([
        'company_id' => $this->company->id,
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
    Quotation::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_date' => '2026-08-15',
        'created_by' => $this->admin->id,
    ]);

    Quotation::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_date' => '2026-09-10',
        'created_by' => $this->admin->id,
    ]);

    $response = $this->actingAs($this->admin)->get(route('dashboard'));

    $response->assertOk();
    // In view data, selectedMonth should be 9 and selectedYear should be 2026
    $response->assertViewHas('selectedMonth', 9);
    $response->assertViewHas('selectedYear', 2026);
    $response->assertViewHas('quotationCount', 1);

    Carbon::setTestNow();
});

test('dashboard filters data for September 2026', function () {
    // Quotations
    Quotation::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_date' => '2026-09-05',
        'status' => 'ACCEPTED',
        'created_by' => $this->admin->id,
    ]);

    Quotation::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_date' => '2026-08-20',
        'status' => 'DRAFT',
        'created_by' => $this->admin->id,
    ]);

    // Invoices
    $sepInvoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_date' => '2026-09-08',
        'status' => 'PAID',
        'grand_total' => 15000,
        'amount_paid' => 15000,
        'balance_amount' => 0,
        'created_by' => $this->admin->id,
    ]);

    Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_date' => '2026-07-12',
        'status' => 'ISSUED',
        'grand_total' => 8000,
        'amount_paid' => 0,
        'balance_amount' => 8000,
        'created_by' => $this->admin->id,
    ]);

    // Payment in September
    Payment::factory()->create([
        'invoice_id' => $sepInvoice->id,
        'payment_date' => '2026-09-12',
        'amount' => 15000,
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
    Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_date' => '2026-03-10',
        'status' => 'PAID',
        'created_by' => $this->admin->id,
    ]);

    Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_date' => '2026-09-15',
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
    // August quotation
    Quotation::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_date' => '2026-08-10',
        'status' => 'DRAFT',
        'created_by' => $this->admin->id,
    ]);

    // September quotation
    Quotation::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_date' => '2026-09-10',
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
    Quotation::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'quotation_date' => '2026-09-10',
        'status' => 'ACCEPTED',
        'created_by' => $this->admin->id,
    ]);

    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'template_id' => $this->template->id,
        'invoice_date' => '2026-09-14',
        'status' => 'PAID',
        'grand_total' => 20000,
        'amount_paid' => 20000,
        'balance_amount' => 0,
        'created_by' => $this->admin->id,
    ]);

    Payment::factory()->create([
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
