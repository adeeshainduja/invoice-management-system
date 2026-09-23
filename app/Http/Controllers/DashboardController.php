<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        if ($request->filled('company_id')) {
            abort_if(! $user->hasCompanyAccess($request->integer('company_id')), 403, 'Unauthorized company access.');
        }

        $companies = $user->isAdmin()
            ? DB::table('companies')
                ->where('status', 'ACTIVE')
                ->orderBy('name')
                ->get(['id', 'name'])
            : $user->accessibleCompanies()
                ->where('companies.status', 'ACTIVE')
                ->orderBy('name')
                ->get(['companies.id', 'companies.name']);

        $companyId = $request->integer('company_id')
            ?: optional($companies->first())->id;

        $company = $companies->firstWhere('id', $companyId);

        $query = fn ($table) => DB::table($table)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId));

        // Available years for dropdown
        $currentYear = (int) now()->year;
        $currentMonth = (int) now()->month;

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $invYearSql = $isSqlite ? "DISTINCT strftime('%Y', invoice_date) as y" : 'DISTINCT YEAR(invoice_date) as y';
        $quoteYearSql = $isSqlite ? "DISTINCT strftime('%Y', quotation_date) as y" : 'DISTINCT YEAR(quotation_date) as y';

        $invoiceYears = DB::table('invoices')
            ->whereNotNull('invoice_date')
            ->selectRaw($invYearSql)
            ->pluck('y');

        $quotationYears = DB::table('quotations')
            ->whereNotNull('quotation_date')
            ->selectRaw($quoteYearSql)
            ->pluck('y');

        $availableYears = collect([$currentYear])
            ->merge($invoiceYears)
            ->merge($quotationYears)
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        // Period filter values
        $selectedYear = $request->filled('year') ? (int) $request->input('year') : $currentYear;

        if ($request->has('month')) {
            $rawMonth = $request->input('month');
            $selectedMonth = ($rawMonth === 'all' || $rawMonth === '') ? 'all' : (int) $rawMonth;
        } else {
            // Default to current month
            $selectedMonth = $currentMonth;
        }

        $isAllMonths = ($selectedMonth === 'all');

        // Formatted period labels
        if ($isAllMonths) {
            $periodLabel = "Year {$selectedYear}";
            $cardPeriodLabel = "Year {$selectedYear}";
        } else {
            $periodCarbon = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1);
            $periodLabel = $periodCarbon->format('F Y');
            $cardPeriodLabel = ($selectedYear === $currentYear && (int) $selectedMonth === $currentMonth)
                ? 'This month'
                : $periodCarbon->format('M Y');
        }

        // Growth calculation helper
        $growth = function ($current, $previous) {
            if ($previous == 0) {
                return $current > 0 ? 100 : 0;
            }

            return round((($current - $previous) / $previous) * 100);
        };

        // 1. Companies count
        $companyCount = $user->isAdmin()
            ? DB::table('companies')->where('status', 'ACTIVE')->count()
            : $user->accessibleCompanies()->where('companies.status', 'ACTIVE')->count();

        // 2. Customers count in selected period (based on created_at)
        $customerCount = (clone $query('customers'))
            ->whereYear('created_at', $selectedYear)
            ->when(! $isAllMonths, fn ($q) => $q->whereMonth('created_at', $selectedMonth))
            ->count();

        // 3. Quotations (based on quotation_date)
        $quotationPeriodQuery = (clone $query('quotations'))
            ->whereYear('quotation_date', $selectedYear)
            ->when(! $isAllMonths, fn ($q) => $q->whereMonth('quotation_date', $selectedMonth));

        $quotationStats = (clone $quotationPeriodQuery)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'ACCEPTED' THEN 1 ELSE 0 END) as accepted,
                SUM(CASE WHEN status = 'REJECTED' THEN 1 ELSE 0 END) as rejected,
                SUM(CASE WHEN status = 'DRAFT' THEN 1 ELSE 0 END) as draft,
                SUM(CASE WHEN status = 'CONVERTED' THEN 1 ELSE 0 END) as converted
            ")
            ->first();

        $quotationCount = (int) ($quotationStats->total ?? 0);

        // Previous period for quotations growth
        if ($isAllMonths) {
            $quotationPrevious = (clone $query('quotations'))
                ->whereYear('quotation_date', $selectedYear - 1)
                ->count();
        } else {
            $prevDate = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->subMonth();
            $quotationPrevious = (clone $query('quotations'))
                ->whereYear('quotation_date', $prevDate->year)
                ->whereMonth('quotation_date', $prevDate->month)
                ->count();
        }

        // 4. Invoices (based on invoice_date)
        $invoicePeriodQuery = (clone $query('invoices'))
            ->whereYear('invoice_date', $selectedYear)
            ->when(! $isAllMonths, fn ($q) => $q->whereMonth('invoice_date', $selectedMonth));

        $invoiceStats = (clone $invoicePeriodQuery)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'PAID' THEN 1 ELSE 0 END) as paid,
                SUM(CASE WHEN status = 'PARTIALLY_PAID' THEN 1 ELSE 0 END) as partial,
                SUM(CASE WHEN status NOT IN ('PAID', 'PARTIALLY_PAID', 'CANCELLED') THEN 1 ELSE 0 END) as unpaid,
                SUM(CASE WHEN status IN ('ISSUED', 'DRAFT') THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN due_date < ? AND status NOT IN ('PAID', 'CANCELLED') AND balance_amount > 0 THEN 1 ELSE 0 END) as overdue
            ", [now()->toDateString()])
            ->first();

        $invoiceCount = (int) ($invoiceStats->total ?? 0);

        // Previous period for invoices growth
        if ($isAllMonths) {
            $invoicePrevious = (clone $query('invoices'))
                ->whereYear('invoice_date', $selectedYear - 1)
                ->count();
        } else {
            $prevDate = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->subMonth();
            $invoicePrevious = (clone $query('invoices'))
                ->whereYear('invoice_date', $prevDate->year)
                ->whereMonth('invoice_date', $prevDate->month)
                ->count();
        }

        $invoiceStatus = (object) [
            'paid' => (int) ($invoiceStats->paid ?? 0),
            'partial' => (int) ($invoiceStats->partial ?? 0),
            'unpaid' => (int) ($invoiceStats->unpaid ?? 0),
            'pending' => (int) ($invoiceStats->pending ?? 0),
            'overdue' => (int) ($invoiceStats->overdue ?? 0),
        ];

        // 5. Monthly overview chart
        $monthlyLabels = [];
        $monthlyQuotations = [];
        $monthlyInvoices = [];

        if ($isAllMonths) {
            // When selecting YEAR: Show Jan - Dec
            for ($m = 1; $m <= 12; $m++) {
                $mCarbon = Carbon::createFromDate($selectedYear, $m, 1);
                $monthlyLabels[] = $mCarbon->format('M');

                $monthlyQuotations[] = (clone $query('quotations'))
                    ->whereYear('quotation_date', $selectedYear)
                    ->whereMonth('quotation_date', $m)
                    ->count();

                $monthlyInvoices[] = (clone $query('invoices'))
                    ->whereYear('invoice_date', $selectedYear)
                    ->whereMonth('invoice_date', $m)
                    ->count();
            }
        } else {
            // When selecting MONTH + YEAR: Chart shows selected month's counts
            $monthlyLabels[] = Carbon::createFromDate($selectedYear, (int) $selectedMonth, 1)->format('M Y');
            $monthlyQuotations[] = $quotationCount;
            $monthlyInvoices[] = $invoiceCount;
        }

        // 6. Recent quotations (within selected period)
        $recentQuotations = DB::table('quotations')
            ->join('customers', 'quotations.customer_id', '=', 'customers.id')
            ->when($companyId, fn ($q) => $q->where('quotations.company_id', $companyId))
            ->whereYear('quotations.quotation_date', $selectedYear)
            ->when(! $isAllMonths, fn ($q) => $q->whereMonth('quotations.quotation_date', $selectedMonth))
            ->select(
                'quotations.quotation_number',
                'quotations.quotation_date',
                'quotations.expiry_date',
                'quotations.grand_total',
                'quotations.status',
                'customers.business_name'
            )
            ->orderByDesc('quotations.quotation_date')
            ->limit(5)
            ->get();

        // 7. Recent invoices (within selected period)
        $recentInvoices = DB::table('invoices')
            ->join('customers', 'invoices.customer_id', '=', 'customers.id')
            ->when($companyId, fn ($q) => $q->where('invoices.company_id', $companyId))
            ->whereYear('invoices.invoice_date', $selectedYear)
            ->when(! $isAllMonths, fn ($q) => $q->whereMonth('invoices.invoice_date', $selectedMonth))
            ->select(
                'invoices.invoice_number',
                'invoices.invoice_date',
                'invoices.grand_total',
                'invoices.status',
                'customers.business_name'
            )
            ->orderByDesc('invoices.invoice_date')
            ->limit(5)
            ->get();

        // 8. Outstanding and Overdue (within selected period invoices)
        $periodInvoices = (clone $query('invoices'))
            ->whereYear('invoice_date', $selectedYear)
            ->when(! $isAllMonths, fn ($q) => $q->whereMonth('invoice_date', $selectedMonth));

        $outstandingQuery = (clone $periodInvoices)
            ->whereNotIn('status', ['PAID', 'CANCELLED'])
            ->where('balance_amount', '>', 0);

        $outstandingAmount = (float) ((clone $outstandingQuery)->sum('balance_amount') ?? 0);
        $outstandingCount = (int) ((clone $outstandingQuery)->count());

        $overdueQuery = (clone $periodInvoices)
            ->whereNotIn('status', ['PAID', 'CANCELLED'])
            ->where('balance_amount', '>', 0)
            ->where('due_date', '<', now()->toDateString());

        $overdueAmount = (float) ((clone $overdueQuery)->sum('balance_amount') ?? 0);
        $overdueCount = (int) ((clone $overdueQuery)->count());

        // 9. Payments (based on payment_date)
        $paymentsQuery = DB::table('payments')
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->when($companyId, fn ($q) => $q->where('invoices.company_id', $companyId))
            ->whereYear('payments.payment_date', $selectedYear)
            ->when(! $isAllMonths, fn ($q) => $q->whereMonth('payments.payment_date', $selectedMonth));

        $payments = (float) ((clone $paymentsQuery)->sum('payments.amount') ?? 0);
        $paymentCount = (int) ((clone $paymentsQuery)->count());

        $paymentMethodBreakdown = (clone $paymentsQuery)
            ->select('payments.payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(payments.amount) as total'))
            ->groupBy('payments.payment_method')
            ->get();

        $quotationGrowth = $growth($quotationCount, $quotationPrevious);
        $invoiceGrowth = $growth($invoiceCount, $invoicePrevious);

        // AJAX response
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'periodLabel' => $periodLabel,
                'cardPeriodLabel' => $cardPeriodLabel,
                'selectedMonth' => $selectedMonth,
                'selectedYear' => $selectedYear,
                'companyCount' => $companyCount,
                'customerCount' => $customerCount,
                'quotationCount' => $quotationCount,
                'invoiceCount' => $invoiceCount,
                'quotationGrowth' => $quotationGrowth,
                'invoiceGrowth' => $invoiceGrowth,
                'monthlyLabels' => $monthlyLabels,
                'monthlyQuotations' => $monthlyQuotations,
                'monthlyInvoices' => $monthlyInvoices,
                'invoiceStatus' => [
                    'paid' => $invoiceStatus->paid,
                    'partial' => $invoiceStatus->partial,
                    'unpaid' => $invoiceStatus->unpaid,
                    'pending' => $invoiceStatus->pending,
                    'overdue' => $invoiceStatus->overdue,
                ],
                'quotationStats' => $quotationStats,
                'outstandingAmount' => number_format($outstandingAmount, 2),
                'outstandingCount' => $outstandingCount,
                'overdueAmount' => number_format($overdueAmount, 2),
                'overdueCount' => $overdueCount,
                'payments' => number_format($payments, 2),
                'paymentCount' => $paymentCount,
                'paymentMethodBreakdown' => $paymentMethodBreakdown,
                'recentQuotations' => $recentQuotations->map(fn ($q) => [
                    'quotation_number' => $q->quotation_number,
                    'business_name' => $q->business_name,
                    'date' => Carbon::parse($q->quotation_date)->format('d M Y'),
                    'expiry_date' => $q->expiry_date ? Carbon::parse($q->expiry_date)->format('d M Y') : '-',
                    'grand_total' => number_format($q->grand_total, 2),
                    'status' => ucfirst(strtolower($q->status)),
                    'status_class' => strtolower($q->status),
                ]),
                'recentInvoices' => $recentInvoices->map(fn ($inv) => [
                    'invoice_number' => $inv->invoice_number,
                    'business_name' => $inv->business_name,
                    'date' => Carbon::parse($inv->invoice_date)->format('d M Y'),
                    'grand_total' => number_format($inv->grand_total, 2),
                    'status' => ucwords(strtolower(str_replace('_', ' ', $inv->status))),
                    'status_class' => strtolower(str_replace('_', '-', $inv->status)),
                ]),
            ]);
        }

        return view('dashboard.index', [
            'companies' => $companies,
            'company' => $company,
            'companyId' => $companyId,

            'availableYears' => $availableYears,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'periodLabel' => $periodLabel,
            'cardPeriodLabel' => $cardPeriodLabel,

            'companyCount' => $companyCount,
            'customerCount' => $customerCount,
            'quotationCount' => $quotationCount,
            'invoiceCount' => $invoiceCount,

            'quotationGrowth' => $quotationGrowth,
            'invoiceGrowth' => $invoiceGrowth,

            'monthlyLabels' => $monthlyLabels,
            'monthlyQuotations' => $monthlyQuotations,
            'monthlyInvoices' => $monthlyInvoices,

            'invoiceStatus' => $invoiceStatus,
            'quotationStats' => $quotationStats,

            'recentQuotations' => $recentQuotations,
            'recentInvoices' => $recentInvoices,

            'outstandingAmount' => $outstandingAmount,
            'outstandingCount' => $outstandingCount,

            'overdueAmount' => $overdueAmount,
            'overdueCount' => $overdueCount,

            'payments' => $payments,
            'paymentCount' => $paymentCount,
            'paymentMethodBreakdown' => $paymentMethodBreakdown,
        ]);
    }
}
