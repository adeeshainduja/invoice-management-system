<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FinanceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $incomeCategories = [
            ['name' => 'Invoice Payment', 'is_system' => true, 'status' => 'ACTIVE'],
            ['name' => 'Owner Contribution', 'is_system' => false, 'status' => 'ACTIVE'],
            ['name' => 'Project Commission', 'is_system' => false, 'status' => 'ACTIVE'],
            ['name' => 'Interest Income', 'is_system' => false, 'status' => 'ACTIVE'],
            ['name' => 'Consulting & Service Fee', 'is_system' => false, 'status' => 'ACTIVE'],
            ['name' => 'Other Income', 'is_system' => false, 'status' => 'ACTIVE'],
        ];

        foreach ($incomeCategories as $category) {
            DB::table('income_categories')->updateOrInsert(
                ['name' => $category['name'], 'company_id' => null],
                [
                    'is_system' => $category['is_system'],
                    'status' => $category['status'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $expenseCategories = [
            ['name' => 'Office Rent', 'description' => 'Office building and workspace rent payments', 'status' => 'ACTIVE'],
            ['name' => 'Salaries & Wages', 'description' => 'Employee salaries, contractor wages, and allowances', 'status' => 'ACTIVE'],
            ['name' => 'Utilities (Electricity, Water, Internet)', 'description' => 'Power, water, telephone, broadband bills', 'status' => 'ACTIVE'],
            ['name' => 'Office Stationery & Supplies', 'description' => 'Paper, pens, printing supplies, pantry items', 'status' => 'ACTIVE'],
            ['name' => 'Hardware & Equipment', 'description' => 'Laptops, monitors, server equipment, office machinery', 'status' => 'ACTIVE'],
            ['name' => 'Travel, Transport & Fuel', 'description' => 'Vehicle fuel, transport fares, business trips', 'status' => 'ACTIVE'],
            ['name' => 'Advertising & Marketing', 'description' => 'Digital ads, flyers, branding, promotion costs', 'status' => 'ACTIVE'],
            ['name' => 'Professional, Legal & Audit Fees', 'description' => 'Accounting, auditing, legal advice fees', 'status' => 'ACTIVE'],
            ['name' => 'Bank Charges & Interest', 'description' => 'Bank account fees, transfer charges, credit card interest', 'status' => 'ACTIVE'],
            ['name' => 'Repairs & Maintenance', 'description' => 'Office repairs, AC servicing, equipment maintenance', 'status' => 'ACTIVE'],
            ['name' => 'Food & Refreshments', 'description' => 'Staff tea, client meals, meetings refreshments', 'status' => 'ACTIVE'],
            ['name' => 'Miscellaneous Expense', 'description' => 'Other minor operational costs', 'status' => 'ACTIVE'],
        ];

        foreach ($expenseCategories as $category) {
            DB::table('expense_categories')->updateOrInsert(
                ['name' => $category['name'], 'company_id' => null],
                [
                    'description' => $category['description'],
                    'status' => $category['status'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
