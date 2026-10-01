<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\TemplateResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user && $user->isAdmin();

        $companies = DB::table('companies')
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->join('company_user', 'companies.id', '=', 'company_user.company_id')
                    ->where('company_user.user_id', $user->id)
                    ->select('companies.*');
            })
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('companies.name', 'like', "%{$search}%")
                        ->orWhere('companies.registration_number', 'like', "%{$search}%")
                        ->orWhere('companies.tin_number', 'like', "%{$search}%");
                });
            })
            ->when($request->status, function ($query, $status) {
                $query->where('companies.status', $status);
            })
            ->when(
                $request->sort === 'oldest',
                fn ($q) => $q->orderBy('companies.created_at'),
                fn ($q) => $q->orderByDesc('companies.created_at')
            )
            ->paginate(10)
            ->withQueryString();

        $baseCountQuery = DB::table('companies')
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->join('company_user', 'companies.id', '=', 'company_user.company_id')
                    ->where('company_user.user_id', $user->id);
            });
        $totalCustomers = DB::table('customers')
            ->whereIn(
                'company_id',
                (clone $baseCountQuery)
                    ->select('companies.id')
            )
            ->count();

        return view('companies.index', [
            'companies' => $companies,

            'totalCompanies' => (clone $baseCountQuery)->count(),

            'activeCompanies' => (clone $baseCountQuery)
                ->where('companies.status', 'ACTIVE')
                ->count(),

            'inactiveCompanies' => (clone $baseCountQuery)
                ->where('companies.status', 'INACTIVE')
                ->count(),

            'totalUsers' => DB::table('users')->count(),

            'totalCustomers' => $totalCustomers,

            'companyList' => (clone $baseCountQuery)
                ->where('companies.status', 'ACTIVE')
                ->orderBy('name')
                ->get(['companies.id', 'companies.name']),
        ]);
    }

    public function create()
    {
        abort_if(! auth()->user() || ! auth()->user()->isAdmin(), 403, 'Administrator access required.');

        $quotationTemplates = TemplateResolver::getAvailableQuotationTemplates();
        $invoiceTemplates = TemplateResolver::getAvailableInvoiceTemplates();

        return view('companies.create', compact('quotationTemplates', 'invoiceTemplates'));
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user() || ! auth()->user()->isAdmin(), 403, 'Administrator access required.');
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'registration_number' => 'required|string|max:100',
            'tin' => 'nullable|string|max:100',
            'tin_number' => 'nullable|string|max:100',
            'address_line_1' => 'required|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'phone' => 'required|string|max:50',
            'email' => 'required|email|max:255',
            'website' => 'nullable|url|max:255',
            'logo_path' => 'nullable|image|max:2048',
            'signature_path' => 'nullable|image|max:2048',
            'stamp_path' => 'nullable|image|max:2048',
            'vat_enabled' => 'nullable',
            'vat_registered' => 'nullable',
            'vat_number' => 'nullable|string|max:100',
            'tax_registration_number' => 'nullable|string|max:100',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
            'quotation_prefix' => 'required|string|max:50',
            'quotation_next_number' => 'nullable|integer|min:1',
            'invoice_prefix' => 'required|string|max:50',
            'invoice_next_number' => 'nullable|integer|min:1',
            'currency' => 'required|string|max:10',
            'status' => 'required|in:ACTIVE,INACTIVE',
            'quotation_template_id' => 'nullable|integer',
            'invoice_template_id' => 'nullable|integer',
        ]);

        $quotationTemplateId = $data['quotation_template_id'] ?? null;
        $invoiceTemplateId = $data['invoice_template_id'] ?? null;
        unset($data['quotation_template_id'], $data['invoice_template_id']);

        foreach (['logo_path', 'signature_path', 'stamp_path'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store('company-assets', 'public');
            }
        }

        $tin = $request->input('tin_number', $request->input('tin'));
        $data['tin_number'] = $tin;
        unset($data['tin']);

        $vatEnabled = $request->boolean('vat_enabled') || $request->boolean('vat_registered');
        $data['vat_enabled'] = $vatEnabled;
        $data['vat_registered'] = $vatEnabled;

        $taxPct = $request->input('tax_percentage', $request->input('vat_percentage'));
        $data['tax_percentage'] = $taxPct;
        $data['vat_percentage'] = $taxPct;

        $data['logo_path'] = $data['logo_path'] ?? '';
        $data['website'] = $data['website'] ?? '';
        $data['quotation_next_number'] = $data['quotation_next_number'] ?? 1;
        $data['invoice_next_number'] = $data['invoice_next_number'] ?? 1;

        $id = DB::transaction(function () use ($data, $quotationTemplateId, $invoiceTemplateId) {
            $companyId = DB::table('companies')->insertGetId([
                ...$data,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Validate quotation template
            $assignedQId = null;
            if ($quotationTemplateId) {
                $qTemplate = DB::table('company_templates')->where('id', $quotationTemplateId)->first();
                if ($qTemplate && in_array($qTemplate->document_type, ['QUOTATION', 'BOTH']) && ($qTemplate->is_system || $qTemplate->is_active)) {
                    if ($qTemplate->is_system || $qTemplate->company_id === null || $qTemplate->company_id == $companyId) {
                        $assignedQId = $qTemplate->id;
                    } elseif (! $qTemplate->is_system) {
                        // Clone custom template for the new company so it belongs to this company
                        $assignedQId = DB::table('company_templates')->insertGetId([
                            'company_id' => $companyId,
                            'document_type' => $qTemplate->document_type,
                            'template_name' => $qTemplate->template_name,
                            'header_text' => $qTemplate->header_text,
                            'footer_text' => $qTemplate->footer_text,
                            'terms_conditions' => $qTemplate->terms_conditions,
                            'show_logo' => $qTemplate->show_logo,
                            'show_bank_details' => $qTemplate->show_bank_details,
                            'show_vat' => $qTemplate->show_vat,
                            'show_signature' => $qTemplate->show_signature,
                            'template_config' => $qTemplate->template_config,
                            'is_default' => 1,
                            'is_system' => 0,
                            'system_key' => null,
                            'is_active' => 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
            if (! $assignedQId) {
                $assignedQId = TemplateResolver::getStandardTemplate()->id;
            }

            // Validate invoice template
            $assignedIId = null;
            if ($invoiceTemplateId) {
                $iTemplate = DB::table('company_templates')->where('id', $invoiceTemplateId)->first();
                if ($iTemplate && in_array($iTemplate->document_type, ['INVOICE', 'BOTH']) && ($iTemplate->is_system || $iTemplate->is_active)) {
                    if ($iTemplate->is_system || $iTemplate->company_id === null || $iTemplate->company_id == $companyId) {
                        $assignedIId = $iTemplate->id;
                    } elseif (! $iTemplate->is_system) {
                        // Clone custom template for the new company so it belongs to this company
                        $assignedIId = DB::table('company_templates')->insertGetId([
                            'company_id' => $companyId,
                            'document_type' => $iTemplate->document_type,
                            'template_name' => $iTemplate->template_name,
                            'header_text' => $iTemplate->header_text,
                            'footer_text' => $iTemplate->footer_text,
                            'terms_conditions' => $iTemplate->terms_conditions,
                            'show_logo' => $iTemplate->show_logo,
                            'show_bank_details' => $iTemplate->show_bank_details,
                            'show_vat' => $iTemplate->show_vat,
                            'show_signature' => $iTemplate->show_signature,
                            'template_config' => $iTemplate->template_config,
                            'is_default' => 1,
                            'is_system' => 0,
                            'system_key' => null,
                            'is_active' => 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
            if (! $assignedIId) {
                $assignedIId = TemplateResolver::getStandardTemplate()->id;
            }

            DB::table('companies')->where('id', $companyId)->update([
                'quotation_template_id' => $assignedQId,
                'invoice_template_id' => $assignedIId,
            ]);

            ActivityLogger::log(
                'CREATE',
                'Company',
                $companyId,
                $companyId,
                null,
                ['name' => $data['name'], 'status' => $data['status']]
            );

            return $companyId;
        });

        return redirect()->route('companies.index')->with('success', 'Company created successfully.');
    }

    public function edit($id)
    {
        abort_if(! auth()->user() || ! auth()->user()->isAdmin(), 403, 'Administrator access required.');

        $company = DB::table('companies')->where('id', $id)->first();
        abort_if(! $company, 404);

        $quotationTemplates = TemplateResolver::getAvailableQuotationTemplates((int) $id);
        $invoiceTemplates = TemplateResolver::getAvailableInvoiceTemplates((int) $id);

        $currentQuotationTemplateId = $company->quotation_template_id
            ?: optional(DB::table('company_templates')->where('company_id', $id)->where('document_type', 'QUOTATION')->where('is_default', 1)->first())->id;

        $currentInvoiceTemplateId = $company->invoice_template_id
            ?: optional(DB::table('company_templates')->where('company_id', $id)->where('document_type', 'INVOICE')->where('is_default', 1)->first())->id;

        return view('companies.edit', compact(
            'company',
            'quotationTemplates',
            'invoiceTemplates',
            'currentQuotationTemplateId',
            'currentInvoiceTemplateId'
        ));
    }

    public function update(Request $request, $id)
    {
        abort_if(! auth()->user() || ! auth()->user()->isAdmin(), 403, 'Administrator access required.');

        $company = DB::table('companies')->where('id', $id)->first();
        abort_if(! $company, 404);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'registration_number' => 'required|string|max:100',
            'tin' => 'nullable|string|max:100',
            'tin_number' => 'nullable|string|max:100',
            'address_line_1' => 'required|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'phone' => 'required|string|max:50',
            'email' => 'required|email|max:255',
            'website' => 'nullable|url|max:255',
            'logo_path' => 'nullable|image|max:2048',
            'signature_path' => 'nullable|image|max:2048',
            'stamp_path' => 'nullable|image|max:2048',
            'vat_enabled' => 'nullable',
            'vat_registered' => 'nullable',
            'vat_number' => 'nullable|string|max:100',
            'tax_registration_number' => 'nullable|string|max:100',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
            'quotation_prefix' => 'required|string|max:50',
            'quotation_next_number' => 'nullable|integer|min:1',
            'invoice_prefix' => 'required|string|max:50',
            'invoice_next_number' => 'nullable|integer|min:1',
            'currency' => 'required|string|max:10',
            'status' => 'required|in:ACTIVE,INACTIVE',
            'quotation_template_id' => 'nullable|integer',
            'invoice_template_id' => 'nullable|integer',
        ]);

        $quotationTemplateId = $data['quotation_template_id'] ?? null;
        $invoiceTemplateId = $data['invoice_template_id'] ?? null;
        unset($data['quotation_template_id'], $data['invoice_template_id']);

        // Validate template assignment server-side
        if ($quotationTemplateId) {
            $chosenQTemplate = DB::table('company_templates')->where('id', $quotationTemplateId)->first();
            if (! $chosenQTemplate || ! in_array($chosenQTemplate->document_type, ['QUOTATION', 'BOTH']) || (! $chosenQTemplate->is_system && ! $chosenQTemplate->is_active)) {
                throw ValidationException::withMessages([
                    'quotation_template_id' => 'The selected quotation template is invalid or inactive.',
                ]);
            }

            if (! $chosenQTemplate->is_system && $chosenQTemplate->company_id !== null && $chosenQTemplate->company_id != $id) {
                // If this company already has a custom template with the same name, use that one
                $existing = DB::table('company_templates')
                    ->where('company_id', $id)
                    ->where('template_name', $chosenQTemplate->template_name)
                    ->where('document_type', $chosenQTemplate->document_type)
                    ->first();

                if ($existing) {
                    $quotationTemplateId = $existing->id;
                } else {
                    $quotationTemplateId = DB::table('company_templates')->insertGetId([
                        'company_id' => $id,
                        'document_type' => $chosenQTemplate->document_type,
                        'template_name' => $chosenQTemplate->template_name,
                        'header_text' => $chosenQTemplate->header_text,
                        'footer_text' => $chosenQTemplate->footer_text,
                        'terms_conditions' => $chosenQTemplate->terms_conditions,
                        'show_logo' => $chosenQTemplate->show_logo,
                        'show_bank_details' => $chosenQTemplate->show_bank_details,
                        'show_vat' => $chosenQTemplate->show_vat,
                        'show_signature' => $chosenQTemplate->show_signature,
                        'template_config' => $chosenQTemplate->template_config,
                        'is_default' => 1,
                        'is_system' => 0,
                        'system_key' => null,
                        'is_active' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if ($invoiceTemplateId) {
            $chosenITemplate = DB::table('company_templates')->where('id', $invoiceTemplateId)->first();
            if (! $chosenITemplate || ! in_array($chosenITemplate->document_type, ['INVOICE', 'BOTH']) || (! $chosenITemplate->is_system && ! $chosenITemplate->is_active)) {
                throw ValidationException::withMessages([
                    'invoice_template_id' => 'The selected invoice template is invalid or inactive.',
                ]);
            }

            if (! $chosenITemplate->is_system && $chosenITemplate->company_id !== null && $chosenITemplate->company_id != $id) {
                $existing = DB::table('company_templates')
                    ->where('company_id', $id)
                    ->where('template_name', $chosenITemplate->template_name)
                    ->where('document_type', $chosenITemplate->document_type)
                    ->first();

                if ($existing) {
                    $invoiceTemplateId = $existing->id;
                } else {
                    $invoiceTemplateId = DB::table('company_templates')->insertGetId([
                        'company_id' => $id,
                        'document_type' => $chosenITemplate->document_type,
                        'template_name' => $chosenITemplate->template_name,
                        'header_text' => $chosenITemplate->header_text,
                        'footer_text' => $chosenITemplate->footer_text,
                        'terms_conditions' => $chosenITemplate->terms_conditions,
                        'show_logo' => $chosenITemplate->show_logo,
                        'show_bank_details' => $chosenITemplate->show_bank_details,
                        'show_vat' => $chosenITemplate->show_vat,
                        'show_signature' => $chosenITemplate->show_signature,
                        'template_config' => $chosenITemplate->template_config,
                        'is_default' => 1,
                        'is_system' => 0,
                        'system_key' => null,
                        'is_active' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        foreach (['logo_path', 'signature_path', 'stamp_path'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store('company-assets', 'public');
            } else {
                unset($data[$field]);
            }
        }

        $tin = $request->input('tin_number', $request->input('tin'));
        $data['tin_number'] = $tin;
        unset($data['tin']);

        $vatEnabled = $request->boolean('vat_enabled') || $request->boolean('vat_registered');
        $data['vat_enabled'] = $vatEnabled;
        $data['vat_registered'] = $vatEnabled;

        $taxPct = $request->input('tax_percentage', $request->input('vat_percentage'));
        $data['tax_percentage'] = $taxPct;
        $data['vat_percentage'] = $taxPct;

        $data['website'] = $data['website'] ?? '';

        DB::transaction(function () use ($id, $data, $quotationTemplateId, $invoiceTemplateId) {
            $data['quotation_template_id'] = $quotationTemplateId;
            $data['invoice_template_id'] = $invoiceTemplateId;

            DB::table('companies')->where('id', $id)->update([
                ...$data,
                'updated_at' => now(),
            ]);

            // Sync is_default on company_templates for backwards compatibility
            if ($quotationTemplateId) {
                DB::table('company_templates')
                    ->where('company_id', $id)
                    ->where('document_type', 'QUOTATION')
                    ->update(['is_default' => 0, 'updated_at' => now()]);

                DB::table('company_templates')
                    ->where('id', $quotationTemplateId)
                    ->where('company_id', $id)
                    ->update(['is_default' => 1, 'updated_at' => now()]);
            }

            if ($invoiceTemplateId) {
                DB::table('company_templates')
                    ->where('company_id', $id)
                    ->where('document_type', 'INVOICE')
                    ->update(['is_default' => 0, 'updated_at' => now()]);

                DB::table('company_templates')
                    ->where('id', $invoiceTemplateId)
                    ->where('company_id', $id)
                    ->update(['is_default' => 1, 'updated_at' => now()]);
            }

            ActivityLogger::log(
                'UPDATE',
                'Company',
                $id,
                $id,
                null,
                ['name' => $data['name']]
            );
        });

        ActivityLogger::log(
            'UPDATE',
            'Company',
            $id,
            $id,
            ['name' => $company->name, 'status' => $company->status],
            ['name' => $data['name'], 'status' => $data['status']]
        );

        return redirect()->route('companies.index')->with('success', 'Company updated successfully.');
    }

    public function toggleStatus(Request $request, $id)
    {
        abort_if(! auth()->user() || ! auth()->user()->isAdmin(), 403, 'Administrator access required.');

        $company = DB::table('companies')->where('id', $id)->first();
        abort_if(! $company, 404);

        $newStatus = $company->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';

        DB::table('companies')->where('id', $id)->update([
            'status' => $newStatus,
            'updated_at' => now(),
        ]);

        if ($newStatus === 'INACTIVE') {
            ActivityLogger::log(
                'DEACTIVATE',
                'Company',
                $id,
                $id,
                ['status' => 'ACTIVE'],
                ['status' => 'INACTIVE']
            );
        } else {
            ActivityLogger::log(
                'UPDATE',
                'Company',
                $id,
                $id,
                ['status' => 'INACTIVE'],
                ['status' => 'ACTIVE']
            );
        }

        $message = $newStatus === 'ACTIVE'
            ? "Company '{$company->name}' activated successfully."
            : "Company '{$company->name}' deactivated successfully.";

        return back()->with('success', $message);
    }
}
