<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\College;
use App\Models\Course;
use App\Models\Department;
use App\Models\Exam;
use App\Models\FacultyProfile;
use App\Models\FeeSchedule;
use App\Models\Level;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Section;
use App\Models\Specialization;
use App\Models\StudentProfile;
use App\Models\StudentServiceRequest;
use App\Models\StudyPlan;
use App\Models\User;
use App\Models\UserRole;
use App\Services\EnrollmentService;
use App\Services\ExamResultWorkflow;
use App\Services\FeeService;
use App\Services\GradeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * بيانات تجريبية كاملة للعرض والتسليم — تُشغَّل يدويًا فقط:
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * - لا يعمل في بيئة الإنتاج، ولا يحذف أو يعدّل أي بيانات موجودة (إضافة فقط).
 * - إعادة تشغيله لا تكرر البيانات (يتوقف إن وُجدت حسابات العرض).
 * - كل حسابات العرض بريدها @demo.omran.edu وكلمة مرورها: password
 * - يستخدم خدمات النظام الفعلية (التسجيل، الرصد، دورة النتائج، الرسوم) لا إدخالًا مباشرًا.
 */
class DemoDataSeeder extends Seeder
{
    public const DOMAIN = 'demo.omran.edu';

    private const FIRST = ['محمد', 'أحمد', 'علي', 'عبدالله', 'خالد', 'يوسف', 'إبراهيم', 'عمر', 'سالم', 'ناصر', 'فاطمة', 'عائشة', 'مريم', 'سارة', 'هدى', 'أسماء', 'نور', 'ليلى', 'رنا', 'سعاد'];
    private const LAST = ['الحداد', 'العمراني', 'الشرعبي', 'المقطري', 'الصنعاني', 'الحميري', 'القاضي', 'العولقي', 'البيضاني', 'الذماري', 'الوصابي', 'المخلافي'];

    /** [code, اسم التخصص, القسم, نوع البرنامج, السنوات, [مقررات المستوى 1], [مقررات المستوى 2]] */
    private const SPECS = [
        ['PHA', 'الصيدلة', 'health', 'diploma', 2,
            ['مبادئ علم الصيدلة', 'الكيمياء الصيدلانية', 'علم التشريح', 'المصطلحات الطبية'],
            ['علم الأدوية', 'الصيدلة العملية', 'تحضير الأدوية', 'الصيدلة السريرية']],
        ['NUR', 'التمريض', 'health', 'diploma', 2,
            ['أساسيات التمريض', 'التشريح ووظائف الأعضاء', 'علم الأحياء الدقيقة', 'التغذية العلاجية'],
            ['تمريض الباطنة والجراحة', 'تمريض الأطفال', 'الإسعافات الأولية', 'مهارات التمريض السريرية']],
        ['MID', 'القبالة', 'health', 'diploma', 2,
            ['أساسيات القبالة', 'تشريح الجهاز التناسلي', 'علم وظائف الأعضاء', 'الصحة الإنجابية'],
            ['رعاية الحمل', 'التوليد الطبيعي', 'رعاية حديثي الولادة', 'التثقيف الصحي']],
        ['ITE', 'تقنية المعلومات', 'tech', 'bachelor', 4,
            ['مقدمة في تقنية المعلومات', 'أساسيات البرمجة', 'الرياضيات المتقطعة', 'مهارات التواصل'],
            ['هياكل البيانات', 'قواعد البيانات', 'شبكات الحاسوب', 'تحليل وتصميم النظم']],
        ['CSC', 'الحاسوب', 'tech', 'bachelor', 4,
            ['مدخل إلى علوم الحاسوب', 'البرمجة بلغة C++', 'التفاضل والتكامل', 'الدوائر المنطقية'],
            ['البرمجة الكائنية', 'تنظيم الحاسوب', 'الخوارزميات', 'نظم التشغيل']],
        ['GRA', 'الجرافكس', 'tech', 'bachelor', 4,
            ['مبادئ التصميم', 'الرسم الفني', 'برامج التصميم الرقمي', 'نظرية الألوان'],
            ['التصميم الإعلاني', 'الطباعة والإخراج', 'التصوير الرقمي', 'تصميم الهوية البصرية']],
        ['ACC', 'المحاسبة', 'admin', 'bachelor', 4,
            ['مبادئ المحاسبة', 'مبادئ الاقتصاد', 'الرياضيات المالية', 'مبادئ الإدارة'],
            ['المحاسبة المتوسطة', 'محاسبة التكاليف', 'القانون التجاري', 'الإحصاء التطبيقي']],
    ];

