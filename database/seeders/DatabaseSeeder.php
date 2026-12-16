<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * البيانات الأساسية المنظمة لكلية المجتمع عمران (بلا بيانات تجريبية):
 * الأدوار والصلاحيات ← مدير النظام ← السنة والفصول ← الأقسام والتخصصات والبرامج والمستويات.
 * للعرض التجريبي فقط شغّل يدويًا: php artisan db:seed --class=DemoDataSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            AdminUserSeeder::class,
            LegacyUserRolesDataSeeder::class, // يربط المدير بدوره
            AcademicYearSeeder::class,
            OmranStructureSeeder::class,
            AcademicStructureSeeder::class,   // الفصول الدراسية للسنة النشطة
        ]);
    }
}
