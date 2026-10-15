<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class IncomeSyncService
{
    /**
     * Get or create the system 'Invoice Payment' category.
     */
    public static function getInvoicePaymentCategoryId(): int
    {
        $category = DB::table('income_categories')
            ->where('name', 'Invoice Payment')
            ->first();

        if ($category) {
            return (int) $category->id;
        }

        return (int) DB::table('income_categories')->insertGetId([
            'name' => 'Invoice Payment',
            'is_system' => true,
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Record or update income from an invoice payment.
     */
    public static function syncInvoicePayment(
        int $paymentId,
        int $invoiceId,
        int $companyId,
        string $invoiceNumber,
        string $amount,
        string $paymentDate,
        string $paymentMethod,
        ?string $reference = null,
        ?string $notes = null,
        ?int $userId = null
    ): void {
        $categoryId = self::getInvoicePaymentCategoryId();
        $userId = $userId ?? auth()->id() ?? 1;

        $title = 'Payment for Invoice #'.$invoiceNumber.($notes ? ' - '.$notes : '');

        DB::table('incomes')->updateOrInsert(
            ['payment_id' => $paymentId],
            [
                'company_id' => $companyId,
                'category_id' => $categoryId,
                'source_type' => 'INVOICE_PAYMENT',
                'invoice_id' => $invoiceId,
                'title' => $title,
                'amount' => $amount,
                'vat_enabled' => false,
                'vat_percentage' => null,
                'vat_amount' => 0.00,
                'sscl_enabled' => false,
                'sscl_percentage' => null,
                'sscl_amount' => 0.00,
                'total_amount' => $amount,
                'payment_method' => $paymentMethod,
                'reference' => $reference,
                'income_date' => $paymentDate,
                'created_by' => $userId,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /**
     * Remove the income record if a payment is removed.
     */
    public static function removeInvoicePayment(int $paymentId): void
    {
        DB::table('incomes')->where('payment_id', $paymentId)->delete();
    }
}
