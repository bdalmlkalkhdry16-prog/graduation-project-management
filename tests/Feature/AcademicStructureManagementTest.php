<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Level;
use App\Models\Program;
use App\Models\Section;
use App\Models\Specialization;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AcademicFixtures;
use Tests\TestCase;

class AcademicStructureManagementTest extends TestCase
{
    use RefreshDatabase, AcademicFixtures;

    private function staffWith(string $slug): User
    {
        $u = User::factory()->create(['role' => 'staff']);
        $u->newRoles()->attach(\App\Models\Role::where('slug', $slug)->first());

        return $u;
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    // ---------- الصلاحيات ----------

    public function test_only_admin_and_academic_affairs_can_reach_the_management_pages(): void
    {
        $this->setUpAcademic();
        $pages = ['academic.courses.index', 'academic.programs.index', 'academic.terms.index', 'academic.sections.index', 'academic.courses.create'];

        $affairs = $this->staffWith('academic_affairs');
        foreach ([$this->admin(), $affairs] as $u) {
            foreach ($pages as $p) {
                $this->actingAs($u)->get(route($p))->assertOk();
            }
        }
        foreach ([$this->makeStudent()[0], $this->facultyUser, $this->staffWith('student_affairs'), $this->staffWith('control')] as $u) {
            foreach ($pages as $p) {
                $this->actingAs($u)->get(route($p))->assertForbidden();
            }
        }
        $this->actingAs($this->facultyUser)->post(route('academic.courses.store'), [])->assertForbidden();
    }

    public function test_sidebar_shows_the_structure_group_to_academic_affairs(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->staffWith('academic_affairs'))->get(route('dashboard'))->assertOk()
            ->assertSee(route('academic.courses.index'), false)->assertSee(route('academic.sections.index'), false);
    }

    // ---------- المقررات ----------

    public function test_create_update_and_delete_an_unused_course(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $spec = Specialization::factory()->create();

        $this->post(route('academic.courses.store'), ['specialization_id' => $spec->id, 'code' => ' it201 ', 'name_ar' => 'قواعد بيانات', 'credit_hours' => 3])
            ->assertRedirect(route('academic.courses.index'));
        $c = Course::where('code', 'IT201')->firstOrFail();

        $this->put(route('academic.courses.update', $c), ['specialization_id' => $spec->id, 'code' => 'IT201', 'name_ar' => 'قواعد بيانات 1', 'credit_hours' => 4])->assertRedirect();
        $this->assertSame(4, $c->fresh()->credit_hours);

        $this->delete(route('academic.courses.destroy', $c))->assertRedirect();
        $this->assertNull(Course::find($c->id));
    }

    public function test_course_validation_and_unique_code(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $this->post(route('academic.courses.store'), ['specialization_id' => $this->spec->id, 'code' => 'c1', 'name_ar' => 'x', 'credit_hours' => 3])
            ->assertSessionHasErrors('code'); // C1 موجود (الرمز يُحوَّل لأحرف كبيرة)
        $this->post(route('academic.courses.store'), ['specialization_id' => 999, 'code' => 'Z', 'name_ar' => '', 'credit_hours' => 0])
            ->assertSessionHasErrors(['specialization_id', 'name_ar', 'credit_hours']);
    }

    public function test_course_in_plan_or_section_cannot_be_deleted_or_moved(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $this->delete(route('academic.courses.destroy', $this->course))->assertSessionHasErrors('course');
        $this->assertNotNull(Course::find($this->course->id));

        $other = Specialization::factory()->create();
        $this->put(route('academic.courses.update', $this->course), ['specialization_id' => $other->id, 'code' => 'C1', 'name_ar' => 'مقرر', 'credit_hours' => 3])
            ->assertSessionHasErrors('specialization_id');
        $this->assertSame($this->spec->id, $this->course->fresh()->specialization_id);
    }

