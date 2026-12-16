<?php

namespace Database\Seeders;

use App\Enums\CategoryStatus;
use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    /**
     * Seed the default expense categories.
     */
    public function run(): void
    {
        foreach ($this->categories() as $name => $description) {
            ExpenseCategory::query()->firstOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'status' => CategoryStatus::Active,
                ],
            );
        }
    }

    /**
     * @return array<string, string>
     */
    private function categories(): array
    {
        return [
            'Food' => 'Meals, groceries, and daily food expenses.',
            'Electricity' => 'Electricity bills and related charges.',
            'Water' => 'Water supply bills and related charges.',
            'Internet' => 'Internet and broadband charges.',
            'Transport' => 'Fuel, fares, and other travel costs.',
            'Shopping' => 'Household and personal shopping.',
            'Medical' => 'Medicines, consultations, and health expenses.',
            'Maintenance' => 'Repairs and upkeep.',
            'Office Expenses' => 'Stationery, supplies, and office costs.',
            'Other' => 'Expenses that do not fit another category.',
        ];
    }
}
