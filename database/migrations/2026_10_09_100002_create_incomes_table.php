<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('income_categories')->restrictOnDelete();
            $table->string('source_type', 30)->default('DIRECT_INCOME'); // DIRECT_INCOME or INVOICE_PAYMENT
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->text('title'); // comment / description
            $table->decimal('amount', 15, 2);
            $table->boolean('vat_enabled')->default(false);
            $table->decimal('vat_percentage', 5, 2)->nullable();
            $table->decimal('vat_amount', 15, 2)->default(0.00);
            $table->boolean('sscl_enabled')->default(false);
            $table->decimal('sscl_percentage', 5, 2)->nullable();
            $table->decimal('sscl_amount', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2);
            $table->enum('payment_method', [
                'CASH',
                'BANK_TRANSFER',
                'CARD',
                'CHEQUE',
                'OTHER',
            ])->default('CASH');
            $table->string('reference', 255)->nullable();
            $table->date('income_date');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
