<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $category = DB::table('income_categories')
            ->where('name', 'Invoice Payment')
            ->first();

        $categoryId = $category ? $category->id : DB::table('income_categories')->insertGetId([
            'name' => 'Invoice Payment',
            'is_system' => true,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payments = DB::table('payments')
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->select(
                'payments.id as payment_id',
                'payments.invoice_id',
                'payments.amount',
                'payments.payment_date',
                'payments.payment_method',
                'payments.reference',
                'payments.notes',
                'payments.created_by',
                'payments.created_at',
                'payments.updated_at',
                'invoices.company_id',
                'invoices.invoice_number'
            )
            ->get();

        foreach ($payments as $payment) {
            $alreadyExists = DB::table('incomes')
                ->where('payment_id', $payment->payment_id)
                ->exists();

            if (! $alreadyExists) {
                DB::table('incomes')->insert([
                    'company_id' => $payment->company_id,
                    'category_id' => $categoryId,
                    'source_type' => 'INVOICE_PAYMENT',
                    'payment_id' => $payment->payment_id,
                    'invoice_id' => $payment->invoice_id,
                    'title' => 'Payment for Invoice #'.$payment->invoice_number.($payment->notes ? ' - '.$payment->notes : ''),
                    'amount' => $payment->amount,
                    'vat_enabled' => false,
                    'vat_percentage' => null,
                    'vat_amount' => 0.00,
                    'sscl_enabled' => false,
                    'sscl_percentage' => null,
                    'sscl_amount' => 0.00,
                    'total_amount' => $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'reference' => $payment->reference,
                    'income_date' => $payment->payment_date,
                    'created_by' => $payment->created_by,
                    'created_at' => $payment->created_at ?? now(),
                    'updated_at' => $payment->updated_at ?? now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('incomes')
            ->where('source_type', 'INVOICE_PAYMENT')
            ->delete();
    }
};
