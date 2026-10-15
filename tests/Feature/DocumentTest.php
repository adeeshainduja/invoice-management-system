<?php

use App\Models\Company;
use App\Models\Document;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createTestCompany(string $name): Company
{
    return Company::create([
        'name' => $name,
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
}

test('guests are redirected to login when visiting documents', function () {
    $response = $this->get(route('documents.index'));

    $response->assertRedirect(route('login'));
});

test('user without documents.view permission receives forbidden response', function () {
    $this->seed(PermissionSeeder::class);

    $user = User::factory()->create([
        'role' => 'USER',
        'status' => 'ACTIVE',
    ]);

    $response = $this->actingAs($user)->get(route('documents.index'));

    $response->assertStatus(403);
});

test('user with permission can view documents and sees sidebar link', function () {
    $this->seed(PermissionSeeder::class);

    $company = createTestCompany('Alpha Corporation');

    $user = User::factory()->create([
        'role' => 'USER',
        'status' => 'ACTIVE',
    ]);
    $user->accessibleCompanies()->attach($company);

    $perm = Permission::where('key', 'documents.view')->first();
    $user->permissions()->attach($perm);

    $response = $this->actingAs($user)->get(route('documents.index'));

    $response->assertOk();
    $response->assertSee('Company Documents');
    $response->assertSee('Alpha Corporation');
    $response->assertSee(route('documents.index'));
});

test('user can upload allowed document formats and it isolates to active company', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $company1 = createTestCompany('Company One');
    $company2 = createTestCompany('Company Two');

    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    // 1. Upload PDF for Company 1
    $pdfFile = UploadedFile::fake()->create('tax-certificate.pdf', 500, 'application/pdf');

    $response = $this->actingAs($admin)->post(route('documents.store'), [
        'company_id' => $company1->id,
        'name' => 'Tax Certificate 2026',
        'document_file' => $pdfFile,
        'description' => 'Official tax certificate',
    ]);

    $response->assertRedirect(route('documents.index', ['company_id' => $company1->id]));
    $response->assertSessionHas('success');

    // 2. Upload Excel for Company 2
    $excelFile = UploadedFile::fake()->create('annual-budget.xlsx', 300, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $response2 = $this->actingAs($admin)->post(route('documents.store'), [
        'company_id' => $company2->id,
        'name' => 'Annual Budget Sheet',
        'document_file' => $excelFile,
    ]);

    $response2->assertRedirect(route('documents.index', ['company_id' => $company2->id]));

    // Assert files are stored in company-partitioned paths in storage
    $doc1 = Document::where('company_id', $company1->id)->first();
    expect($doc1)->not->toBeNull();
    expect($doc1->name)->toBe('Tax Certificate 2026');
    expect($doc1->file_type)->toBe('pdf');
    expect($doc1->file_path)->toContain("documents/{$company1->id}/");
    Storage::disk('local')->assertExists($doc1->file_path);

    $doc2 = Document::where('company_id', $company2->id)->first();
    expect($doc2)->not->toBeNull();
    expect($doc2->name)->toBe('Annual Budget Sheet');
    expect($doc2->file_type)->toBe('xlsx');
    expect($doc2->file_path)->toContain("documents/{$company2->id}/");
    Storage::disk('local')->assertExists($doc2->file_path);

    // Follow redirect to flush flash message from upload
    $this->actingAs($admin)->get(route('documents.index', ['company_id' => $company2->id]));

    // 3. Test company isolation: Company 1 document list must NOT show Company 2 document
    $listComp1 = $this->actingAs($admin)->get(route('documents.index', ['company_id' => $company1->id]));
    $listComp1->assertOk();
    $listComp1->assertSee('Tax Certificate 2026');
    $listComp1->assertDontSee('Annual Budget Sheet');

    $listComp2 = $this->actingAs($admin)->get(route('documents.index', ['company_id' => $company2->id]));
    $listComp2->assertOk();
    $listComp2->assertSee('Annual Budget Sheet');
    $listComp2->assertDontSee('Tax Certificate 2026');
});

test('disallowed file types cannot be uploaded', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $company = createTestCompany('Test Co');

    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $exeFile = UploadedFile::fake()->create('malicious.exe', 100, 'application/x-msdownload');

    $response = $this->actingAs($admin)->post(route('documents.store'), [
        'company_id' => $company->id,
        'name' => 'Bad File',
        'document_file' => $exeFile,
    ]);

    $response->assertSessionHasErrors(['document_file']);
    expect(Document::count())->toBe(0);
});

test('documents up to 40MB are allowed and files exceeding 40MB are rejected', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $company = createTestCompany('Large File Co');

    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    // 1. Valid 35MB file (under 40MB)
    $validLargeFile = UploadedFile::fake()->create('large-presentation.pdf', 35 * 1024, 'application/pdf');

    $response = $this->actingAs($admin)->post(route('documents.store'), [
        'company_id' => $company->id,
        'name' => 'Large 35MB PDF',
        'document_file' => $validLargeFile,
    ]);

    $response->assertRedirect(route('documents.index', ['company_id' => $company->id]));
    $response->assertSessionHas('success');
    expect(Document::where('name', 'Large 35MB PDF')->exists())->toBeTrue();

    // 2. Invalid 42MB file (over 40MB)
    $tooLargeFile = UploadedFile::fake()->create('oversized.pdf', 42 * 1024, 'application/pdf');

    $failResponse = $this->actingAs($admin)->post(route('documents.store'), [
        'company_id' => $company->id,
        'name' => 'Oversized Document',
        'document_file' => $tooLargeFile,
    ]);

    $failResponse->assertSessionHasErrors(['document_file']);
});