    public function test_course_search_and_specialization_filter(): void
    {
        $this->setUpAcademic();
        $other = Specialization::factory()->create();
        Course::create(['specialization_id' => $other->id, 'code' => 'ZZ9', 'name_ar' => 'مادة أخرى', 'credit_hours' => 2]);
        $this->actingAs($this->admin());
        $this->get(route('academic.courses.index', ['search' => 'ZZ9']))->assertSee('مادة أخرى')->assertDontSee('مقرر C1');
        $this->get(route('academic.courses.index', ['specialization_id' => $this->spec->id]))->assertSee('مقرر C1')->assertDontSee('مادة أخرى');
    }

    // ---------- البرامج والمستويات والخطة ----------

    public function test_program_crud_and_duplicate_protection(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $spec = Specialization::factory()->create();

        $this->post(route('academic.programs.store'), ['specialization_id' => $spec->id, 'level' => 'diploma', 'total_credit_hours' => 60])->assertRedirect();
        $p = Program::where('specialization_id', $spec->id)->firstOrFail();
        $this->post(route('academic.programs.store'), ['specialization_id' => $spec->id, 'level' => 'diploma'])->assertSessionHasErrors('level');
        $this->assertSame(1, Program::where('specialization_id', $spec->id)->count());

        // المستويات تُنشأ تلقائيًا: دبلوم = 3
        $this->assertSame(3, $p->levels()->count());
        $this->get(route('academic.programs.show', $p))->assertOk();
        $this->delete(route('academic.programs.destroy', $p))->assertSessionHasErrors('program'); // له مستويات
        $p->levels()->delete();
        $this->delete(route('academic.programs.destroy', $p))->assertRedirect(route('academic.programs.index'));
        $this->assertNull(Program::find($p->id));
    }

    public function test_program_with_levels_or_students_is_protected(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $this->delete(route('academic.programs.destroy', $this->program))->assertSessionHasErrors('program');
        $this->put(route('academic.programs.update', $this->program), ['specialization_id' => $this->spec->id, 'level' => 'diploma'])->assertSessionHasErrors('specialization_id');
        $this->assertSame('bachelor', $this->program->fresh()->level);
    }

    public function test_levels_add_rename_delete_with_protection(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $this->post(route('academic.levels.store', $this->program), ['level_number' => 2, 'name' => 'الثاني'])->assertRedirect();
        $l2 = Level::where('level_number', 2)->firstOrFail();
        $this->post(route('academic.levels.store', $this->program), ['level_number' => 2])->assertSessionHasErrors('level_number');

        $this->put(route('academic.levels.update', $l2), ['name' => 'المستوى الثاني'])->assertRedirect();
        $this->assertSame('المستوى الثاني', $l2->fresh()->name);

        $this->delete(route('academic.levels.destroy', $this->level))->assertSessionHasErrors('level'); // فيه مقرر في الخطة
        $this->delete(route('academic.levels.destroy', $l2))->assertRedirect();
        $this->assertNull(Level::find($l2->id));
    }

    public function test_study_plan_add_toggle_remove_and_rules(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $l2 = Level::create(['program_id' => $this->program->id, 'level_number' => 2]);
        $c2 = Course::create(['specialization_id' => $this->spec->id, 'code' => 'C2', 'name_ar' => 'ثاني', 'credit_hours' => 2]);

        $this->post(route('academic.plan.store', $l2), ['course_id' => $c2->id])->assertRedirect();
        $plan = StudyPlan::where('course_id', $c2->id)->firstOrFail();
        $this->assertFalse((bool) $plan->fresh()->is_mandatory === false); // الافتراضي إجباري

        // لا تكرار في برنامج واحد، ولا مقرر من تخصص آخر
        $this->post(route('academic.plan.store', $this->level), ['course_id' => $c2->id])->assertSessionHasErrors('course_id');
        $alien = Course::create(['specialization_id' => Specialization::factory()->create()->id, 'code' => 'X1', 'name_ar' => 'غريب', 'credit_hours' => 2]);
        $this->post(route('academic.plan.store', $l2), ['course_id' => $alien->id])->assertSessionHasErrors('course_id');

        $this->put(route('academic.plan.update', $plan), ['is_mandatory' => 0])->assertRedirect();
        $this->assertFalse($plan->fresh()->is_mandatory);

        $this->delete(route('academic.plan.destroy', $plan))->assertRedirect();
        $this->assertNull(StudyPlan::find($plan->id));
    }

