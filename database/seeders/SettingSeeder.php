<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the default system settings.
     */
    public function run(): void
    {
        $adminId = User::query()
            ->where('email', 'superadmin@example.com')
            ->value('id');

        $settings = [
            'app_name' => 'Daily Expense Management',
            'currency_symbol' => '₹',
            'currency_code' => 'INR',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'updated_by' => $adminId,
                ],
            );
        }
    }
}
