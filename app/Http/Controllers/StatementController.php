<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Services\CompanyContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatementController extends Controller
{
    /**
     * Display the company financial / cashflow statement.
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

        $company = $companyId ? DB::table('companies')->where('id', $companyId)->first() : null;
        $currency = $company->currency ?? 'LKR';

        // Available years
        $currentYear = (int) now()->year;
        $currentMonth = (int) now()->month;

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $incomeYearSql = $isSqlite ? "DISTINCT strftime('%Y', income_date) as y" : 'DISTINCT YEAR(income_date) as y';
        $expenseYearSql = $isSqlite ? "DISTINCT strftime('%Y', expense_date) as y" : 'DISTINCT YEAR(expense_date) as y';

        $incomeYears = DB::table('incomes')->whereNotNull('income_date')->selectRaw($incomeYearSql)->pluck('y');
        $expenseYears = DB::table('expenses')->whereNotNull('expense_date')->selectRaw($expenseYearSql)->pluck('y');

        $availableYears = collect([$currentYear])
            ->merge($incomeYears)
            ->merge($expenseYears)
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        // Selected period: defaults to current year & current month
        $selectedYear = $request->filled('year') ? (int) $request->input('year') : $currentYear;

        if ($request->has('month')) {
            $rawMonth = $request->input('month');
            $selectedMonth = ($rawMonth === 'all' || $rawMonth === '') ? 'all' : (int) $rawMonth;
        } else {
            $selectedMonth = $currentMonth;
        }

        $isAllMonths = ($selectedMonth === 'all');

        $search = trim((string) $request->input('search'));
        $paymentMethodFilter = $request->input('payment_method');

        // Available payment methods for filter
        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $companyId))
            ->orderBy('name')
            ->get();

        $transactions = collect();
        $totalIncome = 0.00;
        $totalExpense = 0.00;
        $openingBalance = 0.00;

        if ($companyId) {
            // Determine start date of selected period for opening balance
            if ($isAllMonths) {
                $periodStartDate = Carbon::createFromDate($selectedYear, 1, 1)->startOfDay()->toDateString();
            } else {
                $periodStartDate = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->startOfDay()->toDateString();
            }

            // Calculate Opening Balance prior to periodStartDate
            $priorIncome = (float) DB::table('incomes')
                ->where('company_id', $companyId)
                ->whereDate('income_date', '<', $periodStartDate)
                ->sum('total_amount');

            $priorExpense = (float) DB::table('expenses')
                ->where('company_id', $companyId)
                ->whereDate('expense_date', '<', $periodStartDate)
                ->sum('total_amount');

            $openingBalance = $priorIncome - $priorExpense;

            // Incomes in period
            $incomesQuery = DB::table('incomes')
                ->leftJoin('income_categories', 'incomes.category_id', '=', 'income_categories.id')
                ->leftJoin('invoices', 'incomes.invoice_id', '=', 'invoices.id')
                ->where('incomes.company_id', $companyId)
                ->whereYear('incomes.income_date', $selectedYear)
                ->when(! $isAllMonths, fn ($q) => $q->whereMonth('incomes.income_date', $selectedMonth))
                ->when($paymentMethodFilter, fn ($q) => $q->where('incomes.payment_method', $paymentMethodFilter))
                ->when($search, function ($q) use ($search) {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('incomes.title', 'like', "%{$search}%")
                            ->orWhere('incomes.reference', 'like', "%{$search}%")
                            ->orWhere('invoices.invoice_number', 'like', "%{$search}%")
                            ->orWhere('income_categories.name', 'like', "%{$search}%");
                    });
                })
                ->select(
                    'incomes.id',
                    'incomes.income_date as transaction_date',
                    'incomes.title as description',
                    'incomes.source_type',
                    'incomes.payment_method',
                    'incomes.reference',
                    'incomes.total_amount as amount',
                    'incomes.invoice_id',
                    'invoices.invoice_number',
                    'income_categories.name as category_name',
                    DB::raw("'INCOME' as entry_type")
                );

            $incomesList = $incomesQuery->get();

            // Expenses in period
            $expensesQuery = DB::table('expenses')
                ->leftJoin('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
                ->where('expenses.company_id', $companyId)
                ->whereYear('expenses.expense_date', $selectedYear)
                ->when(! $isAllMonths, fn ($q) => $q->whereMonth('expenses.expense_date', $selectedMonth))
                ->when($paymentMethodFilter, fn ($q) => $q->where('expenses.payment_method', $paymentMethodFilter))
                ->when($search, function ($q) use ($search) {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('expenses.title', 'like', "%{$search}%")
                            ->orWhere('expenses.reference', 'like', "%{$search}%")
                            ->orWhere('expense_categories.name', 'like', "%{$search}%");
                    });
                })
                ->select(
                    'expenses.id',
                    'expenses.expense_date as transaction_date',
                    'expenses.title as description',
                    DB::raw("'' as source_type"),
                    'expenses.payment_method',
                    'expenses.reference',
                    'expenses.total_amount as amount',
                    DB::raw('NULL as invoice_id'),
                    DB::raw('NULL as invoice_number'),
                    'expense_categories.name as category_name',
                    DB::raw("'EXPENSE' as entry_type")
                );

            $expensesList = $expensesQuery->get();

            // Merge and sort ASC by date to calculate running balance accurately
            $merged = $incomesList->concat($expensesList)->sortBy([
                ['transaction_date', 'asc'],
                ['id', 'asc'],
            ]);

            $currentRunning = $openingBalance;
            $processed = $merged->map(function ($item) use (&$currentRunning, &$totalIncome, &$totalExpense) {
                $amount = (float) $item->amount;
                if ($item->entry_type === 'INCOME') {
                    $totalIncome += $amount;
                    $currentRunning += $amount;
                    $incomeAmt = $amount;
                    $expenseAmt = 0.00;
                } else {
                    $totalExpense += $amount;
                    $currentRunning -= $amount;
                    $incomeAmt = 0.00;
                    $expenseAmt = $amount;
                }

                return (object) [
                    'id' => $item->id,
                    'entry_type' => $item->entry_type,
                    'date' => Carbon::parse($item->transaction_date),
                    'description' => $item->description,
                    'category_name' => $item->category_name,
                    'source_type' => $item->source_type,
                    'invoice_id' => $item->invoice_id,
                    'invoice_number' => $item->invoice_number,
                    'payment_method' => $item->payment_method,
                    'reference' => $item->reference,
                    'income_amount' => $incomeAmt,
                    'expense_amount' => $expenseAmt,
                    'running_balance' => $currentRunning,
                ];
            });

            // Display in reverse chronological order (newest first)
            $transactions = $processed->reverse()->values();
        }

        $netBalance = $totalIncome - $totalExpense;
        $closingBalance = $openingBalance + $netBalance;

        $periodLabel = $isAllMonths
            ? "Full Year {$selectedYear}"
            : Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->format('F Y');

        return view('statements.index', compact(
            'company',
            'companyList',
            'companyId',
            'currency',
            'availableYears',
            'selectedYear',
            'selectedMonth',
            'periodLabel',
            'paymentMethods',
            'transactions',
            'openingBalance',
            'totalIncome',
            'totalExpense',
            'netBalance',
            'closingBalance'
        ));
    }
}
