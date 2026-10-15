<?php

namespace App\Http\Controllers;

use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\PaymentMethod;
use App\Services\ActivityLogger;
use App\Services\CompanyContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IncomeController extends Controller
{
    /**
     * Display a listing of company daily incomes.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        if ($request->filled('company_id')) {
            $reqId = $request->integer('company_id');
            abort_if(! $user->hasCompanyAccess($reqId), 403, 'Unauthorized company access.');
            CompanyContext::setSelectedCompanyId($reqId, $user);
        }

        $companyList = CompanyContext::getAccessibleCompanies($user);
        $companyId = CompanyContext::getSelectedCompanyId($user);

        $currency = $companyId
            ? DB::table('companies')->where('id', $companyId)->value('currency') ?? 'LKR'
            : 'LKR';

        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();

        $stats = [
            'today_total' => 0.00,
            'today_count' => 0,
            'month_total' => 0.00,
            'month_count' => 0,
            'grand_total' => 0.00,
            'direct_total' => 0.00,
            'invoice_total' => 0.00,
        ];

        if ($companyId) {
            $baseQuery = DB::table('incomes')->where('company_id', $companyId);

            $stats['today_total'] = (float) ((clone $baseQuery)->whereDate('income_date', $today)->sum('total_amount'));
            $stats['today_count'] = (int) ((clone $baseQuery)->whereDate('income_date', $today)->count());

            $stats['month_total'] = (float) ((clone $baseQuery)->whereBetween('income_date', [$monthStart, $monthEnd])->sum('total_amount'));
            $stats['month_count'] = (int) ((clone $baseQuery)->whereBetween('income_date', [$monthStart, $monthEnd])->count());

            $stats['grand_total'] = (float) ((clone $baseQuery)->sum('total_amount'));
            $stats['direct_total'] = (float) ((clone $baseQuery)->where('source_type', 'DIRECT_INCOME')->sum('total_amount'));
            $stats['invoice_total'] = (float) ((clone $baseQuery)->where('source_type', 'INVOICE_PAYMENT')->sum('total_amount'));
        }

        $categories = IncomeCategory::where(function ($q) use ($companyId) {
            $q->whereNull('company_id');
            if ($companyId) {
                $q->orWhere('company_id', $companyId);
            }
        })
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        $paymentMethods = PaymentMethod::where(function ($q) use ($companyId) {
            $q->whereNull('company_id');
            if ($companyId) {
                $q->orWhere('company_id', $companyId);
            }
        })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $incomes = Income::with(['category', 'invoice', 'creator'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('source_type') && in_array($request->source_type, ['DIRECT_INCOME', 'INVOICE_PAYMENT'], true), fn ($q) => $q->where('source_type', $request->source_type))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->payment_method))
            ->when($request->filled('from_date'), fn ($q) => $q->whereDate('income_date', '>=', $request->from_date))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('income_date', '<=', $request->to_date))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->search);
                $q->where(function ($sq) use ($term) {
                    $sq->where('title', 'like', "%{$term}%")
                        ->orWhere('reference', 'like', "%{$term}%")
                        ->orWhereHas('invoice', fn ($iq) => $iq->where('invoice_number', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('income_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('incomes.index', compact(
            'companyList',
            'companyId',
            'currency',
            'stats',
            'categories',
            'paymentMethods',
            'incomes'
        ));
    }

    /**
     * Show the form for creating a new direct income.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $companyId = CompanyContext::getSelectedCompanyId($user);
        if (! $companyId) {
            return redirect()->route('incomes.index')->with('error', 'Please select a company first.');
        }

        $company = DB::table('companies')->where('id', $companyId)->first();
        $currency = $company->currency ?? 'LKR';

        $isVatEnabled = (bool) ($company->vat_enabled ?? $company->vat_registered ?? false);
        $companyVatRate = $isVatEnabled ? (float) ($company->tax_percentage ?? $company->vat_percentage ?? 18.0) : 18.0;

        $categories = IncomeCategory::where(function ($q) use ($companyId) {
            $q->whereNull('company_id')->orWhere('company_id', $companyId);
        })
            ->where('status', 'ACTIVE')
            ->where('name', '!=', 'Invoice Payment')
            ->orderBy('name')
            ->get();

        $paymentMethods = PaymentMethod::where(function ($q) use ($companyId) {
            $q->whereNull('company_id')->orWhere('company_id', $companyId);
        })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('incomes.create', compact(
            'company',
            'companyId',
            'currency',
            'categories',
            'paymentMethods',
            'isVatEnabled',
            'companyVatRate'
        ));
    }

    /**
     * Store a newly created direct income.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $companyId = CompanyContext::getSelectedCompanyId($user);
        abort_if(! $companyId, 400, 'Company context is missing.');

        $validated = $request->validate([
            'category_id' => 'required|integer|exists:income_categories,id',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|gt:0',
            'vat_enabled' => 'nullable|boolean',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'vat_amount' => 'nullable|numeric|min:0',
            'sscl_enabled' => 'nullable|boolean',
            'sscl_percentage' => 'nullable|numeric|min:0|max:100',
            'sscl_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|gt:0',
            'payment_method' => 'required|string|max:50',
            'reference' => 'nullable|string|max:255',
            'income_date' => 'required|date',
        ]);

        $baseAmount = (float) $validated['amount'];
        $hasVat = $request->boolean('vat_enabled');
        $vatRate = $hasVat ? (float) ($validated['vat_percentage'] ?? 0) : null;
        $vatAmount = $hasVat ? (float) ($validated['vat_amount'] ?? round(($baseAmount * ($vatRate ?: 0)) / 100, 2)) : 0.00;

        $hasSscl = $request->boolean('sscl_enabled');
        $ssclRate = $hasSscl ? (float) ($validated['sscl_percentage'] ?? 2.5) : null;
        $ssclAmount = $hasSscl ? (float) ($validated['sscl_amount'] ?? round(($baseAmount * ($ssclRate ?: 0)) / 100, 2)) : 0.00;

        $totalAmount = round($baseAmount + $vatAmount + $ssclAmount, 2);

        $income = DB::transaction(function () use ($companyId, $validated, $baseAmount, $hasVat, $vatRate, $vatAmount, $hasSscl, $ssclRate, $ssclAmount, $totalAmount) {
            $id = DB::table('incomes')->insertGetId([
                'company_id' => $companyId,
                'category_id' => $validated['category_id'],
                'source_type' => 'DIRECT_INCOME',
                'payment_id' => null,
                'invoice_id' => null,
                'title' => $validated['title'],
                'amount' => $baseAmount,
                'vat_enabled' => $hasVat,
                'vat_percentage' => $vatRate,
                'vat_amount' => $vatAmount,
                'sscl_enabled' => $hasSscl,
                'sscl_percentage' => $ssclRate,
                'sscl_amount' => $ssclAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'] ?? null,
                'income_date' => $validated['income_date'],
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityLogger::log(
                'CREATE',
                'Income',
                $id,
                $companyId,
                null,
                [
                    'title' => $validated['title'],
                    'amount' => $baseAmount,
                    'total_amount' => $totalAmount,
                    'income_date' => $validated['income_date'],
                    'payment_method' => $validated['payment_method'],
                ]
            );

            return $id;
        });

        return redirect()
            ->route('incomes.index')
            ->with('success', 'Income entry recorded successfully.');
    }

    /**
     * Show the form for editing a direct income entry.
     */
    public function edit(Income $income): View|RedirectResponse
    {
        $user = auth()->user();
        abort_if(! $user || ! $user->hasCompanyAccess($income->company_id), 403, 'Unauthorized access.');

        if ($income->source_type === 'INVOICE_PAYMENT') {
            return redirect()
                ->route('incomes.index')
                ->with('error', 'Invoice payment incomes cannot be edited directly. Please manage them from the Invoices / Payments section.');
        }

        $company = DB::table('companies')->where('id', $income->company_id)->first();
        $currency = $company->currency ?? 'LKR';

        $categories = IncomeCategory::where(function ($q) use ($income) {
            $q->whereNull('company_id')->orWhere('company_id', $income->company_id);
        })
            ->where('status', 'ACTIVE')
            ->where('name', '!=', 'Invoice Payment')
            ->orderBy('name')
            ->get();

        $paymentMethods = PaymentMethod::where(function ($q) use ($income) {
            $q->whereNull('company_id')->orWhere('company_id', $income->company_id);
        })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('incomes.edit', compact('income', 'company', 'currency', 'categories', 'paymentMethods'));
    }

    /**
     * Update the specified direct income.
     */
    public function update(Request $request, Income $income): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || ! $user->hasCompanyAccess($income->company_id), 403, 'Unauthorized access.');

        if ($income->source_type === 'INVOICE_PAYMENT') {
            return redirect()
                ->route('incomes.index')
                ->with('error', 'Invoice payment incomes cannot be updated directly.');
        }

        $validated = $request->validate([
            'category_id' => 'required|integer|exists:income_categories,id',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|gt:0',
            'vat_enabled' => 'nullable|boolean',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'vat_amount' => 'nullable|numeric|min:0',
            'sscl_enabled' => 'nullable|boolean',
            'sscl_percentage' => 'nullable|numeric|min:0|max:100',
            'sscl_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|max:50',
            'reference' => 'nullable|string|max:255',
            'income_date' => 'required|date',
        ]);

        $baseAmount = (float) $validated['amount'];
        $hasVat = $request->boolean('vat_enabled');
        $vatRate = $hasVat ? (float) ($validated['vat_percentage'] ?? 0) : null;
        $vatAmount = $hasVat ? (float) ($validated['vat_amount'] ?? round(($baseAmount * ($vatRate ?: 0)) / 100, 2)) : 0.00;

        $hasSscl = $request->boolean('sscl_enabled');
        $ssclRate = $hasSscl ? (float) ($validated['sscl_percentage'] ?? 2.5) : null;
        $ssclAmount = $hasSscl ? (float) ($validated['sscl_amount'] ?? round(($baseAmount * ($ssclRate ?: 0)) / 100, 2)) : 0.00;

        $totalAmount = round($baseAmount + $vatAmount + $ssclAmount, 2);

        $oldData = $income->toArray();

        $income->update([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'amount' => $baseAmount,
            'vat_enabled' => $hasVat,
            'vat_percentage' => $vatRate,
            'vat_amount' => $vatAmount,
            'sscl_enabled' => $hasSscl,
            'sscl_percentage' => $ssclRate,
            'sscl_amount' => $ssclAmount,
            'total_amount' => $totalAmount,
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'income_date' => $validated['income_date'],
        ]);

        ActivityLogger::log(
            'UPDATE',
            'Income',
            $income->id,
            $income->company_id,
            $oldData,
            $income->fresh()->toArray()
        );

        return redirect()
            ->route('incomes.index')
            ->with('success', 'Income entry updated successfully.');
    }

    /**
     * Remove the specified direct income.
     */
    public function destroy(Income $income): RedirectResponse
    {
        $user = auth()->user();
        abort_if(! $user || ! $user->hasCompanyAccess($income->company_id), 403, 'Unauthorized access.');

        if ($income->source_type === 'INVOICE_PAYMENT') {
            return redirect()
                ->route('incomes.index')
                ->with('error', 'Invoice payment incomes cannot be deleted directly. Please delete the payment record instead.');
        }

        $oldData = $income->toArray();
        $companyId = $income->company_id;
        $incomeId = $income->id;

        $income->delete();

        ActivityLogger::log(
            'DELETE',
            'Income',
            $incomeId,
            $companyId,
            $oldData,
            null
        );

        return redirect()
            ->route('incomes.index')
            ->with('success', 'Income entry deleted successfully.');
    }

    /**
     * Store a new income category via AJAX.
     */
    public function storeCategory(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Unauthorized.');

        $companyId = CompanyContext::getSelectedCompanyId($user);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $name = trim($validated['name']);

        $existing = IncomeCategory::where('name', $name)
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $companyId))
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'category' => $existing,
            ]);
        }

        $category = IncomeCategory::create([
            'company_id' => $companyId,
            'name' => $name,
            'is_system' => false,
            'status' => 'ACTIVE',
        ]);

        return response()->json([
            'success' => true,
            'category' => $category,
        ]);
    }
}
