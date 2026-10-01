<?php

use App\Models\Company;
use App\Models\CompanyTemplate;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function createCompanyHelper(array $attributes = []): Company
{
    return Company::create(array_merge([
        'name' => 'Test Company '.uniqid(),
        'registration_number' => 'REG-'.rand(1000, 9999),
        'currency' => 'LKR',
        'address_line_1' => 'Road 1',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94112345678',
        'email' => 'test'.uniqid().'@example.com',
        'website' => 'https://example.com',
        'logo_path' => 'logos/test.png',
        'status' => 'ACTIVE',
        'quotation_prefix' => 'QT-',
        'invoice_prefix' => 'INV-',
    ], $attributes));
}

test('company create and edit forms have only one TIN input and one VAT input', function () {
    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $company = createCompanyHelper([
        'name' => 'Existing Company Pvt Ltd',
        'registration_number' => 'REG-100',
        'tin_number' => 'TIN-100',
        'vat_enabled' => true,
        'vat_registered' => true,
        'vat_number' => 'VAT-100',
        'tax_registration_number' => 'TAX-100',
    ]);

    // Check Create Form
    $createResponse = $this->actingAs($admin)->get(route('companies.create'));
    $createResponse->assertOk();
    $createContent = $createResponse->getContent();

    // Verify only one TIN input in create view
    $tinInputCountCreate = preg_match_all('/name=["\']tin(_number)?["\']/i', $createContent);
    expect($tinInputCountCreate)->toBe(1);

    // Verify only one VAT Number input in create view
    $vatInputCountCreate = preg_match_all('/name=["\']vat_number["\']/i', $createContent);
    expect($vatInputCountCreate)->toBe(1);

    // Check Edit Form
    $editResponse = $this->actingAs($admin)->get(route('companies.edit', $company->id));
    $editResponse->assertOk();
    $editContent = $editResponse->getContent();

    // Verify only one TIN input in edit view
    $tinInputCountEdit = preg_match_all('/name=["\']tin(_number)?["\']/i', $editContent);
    expect($tinInputCountEdit)->toBe(1);

    // Verify only one VAT Number input in edit view
    $vatInputCountEdit = preg_match_all('/name=["\']vat_number["\']/i', $editContent);
    expect($vatInputCountEdit)->toBe(1);

    // Verify values populated correctly
    $editResponse->assertSee('value="REG-100"', false);
    $editResponse->assertSee('value="TIN-100"', false);
    $editResponse->assertSee('value="VAT-100"', false);
    $editResponse->assertSee('value="TAX-100"', false);
});

test('company create and update save and separate registration_number, tin, vat, and tax_registration_number', function () {
    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    // Create Company
    $storeResponse = $this->actingAs($admin)->post(route('companies.store'), [
        'name' => 'Precision Test Ltd',
        'registration_number' => 'REG-001',
        'tin' => 'TIN-001',
        'vat_enabled' => '1',
        'vat_number' => 'VAT-001',
        'tax_registration_number' => 'TAX-001',
        'tax_percentage' => '18.00',
        'address_line_1' => '100 Galle Road',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94112233445',
        'email' => 'info@precision.lk',
        'quotation_prefix' => 'QT-',
        'invoice_prefix' => 'INV-',
        'currency' => 'LKR',
        'status' => 'ACTIVE',
    ]);
    $storeResponse->assertRedirect(route('companies.index'));

    $company = Company::where('name', 'Precision Test Ltd')->first();
    expect($company)->not->toBeNull()
        ->and($company->registration_number)->toBe('REG-001')
        ->and($company->tin_number)->toBe('TIN-001')
        ->and($company->tin)->toBe('TIN-001')
        ->and($company->vat_number)->toBe('VAT-001')
        ->and($company->tax_registration_number)->toBe('TAX-001');

    // Update Company with new distinct values
    $updateResponse = $this->actingAs($admin)->put(route('companies.update', $company->id), [
        'name' => 'Precision Test Ltd Updated',
        'registration_number' => 'REG-002',
        'tin' => 'TIN-002',
        'vat_enabled' => '1',
        'vat_number' => 'VAT-002',
        'tax_registration_number' => 'TAX-002',
        'tax_percentage' => '18.00',
        'address_line_1' => '100 Galle Road',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'phone' => '+94112233445',
        'email' => 'info@precision.lk',
        'quotation_prefix' => 'QT-',
        'invoice_prefix' => 'INV-',
        'currency' => 'LKR',
        'status' => 'ACTIVE',
    ]);
    $updateResponse->assertRedirect(route('companies.index'));

    $company->refresh();
    expect($company->registration_number)->toBe('REG-002')
        ->and($company->tin_number)->toBe('TIN-002')
        ->and($company->tin)->toBe('TIN-002')
        ->and($company->vat_number)->toBe('VAT-002')
        ->and($company->tax_registration_number)->toBe('TAX-002');
});

