<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_templates', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->change();
            $table->string('document_type', 50)->default('INVOICE')->change();
            if (! Schema::hasColumn('company_templates', 'is_system')) {
                $table->boolean('is_system')->default(false)->after('is_default');
            }
            if (! Schema::hasColumn('company_templates', 'system_key')) {
                $table->string('system_key', 50)->nullable()->after('is_system');
            }
        });

        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'quotation_template_id')) {
                $table->unsignedBigInteger('quotation_template_id')->nullable()->after('status');
                $table->foreign('quotation_template_id')
                    ->references('id')
                    ->on('company_templates')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('companies', 'invoice_template_id')) {
                $table->unsignedBigInteger('invoice_template_id')->nullable()->after('quotation_template_id');
                $table->foreign('invoice_template_id')
                    ->references('id')
                    ->on('company_templates')
                    ->nullOnDelete();
            }
        });

        // Remove any obsolete library templates
        DB::table('company_templates')
            ->whereNull('company_id')
            ->where(function ($query) {
                $query->whereNull('is_system')
                    ->orWhere('is_system', false);
            })
            ->delete();

        // 1. Standard Template (System Protected)
        $standardConfig = json_encode([
            'primary_color' => '#163B65',
            'secondary_color' => '#EAF2FB',
            'text_color' => '#0F172A',
            'accent_color' => '#1474E8',
        ]);

        $standardTemplate = DB::table('company_templates')
            ->where('system_key', 'STANDARD')
            ->first();

        if (! $standardTemplate) {
            $standardId = DB::table('company_templates')->insertGetId([
                'company_id' => null,
                'document_type' => 'BOTH',
                'template_name' => 'Standard Template',
                'header_text' => 'Standard Commercial Document',
                'footer_text' => 'Thank you for your business.',
                'terms_conditions' => 'Payment terms: Due upon receipt. Standard commercial warranties apply.',
                'show_logo' => true,
                'show_bank_details' => true,
                'show_vat' => false,
                'show_signature' => true,
                'template_config' => $standardConfig,
                'is_default' => false,
                'is_system' => true,
                'system_key' => 'STANDARD',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $standardId = $standardTemplate->id;
            DB::table('company_templates')->where('id', $standardId)->update([
                'document_type' => 'BOTH',
                'template_name' => 'Standard Template',
                'is_system' => true,
                'system_key' => 'STANDARD',
                'template_config' => $standardConfig,
                'updated_at' => now(),
            ]);
        }

        // 2. VAT Registered Company - Tax Template (System Protected)
        $vatTaxConfig = json_encode([
            'primary_color' => '#0F172A',
            'secondary_color' => '#F8FAFC',
            'text_color' => '#0F172A',
            'accent_color' => '#2563EB',
        ]);

        $vatTaxTemplate = DB::table('company_templates')
            ->where('system_key', 'VAT_TAX')
            ->first();

        if (! $vatTaxTemplate) {
            $vatTaxId = DB::table('company_templates')->insertGetId([
                'company_id' => null,
                'document_type' => 'INVOICE',
                'template_name' => 'VAT Registered Company - Tax Template',
                'header_text' => 'TAX INVOICE',
                'footer_text' => 'Thank you for your business with a VAT registered entity.',
                'terms_conditions' => "Payment is due within agreed terms.\nAll tax rates and VAT computations comply with statutory Inland Revenue requirements.",
                'show_logo' => true,
                'show_bank_details' => true,
                'show_vat' => true,
                'show_signature' => true,
                'template_config' => $vatTaxConfig,
                'is_default' => false,
                'is_system' => true,
                'system_key' => 'VAT_TAX',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $vatTaxId = $vatTaxTemplate->id;
            DB::table('company_templates')->where('id', $vatTaxId)->update([
                'document_type' => 'INVOICE',
                'template_name' => 'VAT Registered Company - Tax Template',
                'is_system' => true,
                'system_key' => 'VAT_TAX',
                'template_config' => $vatTaxConfig,
                'updated_at' => now(),
            ]);
        }

        // Link existing companies' default templates if they have custom templates
        $companies = DB::table('companies')->get();
        foreach ($companies as $company) {
            $defaultQ = DB::table('company_templates')
                ->where('company_id', $company->id)
                ->where('document_type', 'QUOTATION')
                ->where('is_default', 1)
                ->first();

            $defaultI = DB::table('company_templates')
                ->where('company_id', $company->id)
                ->where('document_type', 'INVOICE')
                ->where('is_default', 1)
                ->first();

            DB::table('companies')->where('id', $company->id)->update([
                'quotation_template_id' => $defaultQ ? $defaultQ->id : $standardId,
                'invoice_template_id' => $defaultI ? $defaultI->id : $standardId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'invoice_template_id')) {
                $table->dropForeign(['invoice_template_id']);
                $table->dropColumn('invoice_template_id');
            }
            if (Schema::hasColumn('companies', 'quotation_template_id')) {
                $table->dropForeign(['quotation_template_id']);
                $table->dropColumn('quotation_template_id');
            }
        });

        DB::table('company_templates')
            ->where('is_system', true)
            ->delete();

        Schema::table('company_templates', function (Blueprint $table) {
            if (Schema::hasColumn('company_templates', 'system_key')) {
                $table->dropColumn('system_key');
            }
            if (Schema::hasColumn('company_templates', 'is_system')) {
                $table->dropColumn('is_system');
            }
        });
    }
};
