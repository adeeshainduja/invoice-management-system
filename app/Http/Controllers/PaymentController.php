<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\CompanyContext;
use App\Services\IncomeSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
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
            ? DB::table('companies')
                ->where('id', $companyId)
                ->value('currency') ?? 'LKR'
            : 'LKR';

        $stats = [
            'outstanding_amount' => 0,
            'outstanding_count' => 0,

            'total_received' => 0,
            'payment_count' => 0,

            'completed_count' => 0,
            'completed_amount' => 0,

            'overdue_count' => 0,
            'overdue_amount' => 0,

            'pending_count' => 0,
            'pending_amount' => 0,

            'month_received' => 0,
            'month_count' => 0,
        ];

        if ($companyId) {

            /*
            |--------------------------------------------------------------------------
            | Outstanding
            |--------------------------------------------------------------------------
            */

            $outstanding = DB::table('invoices')
                ->where('company_id', $companyId)
                ->where('balance_amount', '>', 0)
                ->whereNotIn('status', [
                    'DRAFT',
                    'CANCELLED',
                ]);

            $stats['outstanding_amount'] =
                (clone $outstanding)
                    ->sum('balance_amount');

            $stats['outstanding_count'] =
                (clone $outstanding)
                    ->count();

            /*
            |--------------------------------------------------------------------------
            | Total Payments Received
            |--------------------------------------------------------------------------
            */

            $received = DB::table('payments')
                ->join(
                    'invoices',
                    'payments.invoice_id',
                    '=',
                    'invoices.id'
                )
                ->where(
                    'invoices.company_id',
                    $companyId
                );

            $stats['total_received'] =
                (clone $received)
                    ->sum('payments.amount');

            $stats['payment_count'] =
                (clone $received)
                    ->count();

            /*
            |--------------------------------------------------------------------------
            | Completed
            |--------------------------------------------------------------------------
            */

            $completed = DB::table('invoices')
                ->where('company_id', $companyId)
                ->where('status', 'PAID');

            $stats['completed_count'] =
                (clone $completed)
                    ->count();

            $stats['completed_amount'] =
                (clone $completed)
                    ->sum('grand_total');

            /*
            |--------------------------------------------------------------------------
            | Overdue
            |--------------------------------------------------------------------------
            */

            $overdue = DB::table('invoices')
                ->where('company_id', $companyId)
                ->whereDate('due_date', '<', today())
                ->where('balance_amount', '>', 0)
                ->whereNotIn('status', [
                    'DRAFT',
                    'PAID',
                    'CANCELLED',
                ]);

            $stats['overdue_count'] =
                (clone $overdue)
                    ->count();

            $stats['overdue_amount'] =
                (clone $overdue)
                    ->sum('balance_amount');

            /*
            |--------------------------------------------------------------------------
            | Pending
            |--------------------------------------------------------------------------
            */

            $pending = DB::table('invoices')
                ->where('company_id', $companyId)
                ->where('balance_amount', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('due_date')
                        ->orWhereDate(
                            'due_date',
                            '>=',
                            today()
                        );
                })
                ->whereNotIn('status', [
                    'DRAFT',
                    'PAID',
                    'CANCELLED',
                ]);

            $stats['pending_count'] =
                (clone $pending)
                    ->count();

            $stats['pending_amount'] =
                (clone $pending)
                    ->sum('balance_amount');

            /*
            |--------------------------------------------------------------------------
            | Received This Month
            |--------------------------------------------------------------------------
            */

            $monthStart =
                now()->startOfMonth()->toDateString();

            $monthEnd =
                now()->endOfMonth()->toDateString();

            $monthPayments = DB::table('payments')
                ->join(
                    'invoices',
                    'payments.invoice_id',
                    '=',
                    'invoices.id'
                )
                ->where(
                    'invoices.company_id',
                    $companyId
                )
                ->whereBetween(
                    'payments.payment_date',
                    [$monthStart, $monthEnd]
                );

            $stats['month_received'] =
                (clone $monthPayments)
                    ->sum('payments.amount');

            $stats['month_count'] =
                (clone $monthPayments)
                    ->count();
        }

        /*
        |--------------------------------------------------------------------------
        | Payment History
        |--------------------------------------------------------------------------
        */

        $payments = DB::table('payments')
            ->join(
                'invoices',
                'payments.invoice_id',
                '=',
                'invoices.id'
            )
            ->join(
                'customers',
                'invoices.customer_id',
                '=',
                'customers.id'
            )
            ->leftJoin(
                'users',
                'payments.created_by',
                '=',
                'users.id'
            )
            ->when(
                $companyId,
                fn ($q) => $q->where(
                    'invoices.company_id',
                    $companyId
                ),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->when(
                $request->search,
                function ($q, $search) {

                    $q->where(function ($query) use ($search) {

                        $query
                            ->where(
                                'invoices.invoice_number',
                                'like',
                                "%{$search}%"
                            )
                            ->orWhere(
                                'customers.business_name',
                                'like',
                                "%{$search}%"
                            )
                            ->orWhere(
                                'payments.reference',
                                'like',
                                "%{$search}%"
                            );
                    });
                }
            )
            ->when(
                $request->payment_method,
                fn ($q, $method) => $q->where(
                    'payments.payment_method',
                    $method
                )
            )
            ->when(
                $request->status,
                fn ($q, $status) => $q->where(
                    'invoices.status',
                    $status
                )
            )
            ->when(
                $request->from_date,
                fn ($q, $date) => $q->whereDate(
                    'payments.payment_date',
                    '>=',
                    $date
                )
            )
            ->when(
                $request->to_date,
                fn ($q, $date) => $q->whereDate(
                    'payments.payment_date',
                    '<=',
                    $date
                )
            )
            ->select(
                'payments.id',
                'payments.invoice_id',
                'payments.payment_date',
                'payments.amount',
                'payments.payment_method',
                'payments.reference',
                'payments.notes',

                'invoices.invoice_number',
                'invoices.invoice_date',
                'invoices.due_date',
                'invoices.grand_total',
                'invoices.amount_paid',
                'invoices.balance_amount',
                'invoices.status',

                'customers.business_name',
                'customers.customer_name',

                'users.name as recorded_by'
            )
            ->orderByDesc('payments.payment_date')
            ->orderByDesc('payments.id')
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', compact(
            'companyList',
            'companyId',
            'currency',
            'stats',
            'payments'
        ));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $invoiceId = $request->integer('invoice_id');
        abort_if(! $invoiceId, 404, 'Invoice ID is required.');

        $invoice = DB::table('invoices')
            ->where('id', $invoiceId)
            ->first();

        abort_if(! $invoice, 404, 'Invoice not found.');
        abort_if(! $user->hasCompanyAccess($invoice->company_id), 403, 'Unauthorized company access.');

        if ($invoice->status === 'CANCELLED') {
            return redirect()
                ->route('invoices.show', $invoice->id)
                ->with('error', 'Cannot record payment for a cancelled invoice.');
        }

        if ($invoice->status === 'PAID' || (float) $invoice->balance_amount <= 0) {
            return redirect()
                ->route('invoices.show', $invoice->id)
                ->with('info', 'This invoice is already fully paid.');
        }

        $company = DB::table('companies')
            ->where('id', $invoice->company_id)
            ->first();

        $customer = DB::table('customers')
            ->where('id', $invoice->customer_id)
            ->first();

        $currency = $company->currency ?? 'LKR';

        $payments = DB::table('payments')
            ->where('invoice_id', $invoice->id)
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        return view('payments.create', compact('invoice', 'company', 'customer', 'currency', 'payments'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Your account is deactivated. Please contact admin.');

        $validated = $request->validate([
            'invoice_id' => 'required|integer|exists:invoices,id',
            'payment_amount' => 'required|numeric|gt:0',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string|max:50',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $invoice = DB::table('invoices')
            ->where('id', $validated['invoice_id'])
            ->first();

        abort_if(! $invoice, 404, 'Invoice not found.');
        abort_if(! $user->hasCompanyAccess($invoice->company_id), 403, 'Unauthorized company access.');

        if ($invoice->status === 'CANCELLED') {
            throw ValidationException::withMessages([
                'payment_amount' => 'Cannot record payment for a cancelled invoice.',
            ]);
        }

        $company = DB::table('companies')
            ->where('id', $invoice->company_id)
            ->first();

        $currency = $company->currency ?? 'LKR';

        $currentBalance = $this->decimalToInteger($invoice->balance_amount);
        $paymentAmount = $this->decimalToInteger($validated['payment_amount']);

        if ($currentBalance <= 0 || $invoice->status === 'PAID') {
            throw ValidationException::withMessages([
                'payment_amount' => 'This invoice is already fully paid.',
            ]);
        }

        if ($paymentAmount > $currentBalance) {
            $formattedBalance = number_format((float) $invoice->balance_amount, 2);
            throw ValidationException::withMessages([
                'payment_amount' => "Payment amount cannot exceed the remaining balance ({$currency} {$formattedBalance}).",
            ]);
        }

        DB::transaction(function () use ($invoice, $validated, $paymentAmount, $currentBalance) {
            $paymentDecimal = $this->integerToDecimal($paymentAmount);

            $paymentId = DB::table('payments')->insertGetId([
                'invoice_id' => $invoice->id,
                'payment_date' => $validated['payment_date'],
                'amount' => $paymentDecimal,
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            IncomeSyncService::syncInvoicePayment(
                $paymentId,
                $invoice->id,
                $invoice->company_id,
                $invoice->invoice_number,
                $paymentDecimal,
                $validated['payment_date'],
                $validated['payment_method'],
                $validated['reference'] ?? null,
                $validated['notes'] ?? null,
                auth()->id()
            );

            $newBalance = max(0, $currentBalance - $paymentAmount);
            $currentPaid = $this->decimalToInteger($invoice->amount_paid);
            $newPaid = $currentPaid + $paymentAmount;

            $newStatus = $newBalance === 0 ? 'PAID' : 'PARTIALLY_PAID';

            DB::table('invoices')
                ->where('id', $invoice->id)
                ->update([
                    'amount_paid' => $this->integerToDecimal($newPaid),
                    'balance_amount' => $this->integerToDecimal($newBalance),
                    'status' => $newStatus,
                    'updated_at' => now(),
                ]);

            ActivityLogger::log(
                'RECORD PAYMENT',
                'Invoice',
                $invoice->id,
                $invoice->company_id,
                [
                    'amount_paid' => $invoice->amount_paid,
                    'balance_amount' => $invoice->balance_amount,
                    'status' => $invoice->status,
                ],
                [
                    'amount_paid' => $this->integerToDecimal($newPaid),
                    'balance_amount' => $this->integerToDecimal($newBalance),
                    'payment_amount' => $paymentDecimal,
                    'status' => $newStatus,
                ]
            );

            ActivityLogger::log(
                'CREATE',
                'Payment',
                $paymentId,
                $invoice->company_id,
                null,
                [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'amount' => $paymentDecimal,
                    'payment_method' => $validated['payment_method'],
                    'payment_date' => $validated['payment_date'],
                    'reference' => $validated['reference'] ?? null,
                ]
            );
        });

        return redirect()
            ->route('invoices.show', $invoice->id)
            ->with('success', 'Payment of '.$currency.' '.number_format($validated['payment_amount'], 2).' recorded successfully.');
    }

    private function decimalToInteger(mixed $value, int $scale = 2): int
    {
        $value = trim((string) $value);

        $negative = str_starts_with($value, '-');

        if ($negative) {
            $value = substr($value, 1);
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        $whole = preg_replace('/[^0-9]/', '', $whole);
        $fraction = preg_replace('/[^0-9]/', '', $fraction);
        $fraction = substr(str_pad($fraction, $scale, '0'), 0, $scale);

        $multiplier = 10 ** $scale;
        $result = ((int) ($whole ?: 0) * $multiplier) + (int) ($fraction ?: 0);

        return $negative ? -$result : $result;
    }

    private function integerToDecimal(int $value, int $scale = 2): string
    {
        $negative = $value < 0;
        $value = abs($value);

        $multiplier = 10 ** $scale;
        $whole = intdiv($value, $multiplier);
        $fraction = $value % $multiplier;

        $formatted = sprintf('%d.%0'.$scale.'d', $whole, $fraction);

        return $negative ? '-'.$formatted : $formatted;
    }
}
