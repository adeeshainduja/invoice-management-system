<?php

use App\Models\Company;
use App\Models\CompanyTemplate;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function setupPaymentTestEnvironment(): array
{
    $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'ACTIVE']);

    $company = Company::create([
        'name' => 'Payment Test Company '.uniqid(),
        'registration_number' => 'REG-'.rand(1000, 9999),
        'currency' => 'LKR',
        'address_line_1' => '100 Galle Road',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94112000000',
        'email' => 'company'.uniqid().'@example.com',
        'website' => 'https://example.com',
        'logo_path' => 'logos/test.png',
        'status' => 'ACTIVE',
        'quotation_prefix' => 'QT-',
        'invoice_prefix' => 'INV-',
        'quotation_next_number' => 1,
        'invoice_next_number' => 1,
    ]);

    $customer = Customer::create([
        'company_id' => $company->id,
        'customer_name' => 'Alice Customer',
        'business_name' => 'Alice Enterprise',
        'address_line_1' => '200 Main Street',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94770000000',
        'email' => 'alice'.uniqid().'@example.com',
        'status' => 'ACTIVE',
    ]);

    $invoiceTemplate = CompanyTemplate::create([
        'company_id' => $company->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Standard Invoice Template',
        'is_default' => true,
        'status' => 'ACTIVE',
    ]);

    return compact('admin', 'company', 'customer', 'invoiceTemplate');
}

