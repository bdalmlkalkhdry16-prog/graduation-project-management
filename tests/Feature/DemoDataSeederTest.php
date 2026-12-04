<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Section;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    private function as(string $local): User
    {
        return User::where('email', $local.'@demo.omran.edu')->firstOrFail();
    }

    public function test_seeds_a_complete_consistent_college(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(48, StudentProfile::count());
        $this->assertSame(6, \App\Models\Specialization::count());
        $this->assertSame(3, \App\Models\Department::count());
        $this->assertSame(6, \App\Models\FacultyProfile::count());
        $this->assertSame(6 * 8, \App\Models\Course::count());
        // التخصصات المزدوجة (3) لها برنامجان، والصحية (3) برنامج دبلوم واحد
        $this->assertSame(3 * 8 + 3 * 8 * 2, \App\Models\StudyPlan::count());
        // 6 تخصصات × (4 شعب 2025-26 + 2 + 2 للفصل الحالي)
        $this->assertSame(6 * 8, Section::count());
        // البرامج: صحية دبلوم فقط، والمحاسبة/تقنية المعلومات/الجرافيكس بكالوريوس ودبلوم
        $this->assertSame(['diploma'], \App\Models\Program::whereHas('specialization', fn ($q) => $q->whereIn('code', ['PHA', 'NUR', 'MID']))->pluck('level')->unique()->values()->all());
        $this->assertSame(9, \App\Models\Program::count());
        $this->assertSame(3 * 4 + 6 * 3, \App\Models\Level::count());
        $this->assertSame(4, \App\Models\Announcement::count());
        $this->assertGreaterThan(0, Exam::where('result_status', Exam::STATUS_PUBLISHED)->count());
        foreach ([Exam::STATUS_DRAFT, Exam::STATUS_SUBMITTED, Exam::STATUS_APPROVED] as $st) {
            $this->assertGreaterThan(0, Exam::where('result_status', $st)->count(), "لا اختبارات بحالة $st");
        }
        // كل تسجيل نشط ضمن خطة طالبه (لا بيانات فاسدة)
        foreach (Enrollment::with('studentProfile', 'section')->get() as $e) {
            $this->assertTrue(\App\Models\StudyPlan::whereHas('level', fn ($q) => $q->where('program_id', $e->studentProfile->program_id))
                ->where('course_id', $e->section->course_id)->exists());
        }
        // المبالغ والعملات
        $this->assertSame(['USD', 'YER'], \App\Models\StudentFee::query()->distinct()->orderBy('currency')->pluck('currency')->all());
    }

    public function test_is_idempotent_and_never_runs_in_production(): void
    {
        $this->seed(DemoDataSeeder::class);
        $users = User::count();
        $this->seed(DemoDataSeeder::class);
        $this->assertSame($users, User::count());
    }

    public function test_refuses_in_production(): void
    {
        $this->app->instance('env', 'production');
        (new DemoDataSeeder())->run();
        $this->assertSame(0, User::count());
    }

    public function test_unpaid_student_has_results_withheld_and_paid_student_sees_them(): void
    {
        $this->seed(DemoDataSeeder::class);

        $unpaid = $this->as('s2025103'); // لم يسدد رسوم 2025-2026
        $this->actingAs($unpaid)->get(route('student.results.index'))->assertOk()->assertSee('تم حجب نتائج');

        $paid = $this->as('s2025101');
        $html = $this->actingAs($paid)->get(route('student.results.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('تم حجب نتائج', $html);
        $this->assertStringContainsString('مقرر', $html);
    }

    public function test_every_demo_role_opens_its_dashboard_and_sidebar_without_errors(): void
    {
        $this->seed(DemoDataSeeder::class);

        foreach (['demo.admin', 'demo.staff', 'demo.student_affairs', 'demo.academic_affairs', 'demo.control', 'demo.accountant',
            'demo.eservices_officer', 'demo.media', 'demo.faculty1', 's2025101', 's2026101'] as $local) {
            $user = $this->as($local);
            $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();
            $start = strpos($html, 'id="sidebar"');
            preg_match_all('/href="(http[^"#]+)"/', substr($html, $start, strpos($html, 'Main Content', $start) - $start), $m);
            foreach (array_unique($m[1]) as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_admin_reports_and_stats_render_with_demo_data(): void
    {
        $this->seed(DemoDataSeeder::class);
        $admin = $this->as('demo.admin');
        $this->actingAs($admin);
        $this->get(route('dashboard'))->assertOk()->assertSee('chartSpecs', false);
        $this->get(route('academic-stats'))->assertOk();
        $this->get(route('accounting.reports.fees'))->assertOk();
        $this->get(route('fee-schedules.index'))->assertOk();
        $this->get(route('academic.programs.index'))->assertOk()->assertSee('تقنية المعلومات');
    }

    public function test_demo_student_sees_schedule_fees_and_announcements(): void
    {
        $this->seed(DemoDataSeeder::class);
        $s = $this->as('s2026101');
        $this->actingAs($s)->get(route('student.schedule.index'))->assertOk();
        $this->get(route('student.fees.index'))->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertSee('بدء الفصل الدراسي الأول')->assertSee('موعد الاختبارات النصفية')->assertDontSee('اجتماع أعضاء هيئة التدريس');
    }
}
