<?php

use App\Models\Company;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\User;
use Database\Seeders\FinanceCategorySeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(FinanceCategorySeeder::class);

    $this->user = User::factory()->create([
        'status' => 'ACTIVE',
        'role' => 'ADMIN',
    ]);

    $this->company = Company::create([
        'name' => 'Finance Test Company '.uniqid(),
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
        'vat_enabled' => true,
        'tax_percentage' => 18.00,
    ]);

    $this->user->companies()->attach($this->company->id);
    $this->actingAs($this->user);
});

test('can view incomes index page', function () {
    $response = $this->get(route('incomes.index', ['company_id' => $this->company->id]));
    $response->assertOk();
    $response->assertSee('Daily Income');
});

test('can record a direct income with VAT and SSCL calculations', function () {
    $category = IncomeCategory::where('name', 'Owner Contribution')->first();

    $payload = [
        'income_date' => now()->toDateString(),
        'category_id' => $category->id,
        'title' => 'Director capital contribution for branch expansion',
        'amount' => 100000.00,
        'sscl_enabled' => true,
        'sscl_percentage' => 2.50,
        'sscl_amount' => 2500.00,
        'vat_enabled' => true,
        'vat_percentage' => 18.00,
        'vat_amount' => 18450.00,
        'total_amount' => 120950.00,
        'payment_method' => 'BANK_TRANSFER',
        'reference' => 'SLTB-TRF-00129',
    ];

    $response = $this->post(route('incomes.store'), $payload);
    $response->assertRedirect(route('incomes.index'));

    $this->assertDatabaseHas('incomes', [
        'company_id' => $this->company->id,
        'category_id' => $category->id,
        'source_type' => 'DIRECT_INCOME',
        'title' => 'Director capital contribution for branch expansion',
        'amount' => '100000.00',
        'total_amount' => '120950.00',
    ]);
});

test('can update a direct income entry', function () {
    $category = IncomeCategory::where('name', 'Project Commission')->first();

    $income = Income::create([
        'company_id' => $this->company->id,
        'category_id' => $category->id,
        'source_type' => 'DIRECT_INCOME',
        'title' => 'Initial commission',
        'amount' => 50000.00,
        'total_amount' => 50000.00,
        'payment_method' => 'CASH',
        'income_date' => now()->toDateString(),
        'created_by' => $this->user->id,
    ]);

    $response = $this->put(route('incomes.update', $income->id), [
        'category_id' => $category->id,
        'title' => 'Updated commission for project X',
        'amount' => 60000.00,
        'payment_method' => 'BANK_TRANSFER',
        'income_date' => now()->toDateString(),
    ]);

    $response->assertRedirect(route('incomes.index'));

    $this->assertDatabaseHas('incomes', [
        'id' => $income->id,
        'title' => 'Updated commission for project X',
        'amount' => '60000.00',
    ]);
});

test('can delete a direct income entry', function () {
    $category = IncomeCategory::where('name', 'Other Income')->first();

    $income = Income::create([
        'company_id' => $this->company->id,
        'category_id' => $category->id,
        'source_type' => 'DIRECT_INCOME',
        'title' => 'To be deleted',
        'amount' => 5000.00,
        'total_amount' => 5000.00,
        'payment_method' => 'CASH',
        'income_date' => now()->toDateString(),
        'created_by' => $this->user->id,
    ]);

    $response = $this->delete(route('incomes.destroy', $income->id));
    $response->assertRedirect(route('incomes.index'));

    $this->assertDatabaseMissing('incomes', ['id' => $income->id]);
});

test('can view expenses index page', function () {
    $response = $this->get(route('expenses.index', ['company_id' => $this->company->id]));
    $response->assertOk();
    $response->assertSee('Daily Expenses');
});

test('can record an expense with VAT calculation', function () {
    $category = ExpenseCategory::where('name', 'Office Rent')->first();

    $payload = [
        'expense_date' => now()->toDateString(),
        'category_id' => $category->id,
        'title' => 'Monthly Office Rental - November',
        'net_amount' => 80000.00,
        'vat_enabled' => true,
        'vat_percentage' => 18.00,
        'vat_amount' => 14400.00,
        'total_amount' => 94400.00,
        'payment_method' => 'BANK_TRANSFER',
        'reference' => 'RENT-INV-2026-11',
    ];

    $response = $this->post(route('expenses.store'), $payload);
    $response->assertRedirect(route('expenses.index'));

    $this->assertDatabaseHas('expenses', [
        'company_id' => $this->company->id,
        'category_id' => $category->id,
        'title' => 'Monthly Office Rental - November',
        'net_amount' => '80000.00',
        'vat_amount' => '14400.00',
        'total_amount' => '94400.00',
    ]);
});

test('can create custom categories via AJAX', function () {
    $incomeRes = $this->postJson(route('incomes.categories.store'), [
        'name' => 'Govt Grant',
    ]);
    $incomeRes->assertOk();
    $this->assertDatabaseHas('income_categories', ['name' => 'Govt Grant']);

    $expenseRes = $this->postJson(route('expenses.categories.store'), [
        'name' => 'Courier & Freight',
        'description' => 'Parcel shipping charges',
    ]);
    $expenseRes->assertOk();
    $this->assertDatabaseHas('expense_categories', ['name' => 'Courier & Freight']);
});

test('can manage payment methods in settings', function () {
    $res = $this->get(route('settings.payment-methods.index', ['company_id' => $this->company->id]));
    $res->assertOk();
    $res->assertSee('Payment Methods');
    $res->assertSee('Bank Transfer');

    $createRes = $this->post(route('settings.payment-methods.store'), [
        'name' => 'Online Gateway (Stripe)',
        'description' => 'Credit card payments via Stripe',
    ]);
    $createRes->assertRedirect(route('settings.payment-methods.index'));

    $this->assertDatabaseHas('payment_methods', [
        'name' => 'Online Gateway (Stripe)',
        'code' => 'ONLINE_GATEWAY_STRIPE',
    ]);
});

test('can view financial statement with opening balance, incomes and expenses', function () {
    $response = $this->get(route('statements.index', [
        'company_id' => $this->company->id,
        'year' => now()->year,
        'month' => now()->month,
    ]));

    $response->assertOk();
    $response->assertSee('Financial Statement');
    $response->assertSee('Opening Balance');
    $response->assertSee('Total Inflow (Income)');
    $response->assertSee('Total Outflow (Expenses)');
    $response->assertSee('Running Balance');
});

test('can view financial calendar with daily breakdown', function () {
    $response = $this->get(route('calendar.index', [
        'company_id' => $this->company->id,
        'year' => now()->year,
        'month' => now()->month,
    ]));

    $response->assertOk();
    $response->assertSee('Financial Calendar');
    $response->assertSee('Invoices Issued');
    $response->assertSee('Quotations Given');
    $response->assertSee('Total Inflow (Income)');
    $response->assertSee('Total Outflow (Expense)');
});
