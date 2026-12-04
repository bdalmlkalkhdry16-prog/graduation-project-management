<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Level;
use App\Models\Program;
use App\Models\Specialization;
use Illuminate\Database\Seeder;

/**
 * الهيكل الحقيقي لكلية المجتمع عمران (كلية مستقلة بلا كليات فرعية):
 *
 *  - العلوم الإدارية والمالية : المحاسبة                         (بكالوريوس 4 سنوات أو دبلوم 3 سنوات)
 *  - الحاسوب وتقنية المعلومات : تقنية المعلومات، الجرافيكس       (بكالوريوس 4 سنوات أو دبلوم 3 سنوات)
 *  - العلوم الصحية           : الصيدلة، التمريض، القبالة والتوليد (دبلوم فقط)
 *
 * يُنشئ الأقسام والتخصصات والبرامج والمستويات فقط (بلا مقررات ولا طلاب).
 * آمن لإعادة التشغيل (firstOrCreate/updateOrCreate) ولا يحذف شيئًا.
 *   php artisan db:seed --class=OmranStructureSeeder
 */
class OmranStructureSeeder extends Seeder
{
    /** [code, اسم القسم, [[code, الاسم العربي, الإنجليزي, بكالوريوس؟, دبلوم؟], ...]] */
    public const STRUCTURE = [
        ['DAD', 'قسم العلوم الإدارية والمالية', 'Administrative and Financial Sciences', [
            ['ACC', 'المحاسبة', 'Accounting', true, true],
        ]],
        ['DIT', 'قسم الحاسوب وتقنية المعلومات', 'Computer and Information Technology', [
            ['ITE', 'تقنية المعلومات', 'Information Technology', true, true],
            ['GRA', 'الجرافيكس', 'Graphics', true, true],
        ]],
        ['DHL', 'قسم العلوم الصحية', 'Health Sciences', [
            ['PHA', 'الصيدلة', 'Pharmacy', false, true],
            ['NUR', 'التمريض', 'Nursing', false, true],
            ['MID', 'القبالة والتوليد', 'Midwifery and Obstetrics', false, true],
        ]],
    ];

    public function run(): void
    {
        foreach (self::STRUCTURE as [$dcode, $dname, $dname_en, $specs]) {
            $department = Department::firstOrCreate(
                ['code' => $dcode],
                ['name_ar' => $dname, 'name_en' => $dname_en, 'is_active' => true]
            );

            foreach ($specs as [$code, $name, $name_en, $bachelor, $diploma]) {
                $specialization = Specialization::updateOrCreate(
                    ['code' => $code],
                    [
                        'department_id' => $department->id, 'name_ar' => $name, 'name_en' => $name_en,
                        'allows_bachelor' => $bachelor, 'allows_diploma' => $diploma,
                        'duration_years' => $bachelor ? Program::YEARS['bachelor'] : Program::YEARS['diploma'],
                        'is_active' => true,
                    ]
                );

                foreach ($specialization->allowedLevels() as $type) {
                    $program = Program::firstOrCreate(['specialization_id' => $specialization->id, 'level' => $type]);
                    foreach (range(1, Program::YEARS[$type]) as $n) {
                        Level::firstOrCreate(['program_id' => $program->id, 'level_number' => $n], ['name' => 'المستوى '.$n]);
                    }
                }
            }
        }
    }
}
