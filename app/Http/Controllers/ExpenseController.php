<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Services\ActivityLogger;
use App\Services\CompanyContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    /**
     * Display a listing of company daily expenses.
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
            'vat_total' => 0.00,
            'net_total' => 0.00,
        ];

        if ($companyId) {
            $baseQuery = DB::table('expenses')->where('company_id', $companyId);

            $stats['today_total'] = (float) ((clone $baseQuery)->whereDate('expense_date', $today)->sum('total_amount'));
            $stats['today_count'] = (int) ((clone $baseQuery)->whereDate('expense_date', $today)->count());

            $stats['month_total'] = (float) ((clone $baseQuery)->whereBetween('expense_date', [$monthStart, $monthEnd])->sum('total_amount'));
            $stats['month_count'] = (int) ((clone $baseQuery)->whereBetween('expense_date', [$monthStart, $monthEnd])->count());

            $stats['grand_total'] = (float) ((clone $baseQuery)->sum('total_amount'));
            $stats['vat_total'] = (float) ((clone $baseQuery)->sum('vat_amount'));
            $stats['net_total'] = (float) ((clone $baseQuery)->sum('net_amount'));
        }

        $categories = ExpenseCategory::where(function ($q) use ($companyId) {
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

        $expenses = Expense::with(['category', 'creator'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->payment_method))
            ->when($request->filled('from_date'), fn ($q) => $q->whereDate('expense_date', '>=', $request->from_date))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('expense_date', '<=', $request->to_date))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->search);
                $q->where(function ($sq) use ($term) {
                    $sq->where('title', 'like', "%{$term}%")
                        ->orWhere('reference', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('expenses.index', compact(
            'companyList',
            'companyId',
            'currency',
            'stats',
            'categories',
            'paymentMethods',
            'expenses'
        ));
    }

    /**
     * Show the form for creating a new expense.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $companyId = CompanyContext::getSelectedCompanyId($user);
        if (! $companyId) {
            return redirect()->route('expenses.index')->with('error', 'Please select a company first.');
        }

        $company = DB::table('companies')->where('id', $companyId)->first();
        $currency = $company->currency ?? 'LKR';

        $isVatEnabled = (bool) ($company->vat_enabled ?? $company->vat_registered ?? false);
        $companyVatRate = $isVatEnabled ? (float) ($company->tax_percentage ?? $company->vat_percentage ?? 18.0) : 18.0;

        $categories = ExpenseCategory::where(function ($q) use ($companyId) {
            $q->whereNull('company_id')->orWhere('company_id', $companyId);
        })
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        $paymentMethods = PaymentMethod::where(function ($q) use ($companyId) {
            $q->whereNull('company_id')->orWhere('company_id', $companyId);
        })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('expenses.create', compact(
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
     * Store a newly created expense.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $companyId = CompanyContext::getSelectedCompanyId($user);
        abort_if(! $companyId, 400, 'Company context is missing.');

        $validated = $request->validate([
            'category_id' => 'required|integer|exists:expense_categories,id',
            'title' => 'required|string|max:500',
            'net_amount' => 'required|numeric|gt:0',
            'vat_enabled' => 'nullable|boolean',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'vat_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|gt:0',
            'payment_method' => 'required|string|max:50',
            'reference' => 'nullable|string|max:255',
            'expense_date' => 'required|date',
            'receipt' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:10240',
        ]);

        $netAmount = (float) $validated['net_amount'];
        $hasVat = $request->boolean('vat_enabled');
        $vatRate = $hasVat ? (float) ($validated['vat_percentage'] ?? 0) : null;
        $vatAmount = $hasVat ? (float) ($validated['vat_amount'] ?? round(($netAmount * ($vatRate ?: 0)) / 100, 2)) : 0.00;
        $totalAmount = round($netAmount + $vatAmount, 2);

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $uploadDir = public_path('uploads/expenses');
            if (! File::exists($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true);
            }
            $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $receiptPath = 'uploads/expenses/'.$filename;
        }

        $expenseId = DB::transaction(function () use ($companyId, $validated, $netAmount, $hasVat, $vatRate, $vatAmount, $totalAmount, $receiptPath) {
            $id = DB::table('expenses')->insertGetId([
                'company_id' => $companyId,
                'category_id' => $validated['category_id'],
                'title' => $validated['title'],
                'net_amount' => $netAmount,
                'vat_enabled' => $hasVat,
                'vat_percentage' => $vatRate,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'] ?? null,
                'receipt_path' => $receiptPath,
                'expense_date' => $validated['expense_date'],
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityLogger::log(
                'CREATE',
                'Expense',
                $id,
                $companyId,
                null,
                [
                    'title' => $validated['title'],
                    'net_amount' => $netAmount,
                    'vat_amount' => $vatAmount,
                    'total_amount' => $totalAmount,
                    'expense_date' => $validated['expense_date'],
                    'payment_method' => $validated['payment_method'],
                ]
            );

            return $id;
        });

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense entry recorded successfully.');
    }

    /**
     * Show the form for editing an expense entry.
     */
    public function edit(Expense $expense): View|RedirectResponse
    {
        $user = auth()->user();
        abort_if(! $user || ! $user->hasCompanyAccess($expense->company_id), 403, 'Unauthorized access.');

        $company = DB::table('companies')->where('id', $expense->company_id)->first();
        $currency = $company->currency ?? 'LKR';

        $categories = ExpenseCategory::where(function ($q) use ($expense) {
            $q->whereNull('company_id')->orWhere('company_id', $expense->company_id);
        })
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get();

        $paymentMethods = PaymentMethod::where(function ($q) use ($expense) {
            $q->whereNull('company_id')->orWhere('company_id', $expense->company_id);
        })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('expenses.edit', compact('expense', 'company', 'currency', 'categories', 'paymentMethods'));
    }

    /**
     * Update the specified expense.
     */
    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || ! $user->hasCompanyAccess($expense->company_id), 403, 'Unauthorized access.');

        $validated = $request->validate([
            'category_id' => 'required|integer|exists:expense_categories,id',
            'title' => 'required|string|max:500',
            'net_amount' => 'required|numeric|gt:0',
            'vat_enabled' => 'nullable|boolean',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'vat_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|max:50',
            'reference' => 'nullable|string|max:255',
            'expense_date' => 'required|date',
            'receipt' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:10240',
        ]);

        $netAmount = (float) $validated['net_amount'];
        $hasVat = $request->boolean('vat_enabled');
        $vatRate = $hasVat ? (float) ($validated['vat_percentage'] ?? 0) : null;
        $vatAmount = $hasVat ? (float) ($validated['vat_amount'] ?? round(($netAmount * ($vatRate ?: 0)) / 100, 2)) : 0.00;
        $totalAmount = round($netAmount + $vatAmount, 2);

        $receiptPath = $expense->receipt_path;
        if ($request->hasFile('receipt')) {
            // Remove old file if exists
            if ($receiptPath && File::exists(public_path($receiptPath))) {
                @File::delete(public_path($receiptPath));
            }

            $file = $request->file('receipt');
            $uploadDir = public_path('uploads/expenses');
            if (! File::exists($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true);
            }
            $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $receiptPath = 'uploads/expenses/'.$filename;
        }

        $oldData = $expense->toArray();

        $expense->update([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'net_amount' => $netAmount,
            'vat_enabled' => $hasVat,
            'vat_percentage' => $vatRate,
            'vat_amount' => $vatAmount,
            'total_amount' => $totalAmount,
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'receipt_path' => $receiptPath,
            'expense_date' => $validated['expense_date'],
        ]);

        ActivityLogger::log(
            'UPDATE',
            'Expense',
            $expense->id,
            $expense->company_id,
            $oldData,
            $expense->fresh()->toArray()
        );

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense entry updated successfully.');
    }

    /**
     * Remove the specified expense.
     */
    public function destroy(Expense $expense): RedirectResponse
    {
        $user = auth()->user();
        abort_if(! $user || ! $user->hasCompanyAccess($expense->company_id), 403, 'Unauthorized access.');

        if ($expense->receipt_path && File::exists(public_path($expense->receipt_path))) {
            @File::delete(public_path($expense->receipt_path));
        }

        $oldData = $expense->toArray();
        $companyId = $expense->company_id;
        $expenseId = $expense->id;

        $expense->delete();

        ActivityLogger::log(
            'DELETE',
            'Expense',
            $expenseId,
            $companyId,
            $oldData,
            null
        );

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense entry deleted successfully.');
    }

    /**
     * Store a new expense category via AJAX.
     */
    public function storeCategory(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Unauthorized.');

        $companyId = CompanyContext::getSelectedCompanyId($user);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
        ]);

        $name = trim($validated['name']);

        $existing = ExpenseCategory::where('name', $name)
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $companyId))
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'category' => $existing,
            ]);
        }

        $category = ExpenseCategory::create([
            'company_id' => $companyId,
            'name' => $name,
            'description' => $validated['description'] ?? null,
            'status' => 'ACTIVE',
        ]);

        return response()->json([
            'success' => true,
            'category' => $category,
        ]);
    }
}
