<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Level;
use App\Models\Program;
use App\Models\Section;
use App\Models\Specialization;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Phase 3 — Academic Structure.
 *
 * يُنشئ الفصول الدراسية للسنة النشطة، والبرامج/المستويات لأي تخصص ينقصه ذلك
 * (بكالوريوس 4 مستويات / دبلوم 3 حسب ما يسمح به التخصص)، ويربط ملفات
 * الطلاب القديمة ببرامجها. الهيكل الحقيقي للكلية في OmranStructureSeeder.
 *
 * Idempotent بالكامل (updateOrCreate / firstOrCreate).
 */
class AcademicStructureSeeder extends Seeder
{
    public function run(): void
    {
        $activeYear = AcademicYear::getActive();

        if (! $activeYear) {
            $this->command?->warn('لا توجد سنة أكاديمية نشطة — شغّل AcademicYearSeeder أولاً.');
            return;
        }

        $firstTerm = AcademicTerm::firstOrCreate([
            'academic_year_id' => $activeYear->id,
            'semester' => 'first',
        ]);

        AcademicTerm::firstOrCreate([
            'academic_year_id' => $activeYear->id,
            'semester' => 'second',
        ]);

        // البرامج والمستويات: لكل تخصص برامجه المسموحة (بكالوريوس 4 / دبلوم 3).
        // لا مقررات تجريبية هنا؛ المقررات الحقيقية تُضاف من إدارة الهيكل الأكاديمي.
        Specialization::all()->each(function (Specialization $specialization) {
            foreach ($specialization->allowedLevels() ?: ['bachelor'] as $type) {
                $program = Program::firstOrCreate(['specialization_id' => $specialization->id, 'level' => $type]);

                foreach (range(1, Program::YEARS[$type]) as $levelNumber) {
                    Level::firstOrCreate(
                        ['program_id' => $program->id, 'level_number' => $levelNumber],
                        ['name' => "المستوى {$levelNumber}"]
                    );
                }
            }
        });

        // ربط أي StudentProfile موجود مسبقًا (من Phase 2) ببرنامجه
        // المطابق حسب specialization_id — فقط عندما يوجد برنامج واحد
        // بلا لبس لهذا التخصص. إصلاح معماري بعد مراجعة Phase 3: بعد
        // السماح بأكثر من برنامج لنفس التخصص (دبلوم + بكالوريوس)،
        // اختيار ->first() القديم كان يمكن أن يربط الطالب ببرنامج خاطئ
        // بصمت. الآن: تخصص بلا لبس → ربط تلقائي، تخصص بأكثر من برنامج
        // → يُترَك program_id فارغًا لتحديد يدوي (لا تخمين)، تمامًا
        // كما current_level_id يبقى فارغًا لنفس السبب.
        StudentProfile::whereNull('program_id')
            ->whereNotNull('specialization_id')
            ->get()
            ->each(function (StudentProfile $profile) {
                $matchingPrograms = Program::where('specialization_id', $profile->specialization_id)->get();

                if ($matchingPrograms->count() === 1) {
                    $profile->update(['program_id' => $matchingPrograms->first()->id]);
                }
                // أكثر من برنامج لنفس التخصص → لا تخمين، يبقى program_id فارغًا.
            });
    }
}