test('user can download uploaded document if authorized', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $company = createTestCompany('Secure Corp');

    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $file = UploadedFile::fake()->create('agreement.docx', 200, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

    $this->actingAs($admin)->post(route('documents.store'), [
        'company_id' => $company->id,
        'name' => 'Vendor Agreement',
        'document_file' => $file,
    ]);

    $doc = Document::first();

    $response = $this->actingAs($admin)->get(route('documents.download', $doc));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('attachment; filename=agreement.docx');
});

test('user cannot access or download documents of a company they do not belong to', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $companyA = createTestCompany('Company A');
    $companyB = createTestCompany('Company B');

    $userA = User::factory()->create([
        'role' => 'USER',
        'status' => 'ACTIVE',
    ]);
    $userA->accessibleCompanies()->attach($companyA);

    foreach (['documents.view', 'documents.download'] as $key) {
        $userA->permissions()->attach(Permission::where('key', $key)->first());
    }

    $docB = Document::create([
        'company_id' => $companyB->id,
        'name' => 'Secret B Document',
        'original_filename' => 'secret.pdf',
        'file_path' => "documents/{$companyB->id}/secret.pdf",
        'file_type' => 'pdf',
        'file_size' => 1024,
    ]);

    // User A attempts to download Company B's document
    $response = $this->actingAs($userA)->get(route('documents.download', $docB));

    $response->assertStatus(403);
});

test('authorized user can delete a document and file is purged', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $company = createTestCompany('Company Clean');

    $admin = User::factory()->create([
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
    ]);

    $file = UploadedFile::fake()->create('delete-me.png', 100, 'image/png');

    $this->actingAs($admin)->post(route('documents.store'), [
        'company_id' => $company->id,
        'name' => 'Image to Delete',
        'document_file' => $file,
    ]);

    $doc = Document::first();
    Storage::disk('local')->assertExists($doc->file_path);

    $response = $this->actingAs($admin)->delete(route('documents.destroy', $doc));

    $response->assertRedirect(route('documents.index', ['company_id' => $company->id]));
    expect(Document::count())->toBe(0);
    Storage::disk('local')->assertMissing($doc->file_path);
});