function createPaymentTestInvoice(array $env, array $overrides = []): Invoice
{
    $grandTotal = $overrides['grand_total'] ?? 1000.00;
    $amountPaid = $overrides['amount_paid'] ?? 0.00;
    $balanceAmount = $overrides['balance_amount'] ?? ($grandTotal - $amountPaid);
    $status = $overrides['status'] ?? ($balanceAmount <= 0 ? 'PAID' : ($amountPaid > 0 ? 'PARTIALLY_PAID' : 'ISSUED'));

    $invoice = Invoice::create(array_merge([
        'company_id' => $env['company']->id,
        'customer_id' => $env['customer']->id,
        'template_id' => $env['invoiceTemplate']->id,
        'invoice_number' => 'INV-2026-'.rand(1000, 9999),
        'invoice_date' => now()->toDateString(),
        'due_date' => now()->addDays(30)->toDateString(),
        'subtotal' => $grandTotal,
        'discount_type' => 'NONE',
        'discount_value' => 0,
        'discount_amount' => 0,
        'tax_percentage' => 0,
        'tax_amount' => 0,
        'vat_enabled' => false,
        'vat_percentage' => 0,
        'vat_amount' => 0,
        'additional_charges' => 0,
        'grand_total' => $grandTotal,
        'amount_paid' => $amountPaid,
        'balance_amount' => $balanceAmount,
        'status' => $status,
        'created_by' => $env['admin']->id,
        'company_snapshot' => $env['company']->toArray(),
        'customer_snapshot' => $env['customer']->toArray(),
        'template_snapshot' => $env['invoiceTemplate']->toArray(),
    ], $overrides));

    DB::table('invoice_items')->insert([
        'invoice_id' => $invoice->id,
        'sort_order' => 1,
        'item_name' => 'Item 1',
        'quantity' => 1,
        'unit_price' => $grandTotal,
        'discount_type' => 'NONE',
        'discount_value' => 0,
        'discount_amount' => 0,
        'tax_percentage' => 0,
        'tax_amount' => 0,
        'line_total' => $grandTotal,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $invoice;
}

test('create invoice without payment creates ISSUED invoice with 0 paid and no payment records', function () {
    $env = setupPaymentTestEnvironment();

    $response = $this->actingAs($env['admin'])->post(route('invoices.store'), [
        'company_id' => $env['company']->id,
        'customer_id' => $env['customer']->id,
        'template_id' => $env['invoiceTemplate']->id,
        'invoice_date' => now()->toDateString(),
        'due_date' => now()->addDays(14)->toDateString(),
        'items' => [
            [
                'item_name' => 'Development Services',
                'description' => 'Web App Dev',
                'quantity' => 2,
                'unit' => 'hours',
                'unit_price' => 500,
                'discount_type' => 'NONE',
                'discount_value' => 0,
                'tax_percentage' => 0,
            ],
        ],
        // No payment fields provided
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('invoices', [
        'company_id' => $env['company']->id,
        'grand_total' => 1000.00,
        'amount_paid' => 0.00,
        'balance_amount' => 1000.00,
        'status' => 'ISSUED',
    ]);

    $invoice = Invoice::where('company_id', $env['company']->id)->latest('id')->first();
    $this->assertDatabaseMissing('payments', [
        'invoice_id' => $invoice->id,
    ]);
});

test('create invoice with full payment creates PAID invoice with payment record', function () {
    $env = setupPaymentTestEnvironment();

    $response = $this->actingAs($env['admin'])->post(route('invoices.store'), [
        'company_id' => $env['company']->id,
        'customer_id' => $env['customer']->id,
        'template_id' => $env['invoiceTemplate']->id,
        'invoice_date' => now()->toDateString(),
        'items' => [
            [
                'item_name' => 'Consulting',
                'quantity' => 1,
                'unit_price' => 1500,
                'discount_type' => 'NONE',
                'discount_value' => 0,
                'tax_percentage' => 0,
            ],
        ],
        'payment_amount' => 1500,
        'payment_method' => 'BANK_TRANSFER',
        'payment_date' => now()->toDateString(),
        'payment_reference' => 'TXN-12345',
        'payment_notes' => 'Full advance payment',
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('invoices', [
        'company_id' => $env['company']->id,
        'grand_total' => 1500.00,
        'amount_paid' => 1500.00,
        'balance_amount' => 0.00,
        'status' => 'PAID',
    ]);

    $invoice = Invoice::where('company_id', $env['company']->id)->latest('id')->first();
    $this->assertDatabaseHas('payments', [
        'invoice_id' => $invoice->id,
        'amount' => 1500.00,
        'payment_method' => 'BANK_TRANSFER',
        'reference' => 'TXN-12345',
    ]);
});

test('create invoice with partial payment creates PARTIALLY_PAID invoice with payment record', function () {
    $env = setupPaymentTestEnvironment();

    $response = $this->actingAs($env['admin'])->post(route('invoices.store'), [
        'company_id' => $env['company']->id,
        'customer_id' => $env['customer']->id,
        'template_id' => $env['invoiceTemplate']->id,
        'invoice_date' => now()->toDateString(),
        'items' => [
            [
                'item_name' => 'Design Project',
                'quantity' => 1,
                'unit_price' => 2000,
                'discount_type' => 'NONE',
                'discount_value' => 0,
                'tax_percentage' => 0,
            ],
        ],
        'payment_amount' => 600,
        'payment_method' => 'CASH',
        'payment_date' => now()->toDateString(),
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('invoices', [
        'company_id' => $env['company']->id,
        'grand_total' => 2000.00,
        'amount_paid' => 600.00,
        'balance_amount' => 1400.00,
        'status' => 'PARTIALLY_PAID',
    ]);

    $invoice = Invoice::where('company_id', $env['company']->id)->latest('id')->first();
    $this->assertDatabaseHas('payments', [
        'invoice_id' => $invoice->id,
        'amount' => 600.00,
        'payment_method' => 'CASH',
    ]);
});

test('payment create view displays invoice summary and remaining balance', function () {
    $env = setupPaymentTestEnvironment();
    $invoice = createPaymentTestInvoice($env, [
        'grand_total' => 5000.00,
        'amount_paid' => 1000.00,
        'balance_amount' => 4000.00,
        'status' => 'PARTIALLY_PAID',
    ]);

    $response = $this->actingAs($env['admin'])
        ->get(route('payments.create', ['invoice_id' => $invoice->id]));

    $response->assertOk();
    $response->assertSee($invoice->invoice_number);
    $response->assertSee('Alice Enterprise');
    $response->assertSee('4,000.00');
    $response->assertSee('Record Payment');
});

test('payment create view redirects if invoice is already fully paid', function () {
    $env = setupPaymentTestEnvironment();
    $invoice = createPaymentTestInvoice($env, [
        'grand_total' => 1000.00,
        'amount_paid' => 1000.00,
        'balance_amount' => 0.00,
        'status' => 'PAID',
    ]);

    $response = $this->actingAs($env['admin'])
        ->get(route('payments.create', ['invoice_id' => $invoice->id]));

    $response->assertRedirect(route('invoices.show', $invoice->id));
    $response->assertSessionHas('info');
});

test('payment create view redirects if invoice is cancelled', function () {
    $env = setupPaymentTestEnvironment();
    $invoice = createPaymentTestInvoice($env, [
        'grand_total' => 1000.00,
        'amount_paid' => 0.00,
        'balance_amount' => 1000.00,
        'status' => 'CANCELLED',
    ]);

    $response = $this->actingAs($env['admin'])
        ->get(route('payments.create', ['invoice_id' => $invoice->id]));

    $response->assertRedirect(route('invoices.show', $invoice->id));
    $response->assertSessionHas('error');
});

test('record payment successfully reduces balance and updates invoice status', function () {
    $env = setupPaymentTestEnvironment();
    $invoice = createPaymentTestInvoice($env, [
        'grand_total' => 2000.00,
        'amount_paid' => 0.00,
        'balance_amount' => 2000.00,
        'status' => 'ISSUED',
    ]);

    $response = $this->actingAs($env['admin'])->post(route('payments.store'), [
        'invoice_id' => $invoice->id,
        'payment_amount' => 500.00,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'BANK_TRANSFER',
        'reference' => 'TXN-ABC-01',
        'notes' => 'First partial payment',
    ]);

    $response->assertRedirect(route('invoices.show', $invoice->id));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'amount_paid' => 500.00,
        'balance_amount' => 1500.00,
        'status' => 'PARTIALLY_PAID',
    ]);

    $this->assertDatabaseHas('payments', [
        'invoice_id' => $invoice->id,
        'amount' => 500.00,
        'payment_method' => 'BANK_TRANSFER',
        'reference' => 'TXN-ABC-01',
    ]);
});

test('multiple partial payments progressively reduce balance until invoice becomes PAID', function () {
    $env = setupPaymentTestEnvironment();
    $invoice = createPaymentTestInvoice($env, [
        'grand_total' => 3000.00,
        'amount_paid' => 0.00,
        'balance_amount' => 3000.00,
        'status' => 'ISSUED',
    ]);

    // Payment 1: 1000
    $this->actingAs($env['admin'])->post(route('payments.store'), [
        'invoice_id' => $invoice->id,
        'payment_amount' => 1000.00,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'BANK_TRANSFER',
    ]);

    $invoice->refresh();
    expect((float) $invoice->amount_paid)->toEqual(1000.00)
        ->and((float) $invoice->balance_amount)->toEqual(2000.00)
        ->and($invoice->status)->toEqual('PARTIALLY_PAID');

    // Payment 2: 1500
    $this->actingAs($env['admin'])->post(route('payments.store'), [
        'invoice_id' => $invoice->id,
        'payment_amount' => 1500.00,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'CARD',
    ]);

    $invoice->refresh();
    expect((float) $invoice->amount_paid)->toEqual(2500.00)
        ->and((float) $invoice->balance_amount)->toEqual(500.00)
        ->and($invoice->status)->toEqual('PARTIALLY_PAID');

    // Payment 3: final 500
    $this->actingAs($env['admin'])->post(route('payments.store'), [
        'invoice_id' => $invoice->id,
        'payment_amount' => 500.00,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'CASH',
    ]);

    $invoice->refresh();
    expect((float) $invoice->amount_paid)->toEqual(3000.00)
        ->and((float) $invoice->balance_amount)->toEqual(0.00)
        ->and($invoice->status)->toEqual('PAID');

    // 3 payment records should exist
    expect(DB::table('payments')->where('invoice_id', $invoice->id)->count())->toEqual(3);
});

test('overpayment beyond remaining balance is rejected with validation error', function () {
    $env = setupPaymentTestEnvironment();
    $invoice = createPaymentTestInvoice($env, [
        'grand_total' => 1000.00,
        'amount_paid' => 400.00,
        'balance_amount' => 600.00,
        'status' => 'PARTIALLY_PAID',
    ]);

    $response = $this->actingAs($env['admin'])->post(route('payments.store'), [
        'invoice_id' => $invoice->id,
        'payment_amount' => 600.01,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'CASH',
    ]);

    $response->assertSessionHasErrors('payment_amount');

    // Balance should remain unchanged
    $invoice->refresh();
    expect((float) $invoice->balance_amount)->toEqual(600.00);
});

test('payment amount of zero or negative is rejected', function () {
    $env = setupPaymentTestEnvironment();
    $invoice = createPaymentTestInvoice($env, [
        'grand_total' => 1000.00,
        'amount_paid' => 0.00,
        'balance_amount' => 1000.00,
        'status' => 'ISSUED',
    ]);

    $response = $this->actingAs($env['admin'])->post(route('payments.store'), [
        'invoice_id' => $invoice->id,
        'payment_amount' => 0,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'CASH',
    ]);

    $response->assertSessionHasErrors('payment_amount');

    $responseNeg = $this->actingAs($env['admin'])->post(route('payments.store'), [
        'invoice_id' => $invoice->id,
        'payment_amount' => -100,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'CASH',
    ]);

    $responseNeg->assertSessionHasErrors('payment_amount');
});

test('payments require active company access', function () {
    $env = setupPaymentTestEnvironment();
    $invoice = createPaymentTestInvoice($env);

    // Create another company and user that only has access to company 2
    $otherCompany = Company::create([
        'name' => 'Other Company',
        'registration_number' => 'REG-9999',
        'currency' => 'LKR',
        'address_line_1' => '99 Other St',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94119999999',
        'email' => 'other@example.com',
        'website' => 'https://other.com',
        'logo_path' => 'logos/other.png',
        'status' => 'ACTIVE',
        'quotation_prefix' => 'QT-',
        'invoice_prefix' => 'INV-',
        'quotation_next_number' => 1,
        'invoice_next_number' => 1,
    ]);

    $regularUser = User::factory()->create(['role' => 'USER', 'status' => 'ACTIVE']);
    $regularUser->companies()->attach($otherCompany->id);

    // Trying to access invoice from first company should abort 403
    $response = $this->actingAs($regularUser)
        ->get(route('payments.create', ['invoice_id' => $invoice->id]));

    $response->assertForbidden();

    $responsePost = $this->actingAs($regularUser)->post(route('payments.store'), [
        'invoice_id' => $invoice->id,
        'payment_amount' => 100,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'CASH',
    ]);

    $responsePost->assertForbidden();
});

test('invoices index displays Payment action in View Edit Payment Export PDF order', function () {
    $env = setupPaymentTestEnvironment();
    $unpaidInvoice = createPaymentTestInvoice($env, [
        'grand_total' => 1000.00,
        'amount_paid' => 0.00,
        'balance_amount' => 1000.00,
        'status' => 'ISSUED',
    ]);

    $paidInvoice = createPaymentTestInvoice($env, [
        'grand_total' => 500.00,
        'amount_paid' => 500.00,
        'balance_amount' => 0.00,
        'status' => 'PAID',
    ]);

    $response = $this->actingAs($env['admin'])->get(route('invoices.index', ['company_id' => $env['company']->id]));

    $response->assertOk();
    $content = $response->getContent();

    // Verify Payment link is present for unpaid invoice
    expect($content)->toContain(route('payments.create', ['invoice_id' => $unpaidInvoice->id]));

    // Verify "View", "Edit", "Payment", "Export PDF" order
    $viewPos = strpos($content, route('invoices.show', $unpaidInvoice->id));
    $editPos = strpos($content, route('invoices.edit', $unpaidInvoice->id));
    $payPos = strpos($content, route('payments.create', ['invoice_id' => $unpaidInvoice->id]));
    $pdfPos = strpos($content, route('invoices.pdf', $unpaidInvoice->id));

    expect($viewPos)->toBeLessThan($editPos)
        ->and($editPos)->toBeLessThan($payPos)
        ->and($payPos)->toBeLessThan($pdfPos);
});

test('template access authorization properly allows assigned templates and blocks unassigned ones', function () {
    $env = setupPaymentTestEnvironment();

    $regularUser = User::factory()->create(['role' => 'USER', 'status' => 'ACTIVE']);
    $regularUser->companies()->attach($env['company']->id);
    $regularUser->permissions()->attach(
        DB::table('permissions')->whereIn('key', ['invoices.create', 'invoices.view'])->pluck('id')
    );

    // Case 1: Template belonging to another company the user has no access to -> 403
    $otherCompany = Company::create([
        'name' => 'Other Co',
        'registration_number' => 'PV-8888',
        'currency' => 'LKR',
        'address_line_1' => '123 Other St',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94119999999',
        'email' => 'other@co.lk',
        'website' => 'https://other.lk',
        'logo_path' => '',
        'status' => 'ACTIVE',
        'quotation_prefix' => 'OTH-QT',
        'invoice_prefix' => 'OTH-INV',
    ]);
    $otherTemplate = CompanyTemplate::create([
        'company_id' => $otherCompany->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Other Co Invoice',
        'is_default' => 1,
    ]);

    $responseForbidden = $this->actingAs($regularUser)->post(route('invoices.store'), [
        'company_id' => $env['company']->id,
        'customer_id' => $env['customer']->id,
        'template_id' => $otherTemplate->id,
        'invoice_date' => now()->toDateString(),
        'items' => [
            [
                'item_name' => 'Service',
                'quantity' => 1,
                'unit_price' => 100,
                'discount_type' => 'NONE',
                'discount_value' => 0,
                'tax_percentage' => 0,
            ],
        ],
    ]);

    $responseForbidden->assertForbidden();

    // Case 2: Template belonging to user's assigned company -> 302 Redirect (Created successfully)
    $responseAllowed = $this->actingAs($regularUser)->post(route('invoices.store'), [
        'company_id' => $env['company']->id,
        'customer_id' => $env['customer']->id,
        'template_id' => $env['invoiceTemplate']->id,
        'invoice_date' => now()->toDateString(),
        'items' => [
            [
                'item_name' => 'Service',
                'quantity' => 1,
                'unit_price' => 100,
                'discount_type' => 'NONE',
                'discount_value' => 0,
                'tax_percentage' => 0,
            ],
        ],
    ]);

    $responseAllowed->assertRedirect();
});