    public function test_cannot_remove_plan_course_that_program_students_enrolled_in(): void
    {
        $this->setUpAcademic();
        [, $student] = $this->makeStudent();
        $this->enroll($student);
        $plan = StudyPlan::where('course_id', $this->course->id)->firstOrFail();
        $this->actingAs($this->admin())->delete(route('academic.plan.destroy', $plan))->assertSessionHasErrors('plan');
        $this->assertNotNull(StudyPlan::find($plan->id));
    }

    public function test_program_page_shows_hours_summary_and_mismatch_warning(): void
    {
        $this->setUpAcademic();
        $this->program->update(['total_credit_hours' => 10]);
        $this->actingAs($this->admin())->get(route('academic.programs.show', $this->program))->assertOk()
            ->assertSee('مجموع ساعات الخطة')->assertSee('الفرق 7 ساعة');
    }

    // ---------- الفصول والشعب ----------

    public function test_terms_crud_uniqueness_and_protection(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $year = AcademicYear::create(['name' => '2026-2027', 'year' => 2027]);

        $this->post(route('academic.terms.store'), ['academic_year_id' => $year->id, 'semester' => 'second', 'start_date' => '2027-02-01', 'end_date' => '2027-06-01'])->assertRedirect();
        $this->post(route('academic.terms.store'), ['academic_year_id' => $year->id, 'semester' => 'second'])->assertSessionHasErrors('semester');
        $this->post(route('academic.terms.store'), ['academic_year_id' => $year->id, 'semester' => 'first', 'start_date' => '2027-02-01', 'end_date' => '2027-01-01'])->assertSessionHasErrors('end_date');

        $t = AcademicTerm::where('academic_year_id', $year->id)->firstOrFail();
        $this->delete(route('academic.terms.destroy', $t))->assertRedirect();
        $this->assertNull(AcademicTerm::find($t->id));

        $this->delete(route('academic.terms.destroy', $this->term))->assertSessionHasErrors('term'); // له شعبة
        $this->assertNotNull(AcademicTerm::find($this->term->id));
    }

    public function test_section_create_validation_and_unique_code(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $c = Course::create(['specialization_id' => $this->spec->id, 'code' => 'C9', 'name_ar' => 'جديد', 'credit_hours' => 3]);
        $payload = ['course_id' => $c->id, 'academic_term_id' => $this->term->id, 'faculty_profile_id' => $this->faculty->id, 'code' => 'أ', 'capacity' => 25];

        $this->post(route('academic.sections.store'), $payload)->assertRedirect(route('academic.sections.index'));
        $this->assertSame(1, Section::where('course_id', $c->id)->count());
        $this->post(route('academic.sections.store'), $payload)->assertSessionHasErrors('code');
        $this->post(route('academic.sections.store'), ['course_id' => $c->id] + ['code' => ''])->assertSessionHasErrors(['academic_term_id', 'code']);
        $this->post(route('academic.sections.store'), array_merge($payload, ['code' => 'ب', 'faculty_profile_id' => 999]))->assertSessionHasErrors('faculty_profile_id');
    }