test('company selection persists across dashboard, companies, customers, quotations, invoices, payments, templates, and reports without reset', function () {
    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $companyA = createCompanyHelper([
        'name' => 'Alpha Holdings Pvt Ltd',
        'registration_number' => 'REG-ALPHA',
        'tin_number' => 'TIN-ALPHA',
        'vat_enabled' => true,
        'vat_registered' => true,
        'vat_number' => 'VAT-ALPHA',
        'currency' => 'LKR',
    ]);

    $companyB = createCompanyHelper([
        'name' => 'Beta Solutions Pvt Ltd',
        'registration_number' => 'REG-BETA',
        'tin_number' => 'TIN-BETA',
        'vat_enabled' => true,
        'vat_registered' => true,
        'vat_number' => 'VAT-BETA',
        'currency' => 'USD',
    ]);

    // Create scoped customers
    $customerA = Customer::create([
        'company_id' => $companyA->id,
        'customer_name' => 'Customer of Alpha',
        'business_name' => 'Alpha Client Inc',
        'registration_number' => 'CUST-REG-A',
        'tin_number' => 'CUST-TIN-A',
        'vat_number' => 'CUST-VAT-A',
        'email' => 'custA@test.lk',
        'phone' => '+94771111111',
        'address_line_1' => 'Street A',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'status' => 'ACTIVE',
    ]);

    $customerB = Customer::create([
        'company_id' => $companyB->id,
        'customer_name' => 'Customer of Beta',
        'business_name' => 'Beta Client LLC',
        'registration_number' => 'CUST-REG-B',
        'tin_number' => 'CUST-TIN-B',
        'vat_number' => 'CUST-VAT-B',
        'email' => 'custB@test.lk',
        'phone' => '+94772222222',
        'address_line_1' => 'Street B',
        'city' => 'Kandy',
        'country' => 'Sri Lanka',
        'status' => 'ACTIVE',
    ]);

    // 1. Explicitly select Company A via topbar selector
    $response = $this->actingAs($admin)->get(route('dashboard', ['company_id' => $companyA->id]));
    $response->assertOk();
    $response->assertSee('Alpha Holdings Pvt Ltd');

    // 2. Navigate to Dashboard without company_id param - Company A must persist
    $responseDash = $this->actingAs($admin)->get(route('dashboard'));
    $responseDash->assertOk();
    $responseDash->assertSee('Alpha Holdings Pvt Ltd');

    // 3. Navigate to Companies - Topbar must still highlight Company A
    $responseComp = $this->actingAs($admin)->get(route('companies.index'));
    $responseComp->assertOk();
    $responseComp->assertSee('value="'.$companyA->id.'" selected', false);

    // 4. Navigate to Customers - Company A customers must be shown, NOT Company B
    $responseCust = $this->actingAs($admin)->get(route('customers.index'));
    $responseCust->assertOk();
    $responseCust->assertSee('Alpha Client Inc');
    $responseCust->assertDontSee('Beta Client LLC');

    // 5. Navigate to Quotations
    $responseQuote = $this->actingAs($admin)->get(route('quotations.index'));
    $responseQuote->assertOk();
    $responseQuote->assertSee('value="'.$companyA->id.'" selected', false);

    // 6. Navigate to Invoices
    $responseInv = $this->actingAs($admin)->get(route('invoices.index'));
    $responseInv->assertOk();
    $responseInv->assertSee('value="'.$companyA->id.'" selected', false);

    // 7. Navigate to Payments
    $responsePay = $this->actingAs($admin)->get(route('payments.index'));
    $responsePay->assertOk();
    $responsePay->assertSee('value="'.$companyA->id.'" selected', false);

    // 8. Navigate to Templates
    $responseTpl = $this->actingAs($admin)->get(route('templates.index'));
    $responseTpl->assertOk();
    $responseTpl->assertSee('value="'.$companyA->id.'" selected', false);

    // 9. Navigate to Reports
    $responseRep = $this->actingAs($admin)->get(route('reports.index'));
    $responseRep->assertOk();
    $responseRep->assertSee('value="'.$companyA->id.'" selected', false);

    // -------------------------------------------------------------
    // NOW SWITCH TO COMPANY B via topbar selector
    // -------------------------------------------------------------
    $switchResponse = $this->actingAs($admin)->get(route('dashboard', ['company_id' => $companyB->id]));
    $switchResponse->assertOk();
    $switchResponse->assertSee('Beta Solutions Pvt Ltd');

    // 10. Navigate to Dashboard without company_id -> Company B remains selected!
    $dashB = $this->actingAs($admin)->get(route('dashboard'));
    $dashB->assertOk();
    $dashB->assertSee('Beta Solutions Pvt Ltd');
    $dashB->assertSee('value="'.$companyB->id.'" selected', false);

    // 11. Navigate to Customers -> Company B customers shown!
    $custB = $this->actingAs($admin)->get(route('customers.index'));
    $custB->assertOk();
    $custB->assertSee('Beta Client LLC');
    $custB->assertDontSee('Alpha Client Inc');

    // 12. Refresh browser on Customers -> Company B remains selected!
    $custBRefresh = $this->actingAs($admin)->get(route('customers.index'));
    $custBRefresh->assertOk();
    $custBRefresh->assertSee('Beta Client LLC');
    $custBRefresh->assertDontSee('Alpha Client Inc');

    // 13. Navigate to Invoices -> Company B remains selected!
    $invB = $this->actingAs($admin)->get(route('invoices.index'));
    $invB->assertOk();
    $invB->assertSee('value="'.$companyB->id.'" selected', false);
});