    private const DEPARTMENTS = [
        'health' => ['DHL', 'قسم العلوم الصحية', 'USD', 400],
        'tech' => ['DIT', 'قسم الحاسوب وتقنية المعلومات', 'YER', 300000],
        'admin' => ['DAD', 'قسم العلوم الإدارية والمالية', 'YER', 250000],
    ];

    private const STAFF = [
        ['staff', 'موظف شؤون الطلاب', 'staff'],
        ['student_affairs', 'مسؤول التسجيل', 'staff'],
        ['academic_affairs', 'مسؤول الشؤون الأكاديمية', 'staff'],
        ['control', 'مسؤول الكنترول', 'staff'],
        ['accountant', 'المحاسب', 'staff'],
        ['eservices_officer', 'موظف البوابة الإلكترونية', 'staff'],
        ['media', 'مسؤول الإعلام', 'staff'],
    ];

    private int $seq = 0;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('بيانات العرض لا تُنشأ في بيئة الإنتاج.');

            return;
        }
        if (User::where('email', 'like', '%@'.self::DOMAIN)->exists()) {
            $this->command?->warn('بيانات العرض موجودة مسبقًا — لم يُضف شيء.');

            return;
        }

        mt_srand(2026);
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::where('role', 'admin')->first()
            ?? $this->makeUser('demo.admin', 'مدير النظام (عرض)', 'admin', ['admin']);

        $staff = $this->makeStaff();
        $college = College::firstOrCreate(['code' => 'OMRAN'], ['name_ar' => 'كلية المجتمع عمران', 'name_en' => 'Omran Community College', 'is_active' => true]);
        [$yPast, $yNow] = $this->makeYears();
        $terms = $this->makeTerms($yPast, $yNow);

        $rooms = collect([['قاعة 1', 'classroom'], ['قاعة 2', 'classroom'], ['قاعة 3', 'classroom'], ['معمل الحاسوب', 'lab'], ['معمل العلوم الصحية', 'lab']])
            ->map(fn ($r) => Room::firstOrCreate(['name' => $r[0]], ['building' => 'المبنى الرئيسي', 'capacity' => 40, 'type' => $r[1], 'status' => 'available']))->values();

        $cohortA = [];
        $cohortB = [];
        $slot = 0;
        foreach (self::SPECS as $i => [$code, $name, $deptKey, $level, $years, $l1, $l2]) {
            $spec = $this->makeSpecialization($college, $code, $name, $deptKey, $years);
            $program = Program::firstOrCreate(['specialization_id' => $spec->id, 'level' => $level], ['total_credit_hours' => $level === 'diploma' ? 24 : null]);
            $levels = collect(range(1, $years))->mapWithKeys(fn ($n) => [$n => Level::firstOrCreate(['program_id' => $program->id, 'level_number' => $n], ['name' => 'المستوى '.$n])]);

            $c1 = $this->makeCourses($spec, $code, 1, $l1, $levels[1]);
            $c2 = $this->makeCourses($spec, $code, 2, $l2, $levels[2]);

            $faculty = $this->makeFaculty($spec, $i);
            $studentsA = $this->makeStudents($spec, $program, $levels[1], 4, 2025, $i, 'A'); // يبدأون بالمستوى 1 ثم يُرقَّون بعد نتائج 2025-2026
            $studentsB = $this->makeStudents($spec, $program, $levels[1], 4, 2026, $i, 'B');
            $cohortA = array_merge($cohortA, $studentsA);
            $cohortB = array_merge($cohortB, $studentsB);

            // 2025-2026: المستوى الأول كاملًا للدفعة (أ) ← نتائج منشورة
            foreach ([[$terms['past1'], [$c1[0], $c1[1]]], [$terms['past2'], [$c1[2], $c1[3]]]] as [$term, $courses]) {
                foreach ($courses as $course) {
                    $section = $this->makeSection($course, $term, $faculty);
                    $this->enrollAll($studentsA, $section);
                    $this->gradeAndPublish($section, $faculty->user, $staff['control'], $studentsA, 'publish');
                }
            }

            // ترقية الدفعة (أ) إلى المستوى الثاني بعد إتمام المستوى الأول
            foreach ($studentsA as $s) {
                $s->update(['current_level_id' => $levels[2]->id, 'level' => 2]);
            }

            // 2026-2027 (الفصل الأول الحالي)
            foreach ([$c1[0], $c1[1]] as $course) {
                $section = $this->makeSection($course, $terms['now1'], $faculty);
                $this->enrollAll($studentsB, $section);
                $this->schedule($section, $rooms, $slot++);
                $this->gradeAndPublish($section, $faculty->user, $staff['control'], $studentsB, ['publish', 'approve', 'submit', 'draft'][$i % 4], midtermOnly: true);
            }
            foreach ([$c2[0], $c2[1]] as $course) {
                $section = $this->makeSection($course, $terms['now1'], $faculty);
                $this->enrollAll($studentsA, $section);
                $this->schedule($section, $rooms, $slot++);
                $this->gradeAndPublish($section, $faculty->user, $staff['control'], $studentsA, ['approve', 'publish', 'draft', 'submit'][$i % 4], midtermOnly: true);
            }
        }

        $this->makeFees($yPast, $yNow);
        $this->makeFinance($yPast, $yNow, $admin, $staff['accountant'], $cohortA, $cohortB);
        $this->makeRequestsAndNews($cohortA, $cohortB, $staff);
        $this->printAccounts();
    }

    // ---------- المستخدمون ----------

    private function makeUser(string $local, string $name, string $legacy, array $roles, array $extra = []): User
    {
        $user = User::create(array_merge([
            'name' => $name, 'email' => $local.'@'.self::DOMAIN, 'password' => Hash::make('password'),
            'role' => $legacy, 'is_active' => true,
        ], $extra));
        foreach ($roles as $slug) {
            if ($role = Role::where('slug', $slug)->first()) {
                UserRole::firstOrCreate(['user_id' => $user->id, 'role_id' => $role->id], ['assigned_at' => now()]);
            }
        }

        return $user;
    }

    private function makeStaff(): array
    {
        $out = [];
        foreach (self::STAFF as $n => [$slug, $name, $legacy]) {
            $out[$slug] = $this->makeUser('demo.'.$slug, $name, $legacy, [$slug], ['employee_id' => 'EMP-D'.($n + 1)]);
        }

        return $out;
    }

    private function name(int $i): string
    {
        return self::FIRST[$i % count(self::FIRST)].' '.self::FIRST[($i * 7 + 3) % count(self::FIRST)].' '.self::LAST[($i * 5 + 1) % count(self::LAST)];
    }

    private function makeFaculty(Specialization $spec, int $i): FacultyProfile
    {
        $user = $this->makeUser('demo.faculty'.($i + 1), 'د. '.$this->name(100 + $i), 'supervisor', ['faculty'], ['employee_id' => 'FAC-D'.($i + 1)]);

        return FacultyProfile::create(['user_id' => $user->id, 'specialization_id' => $spec->id, 'academic_rank' => ['أستاذ مساعد', 'أستاذ مشارك', 'محاضر'][$i % 3], 'hiring_year' => 2015 + $i]);
    }

    private function makeStudents(Specialization $spec, Program $program, Level $level, int $count, int $admissionYear, int $specIndex, string $cohort): array
    {
        $out = [];
        for ($k = 0; $k < $count; $k++) {
            $number = $admissionYear.sprintf('%d%02d', $specIndex + 1, $k + 1);
            $user = $this->makeUser('s'.$number, $this->name(++$this->seq + $specIndex * 3), 'student', ['student'], ['student_id' => $number]);
            $profile = StudentProfile::create([
                'user_id' => $user->id, 'number_student' => $number, 'specialization_id' => $spec->id,
                'program_id' => $program->id, 'current_level_id' => $level->id, 'program_level' => $program->level,
                'level' => $level->level_number, 'admission_year' => $admissionYear, 'academic_status' => 'active',
            ]);
            $out[] = $profile;
        }

        return $out;
    }

    // ---------- الهيكل الأكاديمي ----------

    private function makeSpecialization(College $college, string $code, string $name, string $deptKey, int $years): Specialization
    {
        [$dcode, $dname] = self::DEPARTMENTS[$deptKey];
        $dept = Department::firstOrCreate(['code' => $dcode], ['college_id' => $college->id, 'name_ar' => $dname, 'is_active' => true]);

        return Specialization::firstOrCreate(['code' => $code], ['department_id' => $dept->id, 'name_ar' => $name, 'duration_years' => $years, 'is_active' => true]);
    }

    private function makeCourses(Specialization $spec, string $code, int $level, array $names, Level $levelModel): array
    {
        return collect($names)->map(function ($n, $k) use ($spec, $code, $level, $levelModel) {
            $course = Course::firstOrCreate(['code' => $code.$level.'0'.($k + 1)], ['specialization_id' => $spec->id, 'name_ar' => $n, 'credit_hours' => $k % 2 === 0 ? 3 : 2]);
            StudyPlan::firstOrCreate(['level_id' => $levelModel->id, 'course_id' => $course->id], ['is_mandatory' => true]);

            return $course;
        })->all();
    }

    private function makeYears(): array
    {
        $year = function (string $name, int $y, string $start, string $end) {
            return AcademicYear::where('year', $y)->orWhere('name', $name)->first()
                ?? AcademicYear::create(['name' => $name, 'year' => $y, 'start_date' => $start, 'end_date' => $end]);
        };
        $past = $year('2025-2026', 2026, '2025-09-15', '2026-07-15');
        $now = $year('2026-2027', 2027, '2026-09-15', '2027-07-15');
        if (! AcademicYear::getActive()) {
            $now->update(['is_active' => true]);
        }

        return [$past, $now];
    }

    private function makeTerms(AcademicYear $past, AcademicYear $now): array
    {
        $t = fn ($y, $s, $a, $b) => AcademicTerm::firstOrCreate(['academic_year_id' => $y->id, 'semester' => $s], ['start_date' => $a, 'end_date' => $b]);

        return [
            'past1' => $t($past, 'first', '2025-09-15', '2026-01-20'),
            'past2' => $t($past, 'second', '2026-02-10', '2026-06-20'),
            'now1' => $t($now, 'first', '2026-09-15', '2027-01-20'),
        ];
    }

    private function makeSection(Course $course, AcademicTerm $term, FacultyProfile $faculty): Section
    {
        return Section::firstOrCreate(['course_id' => $course->id, 'academic_term_id' => $term->id, 'code' => 'أ'], ['faculty_profile_id' => $faculty->id, 'capacity' => 40]);
    }

    private function schedule(Section $section, $rooms, int $slot): void
    {
        $days = ['sat', 'sun', 'mon', 'tue', 'wed'];
        $times = [['08:00', '09:30'], ['09:45', '11:15'], ['11:30', '13:00']];
        Schedule::create([
            'section_id' => $section->id, 'room_id' => $rooms[$slot % $rooms->count()]->id,
            'day_of_week' => $days[intdiv($slot, $rooms->count()) % 5], 'start_time' => $times[intdiv($slot, $rooms->count() * 5) % 3][0],
            'end_time' => $times[intdiv($slot, $rooms->count() * 5) % 3][1],
        ]);
    }

    // ---------- التسجيل والدرجات ----------

    private function enrollAll(array $students, Section $section): void
    {
        $svc = app(EnrollmentService::class);
        foreach ($students as $s) {
            $svc->enroll($s, $section);
        }
    }

    /** يرصد اختبارين (نصفي 40 + نهائي 60) ويقدّم دورة النتائج حتى الحالة المطلوبة. */
    private function gradeAndPublish(Section $section, User $faculty, User $control, array $students, string $until, bool $midtermOnly = false): void
    {
        $grades = app(GradeService::class);
        $flow = app(ExamResultWorkflow::class);
        $enrollments = $section->enrollments()->get()->keyBy('student_profile_id');

        $types = $midtermOnly ? [['اختبار نصفي', 'midterm', 40]] : [['اختبار نصفي', 'midterm', 40], ['اختبار نهائي', 'final', 60]];
        foreach ($types as [$label, $type, $weight]) {
            $exam = Exam::create([
                'section_id' => $section->id, 'name' => $label, 'type' => $type, 'weight' => $weight, 'max_score' => 100,
                'duration_minutes' => 90, 'exam_date' => $type === 'midterm' ? now()->subMonths($midtermOnly ? 1 : 8)->toDateString() : now()->subMonths(6)->toDateString(),
                'created_by' => $faculty->id,
            ]);

            $scores = [];
            foreach ($students as $idx => $s) {
                $ability = $idx === 3 ? 38 : 62 + (($idx * 9 + $section->id * 3) % 30);
                $scores[$enrollments[$s->id]->id] = max(0, min(100, $ability + mt_rand(-8, 8)));
            }
            $grades->saveScores($exam, $scores, $faculty);

            if ($until === 'draft') {
                continue;
            }
            $flow->submit($exam, $faculty);
            if ($until === 'submit') {
                continue;
            }
            $flow->approve($exam, $control);
            if ($until === 'approve') {
                continue;
            }
            $flow->publish($exam, $control);
        }

        if ($midtermOnly) {
            // الاختبار النهائي للفصل الحالي لم يُجرَ بعد: بلا درجات
            Exam::create(['section_id' => $section->id, 'name' => 'اختبار نهائي', 'type' => 'final', 'weight' => 60, 'max_score' => 100,
                'duration_minutes' => 120, 'exam_date' => now()->addMonths(2)->toDateString(), 'created_by' => $faculty->id]);
        }
    }

    // ---------- المالية والخدمات والإعلانات ----------

    private function makeFees(AcademicYear $past, AcademicYear $now): void
    {
        foreach (self::DEPARTMENTS as [$code, , $currency, $amount]) {
            $dept = Department::where('code', $code)->firstOrFail();
            foreach ([$past, $now] as $y) {
                FeeSchedule::firstOrCreate(['department_id' => $dept->id, 'academic_year_id' => $y->id], ['amount' => $amount, 'currency' => $currency]);
            }
        }
    }

    private function makeFinance(AcademicYear $past, AcademicYear $now, User $admin, User $accountant, array $cohortA, array $cohortB): void
    {
        $fees = app(FeeService::class);

        $feesFor = function (AcademicYear $year, array $students) use ($fees, $accountant) {
            return collect($students)->map(fn ($s) => $fees->generateFor($s, $year, $accountant));
        };
        $pay = fn ($fee, $ratio, $when) => $fees->recordPayment($fee, round($fee->amount * $ratio, 2), $when, 'دفعة عرض تجريبي', $accountant);

        foreach ($feesFor($past, $cohortA)->values() as $i => $fee) {
            // طالب واحد من كل أربعة لم يسدّد رسوم 2025-2026 ← تُحجب نتائجه (مثال على حجب النتائج)
            if ($i % 4 !== 2) {
                $pay($fee, 1, '2025-10-01');
            }
        }
        foreach ($feesFor($now, array_merge($cohortA, $cohortB))->values() as $i => $fee) {
            match ($i % 4) {
                0 => $pay($fee, 1, '2026-09-20'),
                1 => $pay($fee, 0.5, '2026-09-25'),
                3 => $pay($fee, 1, '2026-10-05'),
                default => null,
            };
        }

        // خصم تجريبي واحد (يحتاج صلاحية المدير)
        $first = \App\Models\StudentFee::where('academic_year_id', $now->id)->orderBy('id')->first();
        if ($first && $first->payments()->doesntExist()) {
            $fees->addDiscount($first, 'percent', 25, 'تفوّق دراسي — خصم تجريبي', $admin);
        }
    }

    private function makeRequestsAndNews(array $cohortA, array $cohortB, array $staff): void
    {
        $make = fn ($profile, $type, $status, $desc = null, $handler = null) => StudentServiceRequest::create([
            'student_profile_id' => $profile->id, 'type' => $type, 'status' => $status, 'description' => $desc, 'handled_by' => $handler?->id,
        ]);
        $officer = $staff['eservices_officer'];
        $make($cohortB[0], StudentServiceRequest::TYPE_ENROLLMENT_CERTIFICATE, StudentServiceRequest::STATUS_PENDING, 'لتقديمها لجهة العمل');
        $make($cohortB[1], StudentServiceRequest::TYPE_ENROLLMENT_CERTIFICATE, StudentServiceRequest::STATUS_IN_PROGRESS, 'لإجراءات التأشيرة', $officer);
        $make($cohortA[0], StudentServiceRequest::TYPE_ENROLLMENT_CERTIFICATE, StudentServiceRequest::STATUS_COMPLETED, 'طلب سابق', $officer);
        $make($cohortA[1], StudentServiceRequest::TYPE_RE_ENROLLMENT, StudentServiceRequest::STATUS_PENDING, 'العودة بعد انقطاع');

        $media = $staff['media'];
        foreach ([
            ['بدء الفصل الدراسي الأول 2026-2027', 'يبدأ الفصل الدراسي الأول بحمد الله. نتمنى للجميع عامًا دراسيًا موفقًا. تتوفر الجداول من صفحة «جدولي».', 'all'],
            ['موعد الاختبارات النصفية', 'تُقام الاختبارات النصفية خلال الأسبوعين القادمين. يرجى مراجعة جداول الاختبارات.', 'student'],
            ['اجتماع أعضاء هيئة التدريس', 'يُعقد اجتماع دوري لأعضاء هيئة التدريس لمناقشة سير العملية الأكاديمية ورصد الدرجات.', 'faculty'],
            ['تذكير: إغلاق رصد الدرجات', 'يرجى من الموظفين المختصين مراجعة النتائج المرسلة واعتمادها قبل نهاية الأسبوع.', 'staff'],
        ] as [$title, $body, $aud]) {
            Announcement::create(['title' => $title, 'body' => $body, 'audience' => $aud, 'is_published' => true, 'created_by' => $media->id]);
        }
    }

    private function printAccounts(): void
    {
        if (! $this->command) {
            return;
        }
        $this->command->info('تم إنشاء بيانات العرض. كلمة المرور لكل الحسابات: password');
        $this->command->table(['الدور', 'البريد'], [
            ['مدير', User::where('role', 'admin')->value('email')],
            ['موظف شؤون الطلاب', 'demo.staff@'.self::DOMAIN],
            ['مسؤول التسجيل', 'demo.student_affairs@'.self::DOMAIN],
            ['الشؤون الأكاديمية', 'demo.academic_affairs@'.self::DOMAIN],
            ['الكنترول', 'demo.control@'.self::DOMAIN],
            ['المحاسب', 'demo.accountant@'.self::DOMAIN],
            ['موظف البوابة', 'demo.eservices_officer@'.self::DOMAIN],
            ['الإعلامي', 'demo.media@'.self::DOMAIN],
            ['عضو هيئة تدريس', 'demo.faculty1@'.self::DOMAIN],
            ['طالب (دفعة 2025، مستوى 2)', 's2025101@'.self::DOMAIN],
            ['طالب (دفعة 2026، مستوى 1)', 's2026101@'.self::DOMAIN],
        ]);
    }
}