    public function test_section_with_enrollments_is_locked_and_capacity_cannot_drop_below_enrolled(): void
    {
        $this->setUpAcademic();
        [, $s1] = $this->makeStudent();
        [, $s2] = $this->makeStudent();
        $this->enroll($s1);
        $this->enroll($s2);
        $this->actingAs($this->admin());

        $other = Course::create(['specialization_id' => $this->spec->id, 'code' => 'C7', 'name_ar' => 'آخر', 'credit_hours' => 3]);
        $base = ['course_id' => $this->course->id, 'academic_term_id' => $this->term->id, 'code' => $this->section->code, 'capacity' => 30];

        $this->put(route('academic.sections.update', $this->section), array_merge($base, ['course_id' => $other->id]))->assertSessionHasErrors('course_id');
        $this->put(route('academic.sections.update', $this->section), array_merge($base, ['capacity' => 1]))->assertSessionHasErrors('capacity');
        $this->put(route('academic.sections.update', $this->section), array_merge($base, ['capacity' => 2]))->assertRedirect(route('academic.sections.index'));
        $this->assertSame(2, $this->section->fresh()->capacity);

        $this->delete(route('academic.sections.destroy', $this->section))->assertSessionHasErrors('section');
        $this->assertNotNull(Section::find($this->section->id));
    }

    public function test_empty_section_can_be_deleted_and_list_filters_by_term(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $empty = $this->makeSection($this->faculty, $this->makeCourse('C5'));
        $this->get(route('academic.sections.index', ['term' => $this->term->id]))->assertOk()->assertSee('مقرر C5');
        $this->delete(route('academic.sections.destroy', $empty))->assertRedirect();
        $this->assertNull(Section::find($empty->id));
    }

    public function test_created_structure_feeds_the_enrollment_flow(): void
    {
        // تكامل: مقرر جديد + خطة + شعبة من الشاشات ← يمكن تسجيل طالب فيه من شؤون الطلاب.
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        $this->post(route('academic.courses.store'), ['specialization_id' => $this->spec->id, 'code' => 'N1', 'name_ar' => 'جديد', 'credit_hours' => 3]);
        $c = Course::where('code', 'N1')->firstOrFail();
        $this->post(route('academic.plan.store', $this->level), ['course_id' => $c->id]);
        $this->post(route('academic.sections.store'), ['course_id' => $c->id, 'academic_term_id' => $this->term->id, 'code' => 'أ', 'capacity' => 20]);
        $section = Section::where('course_id', $c->id)->firstOrFail();

        [, $student] = $this->makeStudent();
        $affairs = $this->staffWith('student_affairs');
        $this->actingAs($affairs)->post(route('staff.enrollments.store', $section), ['student_profile_id' => $student->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('enrollments', ['student_profile_id' => $student->id, 'section_id' => $section->id]);
    }

    public function test_program_type_must_be_allowed_for_the_specialization_and_levels_follow_type(): void
    {
        $this->actingAs($this->admin());
        $health = Specialization::factory()->create(['allows_bachelor' => false, 'allows_diploma' => true]);
        $dual = Specialization::factory()->create(['allows_bachelor' => true, 'allows_diploma' => true]);

        $this->post(route('academic.programs.store'), ['specialization_id' => $health->id, 'level' => 'bachelor'])->assertSessionHasErrors('level');
        $this->assertSame(0, Program::where('specialization_id', $health->id)->count());

        $this->post(route('academic.programs.store'), ['specialization_id' => $dual->id, 'level' => 'bachelor'])->assertRedirect();
        $this->assertSame(4, Program::where('specialization_id', $dual->id)->where('level', 'bachelor')->firstOrFail()->levels()->count());
    }

    public function test_admin_can_set_allowed_program_types_on_a_specialization(): void
    {
        $this->actingAs($this->admin());
        $dept = \App\Models\Department::factory()->create();

        $this->post(route('admin.specializations.store'), ['name_ar' => 'القبالة والتوليد', 'department_id' => $dept->id, 'allows_diploma' => 1])->assertSessionHasNoErrors();
        $spec = Specialization::where('name_ar', 'القبالة والتوليد')->firstOrFail();
        $this->assertSame(['diploma'], $spec->allowedLevels());

        $this->post(route('admin.specializations.store'), ['name_ar' => 'بلا نوع', 'department_id' => $dept->id])->assertSessionHasErrors();
    }
}