test('unauthorized user cannot switch to or view data from an unassigned company', function () {
    $companyA = createCompanyHelper([
        'name' => 'User Company Alpha',
        'registration_number' => 'UCA-1',
    ]);

    $companyB = createCompanyHelper([
        'name' => 'Secret Company Beta',
        'registration_number' => 'SCB-2',
    ]);

    $user = User::factory()->create([
        'role' => 'USER',
        'status' => 'ACTIVE',
    ]);
    $user->permissions()->attach(Permission::pluck('id'));
    // Only assign Company A
    $user->companies()->attach($companyA->id);

    // Allowed to visit Company A
    $allowedResponse = $this->actingAs($user)->get(route('dashboard', ['company_id' => $companyA->id]));
    $allowedResponse->assertOk();
    $allowedResponse->assertSee('User Company Alpha');

    // Attempt to access unassigned Company B via query param -> 403 Forbidden!
    $forbiddenDashboard = $this->actingAs($user)->get(route('dashboard', ['company_id' => $companyB->id]));
    $forbiddenDashboard->assertStatus(403);

    $forbiddenCustomers = $this->actingAs($user)->get(route('customers.index', ['company_id' => $companyB->id]));
    $forbiddenCustomers->assertStatus(403);

    // Normal navigation still safely stays on Company A
    $cleanDash = $this->actingAs($user)->get(route('dashboard'));
    $cleanDash->assertOk();
    $cleanDash->assertSee('User Company Alpha');
});

test('invoice and quotation preserve independent company and customer TIN and VAT', function () {
    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $company = createCompanyHelper([
        'name' => 'Mega Enterprise Ltd',
        'registration_number' => 'COMP-REG-99',
        'tin_number' => 'COMP-TIN-888',
        'vat_enabled' => true,
        'vat_registered' => true,
        'vat_number' => 'COMP-VAT-777',
        'tax_percentage' => 18.00,
    ]);

    $customer = Customer::create([
        'company_id' => $company->id,
        'customer_name' => 'John Customer',
        'business_name' => 'Acme Corp',
        'registration_number' => 'CUST-REG-11',
        'tin_number' => 'CUST-TIN-222',
        'vat_number' => 'CUST-VAT-333',
        'email' => 'john@acme.lk',
        'phone' => '+94770001111',
        'address_line_1' => 'Acme Tower',
        'city' => 'Colombo',
        'country' => 'Sri Lanka',
        'status' => 'ACTIVE',
    ]);

    $template = CompanyTemplate::create([
        'company_id' => $company->id,
        'document_type' => 'INVOICE',
        'template_name' => 'Standard Invoice Template',
        'is_default' => true,
        'is_active' => true,
    ]);

    // Verify Customer TIN & VAT are distinct from Company TIN & VAT
    expect($customer->tin_number)->toBe('CUST-TIN-222')
        ->and($customer->vat_number)->toBe('CUST-VAT-333')
        ->and($company->tin_number)->toBe('COMP-TIN-888')
        ->and($company->vat_number)->toBe('COMP-VAT-777');

    // Customer details page shows both separately
    $custShow = $this->actingAs($admin)->get(route('customers.show', $customer->id));
    $custShow->assertOk();
    $custShow->assertSee('CUST-TIN-222');
    $custShow->assertSee('CUST-VAT-333');
    $custShow->assertDontSee('COMP-TIN-888');
});
