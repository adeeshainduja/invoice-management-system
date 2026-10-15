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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->text('title'); // expense comment / description
            $table->decimal('net_amount', 15, 2);
            $table->boolean('vat_enabled')->default(false);
            $table->decimal('vat_percentage', 5, 2)->nullable();
            $table->decimal('vat_amount', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2);
            $table->enum('payment_method', [
                'CASH',
                'BANK_TRANSFER',
                'CARD',
                'CHEQUE',
                'OTHER',
            ])->default('CASH');
            $table->string('reference', 255)->nullable();
            $table->string('receipt_path', 500)->nullable();
            $table->date('expense_date');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
