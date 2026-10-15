<?php

namespace App\Http\Controllers;

use App\Services\CompanyContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /**
     * Display the financial activity calendar.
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

        // Selected Month and Year
        $year = $request->filled('year') ? (int) $request->input('year') : (int) now()->year;
        $month = $request->filled('month') ? (int) $request->input('month') : (int) now()->month;

        $targetDate = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $startOfMonth = $targetDate->copy()->startOfMonth();
        $endOfMonth = $targetDate->copy()->endOfMonth();

        $prevMonthDate = $targetDate->copy()->subMonth();
        $nextMonthDate = $targetDate->copy()->addMonth();

        $monthLabel = $targetDate->format('F Y');

        $calendarDays = [];
        $monthTotals = [
            'invoices_count' => 0,
            'invoices_amount' => 0.00,
            'quotations_count' => 0,
            'quotations_amount' => 0.00,
            'incomes_count' => 0,
            'incomes_amount' => 0.00,
            'expenses_count' => 0,
            'expenses_amount' => 0.00,
        ];

        if ($companyId) {
            // 1. Fetch Invoices for this month
            $invoices = DB::table('invoices')
                ->leftJoin('customers', 'invoices.customer_id', '=', 'customers.id')
                ->where('invoices.company_id', $companyId)
                ->whereBetween('invoices.invoice_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->where('invoices.status', '!=', 'CANCELLED')
                ->select(
                    'invoices.id',
                    'invoices.invoice_number',
                    'invoices.invoice_date',
                    'invoices.grand_total',
                    'invoices.status',
                    'customers.business_name as customer_name'
                )
                ->get()
                ->groupBy(fn ($item) => Carbon::parse($item->invoice_date)->toDateString());

            // 2. Fetch Quotations for this month
            $quotations = DB::table('quotations')
                ->leftJoin('customers', 'quotations.customer_id', '=', 'customers.id')
                ->where('quotations.company_id', $companyId)
                ->whereBetween('quotations.quotation_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->where('quotations.status', '!=', 'REJECTED')
                ->select(
                    'quotations.id',
                    'quotations.quotation_number',
                    'quotations.quotation_date',
                    'quotations.grand_total',
                    'quotations.status',
                    'customers.business_name as customer_name'
                )
                ->get()
                ->groupBy(fn ($item) => Carbon::parse($item->quotation_date)->toDateString());

            // 3. Fetch Incomes for this month
            $incomes = DB::table('incomes')
                ->leftJoin('income_categories', 'incomes.category_id', '=', 'income_categories.id')
                ->where('incomes.company_id', $companyId)
                ->whereBetween('incomes.income_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->select(
                    'incomes.id',
                    'incomes.income_date',
                    'incomes.title',
                    'incomes.total_amount',
                    'incomes.source_type',
                    'incomes.payment_method',
                    'income_categories.name as category_name'
                )
                ->get()
                ->groupBy(fn ($item) => Carbon::parse($item->income_date)->toDateString());

            // 4. Fetch Expenses for this month
            $expenses = DB::table('expenses')
                ->leftJoin('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
                ->where('expenses.company_id', $companyId)
                ->whereBetween('expenses.expense_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->select(
                    'expenses.id',
                    'expenses.expense_date',
                    'expenses.title',
                    'expenses.total_amount',
                    'expenses.payment_method',
                    'expense_categories.name as category_name'
                )
                ->get()
                ->groupBy(fn ($item) => Carbon::parse($item->expense_date)->toDateString());

            // Build full month grid (1 to last day of month)
            $daysInMonth = $targetDate->daysInMonth;

            // Start of week offset (0 = Sunday, 1 = Monday)
            $firstDayOfWeek = $startOfMonth->dayOfWeek; // 0 (Sun) to 6 (Sat)

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $curDate = Carbon::createFromDate($year, $month, $d)->toDateString();

                $dayInvoices = $invoices->get($curDate, collect());
                $dayQuotes = $quotations->get($curDate, collect());
                $dayIncomes = $incomes->get($curDate, collect());
                $dayExpenses = $expenses->get($curDate, collect());

                $invSum = (float) $dayInvoices->sum('grand_total');
                $quoteSum = (float) $dayQuotes->sum('grand_total');
                $incSum = (float) $dayIncomes->sum('total_amount');
                $expSum = (float) $dayExpenses->sum('total_amount');

                // Accumulate month totals
                $monthTotals['invoices_count'] += $dayInvoices->count();
                $monthTotals['invoices_amount'] += $invSum;
                $monthTotals['quotations_count'] += $dayQuotes->count();
                $monthTotals['quotations_amount'] += $quoteSum;
                $monthTotals['incomes_count'] += $dayIncomes->count();
                $monthTotals['incomes_amount'] += $incSum;
                $monthTotals['expenses_count'] += $dayExpenses->count();
                $monthTotals['expenses_amount'] += $expSum;

                $calendarDays[$d] = [
                    'day' => $d,
                    'date_string' => $curDate,
                    'is_today' => ($curDate === now()->toDateString()),
                    'invoices' => $dayInvoices,
                    'invoices_total' => $invSum,
                    'quotations' => $dayQuotes,
                    'quotations_total' => $quoteSum,
                    'incomes' => $dayIncomes,
                    'incomes_total' => $incSum,
                    'expenses' => $dayExpenses,
                    'expenses_total' => $expSum,
                    'net_cashflow' => ($incSum - $expSum),
                ];
            }
        } else {
            $firstDayOfWeek = $startOfMonth->dayOfWeek;
            $daysInMonth = $targetDate->daysInMonth;
        }

        return view('calendar.index', compact(
            'companyList',
            'companyId',
            'currency',
            'year',
            'month',
            'monthLabel',
            'prevMonthDate',
            'nextMonthDate',
            'firstDayOfWeek',
            'daysInMonth',
            'calendarDays',
            'monthTotals'
        ));
    }
}
