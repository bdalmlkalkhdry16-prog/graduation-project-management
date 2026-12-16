<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * حساب مدير النظام الوحيد في البيانات الأساسية.
 * يُنشأ إن لم يوجد فقط (firstOrCreate): لا يغيّر بريد المدير ولا كلمة مروره إن كان موجودًا.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@graduation.com'],
            [
                'name' => 'مدير النظام',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'employee_id' => 'ADMIN001',
                'phone' => '0500000001',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
