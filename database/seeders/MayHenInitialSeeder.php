<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class MayHenInitialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Initial Plans (4 gói chuẩn mới: Free 0đ (1 thiệp/3 tháng) → Premium 0đ (3 thiệp/3 tháng) → Plus 99k (10 thiệp/6 tháng) → Pro 199k (30 thiệp/1 năm))
        $plans = [
            ['slug' => 'free', 'name' => 'Trải Nghiệm (Free)', 'price' => 0, 'duration_days' => 90, 'max_invitations' => 1],
            ['slug' => 'premium', 'name' => 'Thành Viên (Premium)', 'price' => 0, 'duration_days' => 90, 'max_invitations' => 3],
            ['slug' => 'plus', 'name' => 'Hạnh Phúc (Plus)', 'price' => 99000, 'duration_days' => 180, 'max_invitations' => 10],
            ['slug' => 'pro', 'name' => 'Trọn Vẹn (Wedding Pro)', 'price' => 199000, 'duration_days' => 365, 'max_invitations' => 30],
        ];

        foreach ($plans as $planData) {
            $planData['features'] = Plan::DEFAULT_FEATURES[$planData['slug']];
            $planData['is_active'] = true;
            Plan::updateOrCreate(['slug' => $planData['slug']], $planData);
        }

        $this->call(InvitationTemplateSeeder::class);
    }
}
