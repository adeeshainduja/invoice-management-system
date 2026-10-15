<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        // Convert enum payment_method to string so custom methods can be saved
        Schema::table('payments', function (Blueprint $table) {
            $table->string('payment_method', 50)->change();
        });

        Schema::table('incomes', function (Blueprint $table) {
            $table->string('payment_method', 50)->change();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->string('payment_method', 50)->change();
        });

        // Seed default methods
        $defaults = [
            ['name' => 'Cash', 'code' => 'CASH', 'description' => 'Physical cash payments', 'is_system' => true],
            ['name' => 'Bank Transfer', 'code' => 'BANK_TRANSFER', 'description' => 'Direct bank wire or deposit', 'is_system' => true],
            ['name' => 'Card Payment', 'code' => 'CARD', 'description' => 'Credit / Debit card payments', 'is_system' => true],
            ['name' => 'Cheque', 'code' => 'CHEQUE', 'description' => 'Bank cheque payments', 'is_system' => true],
            ['name' => 'Other', 'code' => 'OTHER', 'description' => 'Other alternative payment channels', 'is_system' => true],
        ];

        foreach ($defaults as $method) {
            DB::table('payment_methods')->insert([
                'company_id' => null,
                'name' => $method['name'],
                'code' => $method['code'],
                'description' => $method['description'],
                'is_active' => true,
                'is_system' => $method['is_system'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
