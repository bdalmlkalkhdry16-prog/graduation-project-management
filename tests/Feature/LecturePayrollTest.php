<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\EmployeeRecord;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AcademicFixtures;
use Tests\TestCase;

class LecturePayrollTest extends TestCase
{
    use RefreshDatabase, AcademicFixtures;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAcademic();
        $this->hr = User::factory()->create(['role' => 'staff']);
        $this->hr->newRoles()->attach(Role::where('slug', 'hr_officer')->first());
    }

    /** يُنشئ n جلسة محاضرة للمدرس في الشهر المعطى. */
    private function lectures(\App\Models\FacultyProfile $faculty, int $n, string $ym): void
    {
        $section = $this->makeSection($faculty);
        $room = Room::create(['name' => 'R'.uniqid(), 'capacity' => 40]);
        $sch = Schedule::create(['section_id' => $section->id, 'room_id' => $room->id, 'day_of_week' => 'sun', 'start_time' => '08:00', 'end_time' => '09:00']);
        for ($i = 1; $i <= $n; $i++) {
            AttendanceSession::create(['schedule_id' => $sch->id, 'session_date' => sprintf('%s-%02d', $ym, $i)]);
        }
    }

    public function test_rate_must_be_between_3000_and_5000(): void
    {
        $this->actingAs($this->hr);
        $base = ['employment_type' => 'permanent', 'status' => 'active'];
        $this->put(route('hr.employees.update', $this->facultyUser), $base + ['lecture_rate' => 2999])->assertSessionHasErrors('lecture_rate');
        $this->put(route('hr.employees.update', $this->facultyUser), $base + ['lecture_rate' => 5001])->assertSessionHasErrors('lecture_rate');
        $this->put(route('hr.employees.update', $this->facultyUser), $base + ['lecture_rate' => 4000])->assertSessionHasNoErrors();
        $this->assertSame(4000, EmployeeRecord::firstOrFail()->lecture_rate);
    }

    public function test_run_computes_rate_times_lectures_and_ignores_other_months_and_unrated(): void
    {
        [$u2, $f2] = $this->makeFaculty();
        [$u3, $f3] = $this->makeFaculty(); // بلا سعر
        EmployeeRecord::create(['user_id' => $this->facultyUser->id, 'lecture_rate' => 4000]);
        EmployeeRecord::create(['user_id' => $u2->id, 'lecture_rate' => 3000]);
        EmployeeRecord::create(['user_id' => $u3->id]);
        $this->lectures($this->faculty, 5, '2026-10');
        $this->lectures($this->faculty, 3, '2026-09'); // شهر آخر
        $this->lectures($f2, 2, '2026-10');
        $this->lectures($f3, 9, '2026-10');

        $this->actingAs($this->hr)->post(route('hr.payroll.store'), ['month' => '2026-10'])->assertRedirect();
        $run = PayrollRun::firstOrFail();
        $this->assertSame(2, $run->lines()->count());
        $this->assertSame(20000, (int) $run->lines()->where('user_id', $this->facultyUser->id)->value('amount'));
        $this->assertSame(6000, (int) $run->lines()->where('user_id', $u2->id)->value('amount'));
        $this->assertSame(26000, $run->total());
        $this->get(route('hr.payroll.show', $run))->assertOk()->assertSee($u3->name); // تنبيه بلا سعر
        $this->post(route('hr.payroll.store'), ['month' => '2026-10'])->assertSessionHasErrors('month'); // مكرر
    }

    public function test_draft_edit_then_approval_locks_and_teacher_sees_only_approved(): void
    {
        EmployeeRecord::create(['user_id' => $this->facultyUser->id, 'lecture_rate' => 5000]);
        $this->lectures($this->faculty, 2, '2026-10');
        $this->actingAs($this->hr)->post(route('hr.payroll.store'), ['month' => '2026-10']);
        $run = PayrollRun::firstOrFail();
        $line = PayrollLine::firstOrFail();

        $this->actingAs($this->facultyUser)->get(route('hr.my-payroll'))->assertOk()->assertDontSee('10,000');

        $this->actingAs($this->hr)->put(route('hr.payroll.lines.update', $line), ['lectures' => 3, 'note' => 'محاضرة تعويضية'])->assertSessionHasNoErrors();
        $this->assertSame(15000, (int) $line->fresh()->amount);
        $this->assertSame(2, $line->fresh()->lectures_auto);

        $this->post(route('hr.payroll.approve', $run))->assertSessionHas('success');
        $this->put(route('hr.payroll.lines.update', $line), ['lectures' => 9])->assertForbidden();
        $this->delete(route('hr.payroll.destroy', $run))->assertSessionHasErrors('run');
        $this->get(route('hr.payroll.export', $run))->assertOk();

        $this->actingAs($this->facultyUser)->get(route('hr.my-payroll'))->assertOk()->assertSee('15,000')->assertSee('2026-10');
    }

    public function test_future_month_and_access_control(): void
    {
        EmployeeRecord::create(['user_id' => $this->facultyUser->id, 'lecture_rate' => 4000]);
        $this->actingAs($this->hr)->post(route('hr.payroll.store'), ['month' => now()->addMonths(2)->format('Y-m')])->assertSessionHasErrors('month');

        $this->actingAs($this->facultyUser)->get(route('hr.payroll.index'))->assertForbidden();
        [$student] = $this->makeStudent();
        $this->actingAs($student)->get(route('hr.my-payroll'))->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('hr.payroll.index'))->assertOk();
    }
}
