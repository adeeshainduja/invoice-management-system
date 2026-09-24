<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TemplateController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        if ($request->filled('company_id')) {
            abort_if(! $user->hasCompanyAccess($request->integer('company_id')), 403, 'Unauthorized company access.');
        }

        $companyList = $user->isAdmin()
            ? DB::table('companies')
                ->where('status', 'ACTIVE')
                ->orderBy('name')
                ->get(['id', 'name'])
            : $user->accessibleCompanies()
                ->where('companies.status', 'ACTIVE')
                ->orderBy('name')
                ->get(['companies.id', 'companies.name']);

        $companyId = $request->integer('company_id')
            ?: optional($companyList->first())->id;

        $docType = $request->query('document_type');

        $templatesQuery = DB::table('company_templates')
            ->leftJoin('companies', 'company_templates.company_id', '=', 'companies.id')
            ->where(function ($query) use ($companyId) {
                $query->where('company_templates.is_system', true);

                if ($companyId) {
                    $query->orWhere(function ($q) use ($companyId) {
                        $q->where('company_templates.is_system', false)
                            ->where('company_templates.company_id', $companyId)
                            ->where('company_templates.is_active', true);
                    });
                }
            })
            ->when($docType, function ($query, $type) {
                if ($type === 'QUOTATION') {
                    $query->whereIn('company_templates.document_type', ['QUOTATION', 'BOTH']);
                } elseif ($type === 'INVOICE') {
                    $query->whereIn('company_templates.document_type', ['INVOICE', 'BOTH']);
                }
            })
            ->select(
                'company_templates.id',
                'company_templates.company_id',
                'company_templates.document_type',
                'company_templates.template_name',
                'company_templates.show_logo',
                'company_templates.show_bank_details',
                'company_templates.show_vat',
                'company_templates.show_signature',
                'company_templates.is_default',
                'company_templates.is_system',
                'company_templates.system_key',
                'company_templates.created_at',
                'companies.name as company_name'
            )
            ->orderByRaw("CASE 
                WHEN company_templates.system_key = 'STANDARD' THEN 1 
                WHEN company_templates.system_key = 'VAT_TAX' THEN 2 
                WHEN company_templates.is_system = 1 THEN 3 
                ELSE 4 
            END ASC")
            ->orderBy('company_templates.template_name');

        $templates = $templatesQuery->paginate(15)->withQueryString();

        return view('templates.index', compact(
            'companyList',
            'companyId',
            'templates'
        ));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        if ($request->filled('company_id')) {
            abort_if(! $user->hasCompanyAccess($request->integer('company_id')), 403, 'Unauthorized company access.');
        }

        $companyList = $user->isAdmin()
            ? DB::table('companies')
                ->where('status', 'ACTIVE')
                ->orderBy('name')
                ->get(['id', 'name'])
            : $user->accessibleCompanies()
                ->where('companies.status', 'ACTIVE')
                ->orderBy('name')
                ->get(['companies.id', 'companies.name']);

        $companyId = $request->integer('company_id')
            ?: optional($companyList->first())->id;

        $company = null;

        if ($companyId) {
            $company = DB::table('companies')
                ->where('id', $companyId)
                ->where('status', 'ACTIVE')
                ->first();
        }

        return view('templates.create', compact(
            'companyList',
            'companyId',
            'company'
        ));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $data = $request->validate([

            'company_id' => 'required|exists:companies,id',

            'document_type' => 'required|in:QUOTATION,INVOICE',

            'template_name' => 'required|string|max:255',

            'header_text' => 'nullable|string',

            'footer_text' => 'nullable|string',

            'terms_conditions' => 'nullable|string',

            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],

            'secondary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],

            'text_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],

            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        abort_if(! $user->hasCompanyAccess($data['company_id']), 403, 'Unauthorized company access.');

        $company = DB::table('companies')
            ->where('id', $data['company_id'])
            ->where('status', 'ACTIVE')
            ->first();

        abort_if(! $company, 403, 'Cannot create transactions for an inactive company.');

        $showLogo =
            $request->boolean('show_logo');

        $showBankDetails =
            $request->boolean('show_bank_details');

        $showVat =
            $request->boolean('show_vat');

        $showSignature =
            $request->boolean('show_signature');

        $isDefault =
            $request->boolean('is_default');

        DB::transaction(function () use (
            $data,
            $showLogo,
            $showBankDetails,
            $showVat,
            $showSignature,
            $isDefault
        ) {

            /*
             * Only one default template per company
             * and document type.
             */
            if ($isDefault) {

                DB::table('company_templates')
                    ->where(
                        'company_id',
                        $data['company_id']
                    )
                    ->where(
                        'document_type',
                        $data['document_type']
                    )
                    ->update([
                        'is_default' => 0,
                        'updated_at' => now(),
                    ]);
            }

            $templateId = DB::table('company_templates')
                ->insertGetId([

                    'company_id' => $data['company_id'],

                    'document_type' => $data['document_type'],

                    'template_name' => $data['template_name'],

                    'header_text' => $data['header_text'] ?? null,

                    'footer_text' => $data['footer_text'] ?? null,

                    'terms_conditions' => $data['terms_conditions'] ?? null,

                    'show_logo' => $showLogo ? 1 : 0,

                    'show_bank_details' => $showBankDetails ? 1 : 0,

                    'show_vat' => $showVat ? 1 : 0,

                    'show_signature' => $showSignature ? 1 : 0,

                    'template_config' => json_encode([
                        'primary_color' => $data['primary_color'] ?? '#163B65',
                        'secondary_color' => $data['secondary_color'] ?? '#EAF2FB',
                        'text_color' => $data['text_color'] ?? '#0F172A',
                        'accent_color' => $data['accent_color'] ?? '#1474E8',
                    ]),

                    'is_default' => $isDefault ? 1 : 0,

                    'is_active' => 1,

                    'created_at' => now(),

                    'updated_at' => now(),
                ]);
            ActivityLogger::log(
                'CREATE',
                'Template',
                $templateId,
                $data['company_id'],
                null,
                [
                    'template_name' => $data['template_name'],
                    'document_type' => $data['document_type'],
                    'is_default' => $isDefault ? 1 : 0,
                ]
            );
        });

        return redirect()
            ->route('templates.index', [
                'company_id' => $data['company_id'],
            ])
            ->with(
                'success',
                'Template created successfully.'
            );
    }

    public function show($id)
    {
        $user = auth()->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $template = DB::table('company_templates')
            ->where('id', $id)
            ->first();

        abort_if(! $template, 404);

        if ($template->company_id) {
            abort_if(! $user->isAdmin() && ! $user->hasCompanyAccess($template->company_id), 403, 'Unauthorized company access.');

            $company = DB::table('companies')
                ->where('id', $template->company_id)
                ->first();

            abort_if(! $company, 404);

            $bank = DB::table('company_bank_details')
                ->where('company_id', $company->id)
                ->first();
        } else {
            $company = DB::table('companies')->where('status', 'ACTIVE')->first();
            if (! $company) {
                $company = (object) [
                    'id' => null,
                    'name' => 'Demo Enterprise Pvt Ltd',
                    'address_line_1' => '100 Galle Road',
                    'address_line_2' => 'Level 4',
                    'city' => 'Colombo',
                    'country' => 'Sri Lanka',
                    'phone' => '+94 11 234 5678',
                    'email' => 'info@demoenterprise.lk',
                    'currency' => 'LKR',
                    'tin_number' => '102938475',
                    'vat_number' => 'VAT-102938475-7000',
                    'logo_path' => null,
                    'signature_path' => null,
                ];
            }

            $bank = ($company && isset($company->id)) ? DB::table('company_bank_details')->where('company_id', $company->id)->first() : null;
        }

        $config = [];

        if ($template->template_config) {
            $decoded = json_decode(
                $template->template_config,
                true
            );

            if (is_array($decoded)) {
                $config = $decoded;
            }
        }

        $colors = [
            'primary' => $config['primary_color'] ?? '#163B65',
            'secondary' => $config['secondary_color'] ?? '#EAF2FB',
            'text' => $config['text_color'] ?? '#0F172A',
            'accent' => $config['accent_color'] ?? '#1474E8',
        ];

        return view(
            'templates.show',
            compact(
                'template',
                'company',
                'bank',
                'colors'
            )
        );
    }

    public function edit($id)
    {
        $user = auth()->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $template = DB::table('company_templates')
            ->where('id', $id)
            ->first();

        abort_if(! $template, 404, 'Template not found.');

        // Server-side protection: System templates cannot be edited
        abort_if(
            $template->is_system
            || $template->system_key !== null
            || in_array($template->template_name, ['Standard Template', 'VAT Registered Company - Tax Template']),
            403,
            'System templates cannot be edited.'
        );

        abort_if(! ($template->is_active ?? true), 404, 'Template is deactivated.');

        if ($template->company_id) {
            abort_if(! $user->isAdmin() && ! $user->hasCompanyAccess($template->company_id), 403, 'Unauthorized company access.');

            $company = DB::table('companies')
                ->where('id', $template->company_id)
                ->first();
        } else {
            abort_if(! $user->isAdmin(), 403, 'Administrator access required.');
            $company = null;
        }

        $config = [];
        if ($template->template_config) {
            $decoded = json_decode($template->template_config, true);
            if (is_array($decoded)) {
                $config = $decoded;
            }
        }

        $colors = [
            'primary' => $config['primary_color'] ?? '#163B65',
            'secondary' => $config['secondary_color'] ?? '#EAF2FB',
            'text' => $config['text_color'] ?? '#0F172A',
            'accent' => $config['accent_color'] ?? '#1474E8',
        ];

        return view('templates.edit', compact(
            'template',
            'company',
            'colors'
        ));
    }

    public function update(Request $request, $id)
    {
        $user = auth()->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $template = DB::table('company_templates')
            ->where('id', $id)
            ->first();

        abort_if(! $template, 404, 'Template not found.');

        // Server-side protection: System templates cannot be edited
        abort_if(
            $template->is_system
            || $template->system_key !== null
            || in_array($template->template_name, ['Standard Template', 'VAT Registered Company - Tax Template']),
            403,
            'System templates cannot be edited.'
        );

        abort_if(! ($template->is_active ?? true), 404, 'Template is deactivated.');

        if ($template->company_id) {
            abort_if(! $user->isAdmin() && ! $user->hasCompanyAccess($template->company_id), 403, 'Unauthorized company access.');
        } else {
            abort_if(! $user->isAdmin(), 403, 'Administrator access required.');
        }

        $data = $request->validate([
            'template_name' => 'required|string|max:255',
            'document_type' => 'required|in:QUOTATION,INVOICE',
            'header_text' => 'nullable|string',
            'footer_text' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $showLogo = $request->boolean('show_logo');
        $showBankDetails = $request->boolean('show_bank_details');
        $showVat = $request->boolean('show_vat');
        $showSignature = $request->boolean('show_signature');
        $isDefault = $request->boolean('is_default');

        $templateConfig = json_encode([
            'primary_color' => $data['primary_color'] ?? '#163B65',
            'secondary_color' => $data['secondary_color'] ?? '#EAF2FB',
            'text_color' => $data['text_color'] ?? '#0F172A',
            'accent_color' => $data['accent_color'] ?? '#1474E8',
        ]);

        DB::transaction(function () use (
            $id,
            $template,
            $data,
            $showLogo,
            $showBankDetails,
            $showVat,
            $showSignature,
            $isDefault,
            $templateConfig
        ) {
            if ($isDefault && $template->company_id) {
                DB::table('company_templates')
                    ->where('company_id', $template->company_id)
                    ->where('document_type', $data['document_type'])
                    ->where('id', '!=', $id)
                    ->update([
                        'is_default' => 0,
                        'updated_at' => now(),
                    ]);
            }

            DB::table('company_templates')
                ->where('id', $id)
                ->update([
                    'template_name' => $data['template_name'],
                    'document_type' => $data['document_type'],
                    'header_text' => $data['header_text'] ?? null,
                    'footer_text' => $data['footer_text'] ?? null,
                    'terms_conditions' => $data['terms_conditions'] ?? null,
                    'show_logo' => $showLogo ? 1 : 0,
                    'show_bank_details' => $showBankDetails ? 1 : 0,
                    'show_vat' => $showVat ? 1 : 0,
                    'show_signature' => $showSignature ? 1 : 0,
                    'template_config' => $templateConfig,
                    'is_default' => $isDefault ? 1 : 0,
                    'updated_at' => now(),
                ]);

            ActivityLogger::log(
                'UPDATE',
                'Template',
                $id,
                $template->company_id,
                [
                    'template_name' => $template->template_name,
                    'document_type' => $template->document_type,
                    'is_default' => $template->is_default,
                ],
                [
                    'template_name' => $data['template_name'],
                    'document_type' => $data['document_type'],
                    'is_default' => $isDefault ? 1 : 0,
                ]
            );
        });

        return redirect()
            ->route('templates.show', $id)
            ->with('success', 'Template updated successfully.');
    }

    public function destroy($id)
    {
        $user = auth()->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $template = DB::table('company_templates')->where('id', $id)->first();
        abort_if(! $template, 404, 'Template not found.');

        // Server-side protection: System templates cannot be deactivated or deleted
        abort_if(
            $template->is_system
            || $template->system_key !== null
            || in_array($template->template_name, ['Standard Template', 'VAT Registered Company - Tax Template']),
            403,
            'System templates cannot be deactivated or deleted.'
        );

        if ($template->company_id) {
            abort_if(! $user->isAdmin() && ! $user->hasCompanyAccess($template->company_id), 403, 'Unauthorized company access.');
        } else {
            abort_if(! $user->isAdmin(), 403, 'Administrator access required.');
        }

        // Deactivate the template without physically deleting the database record
        DB::table('company_templates')->where('id', $id)->update([
            'is_active' => false,
            'is_default' => 0,
            'updated_at' => now(),
        ]);

        ActivityLogger::log(
            'DEACTIVATE',
            'Template',
            $id,
            $template->company_id,
            ['template_name' => $template->template_name, 'is_active' => true],
            ['is_active' => false]
        );

        return redirect()->route('templates.index', ['company_id' => $template->company_id])
            ->with('success', 'Template deactivated successfully.');
    }
}
