<?php

namespace Tests\Feature;

use App\Models\EmployeeRecord;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrLeavesAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role, string $legacy = 'staff'): User
    {
        $u = User::factory()->create(['role' => $legacy]);
        $u->newRoles()->attach(Role::where('slug', $role)->first());

        return $u;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_employee_requests_leave_within_balance_and_hr_approves(): void
    {
        $type = LeaveType::create(['name_ar' => 'سنوية', 'annual_days' => 10]);
        $emp = $this->staff('faculty', 'supervisor');
        $hr = $this->staff('hr_officer');
        $start = now()->addDays(3)->toDateString();
        $end = now()->addDays(6)->toDateString();

        $this->actingAs($emp)->post(route('hr.my-leaves.store'), ['leave_type_id' => $type->id, 'start_date' => $start, 'end_date' => $end])->assertRedirect(route('hr.my-leaves.index'));
        $req = LeaveRequest::firstOrFail();
        $this->assertSame(4, $req->days);
        $this->get(route('hr.my-leaves.index'))->assertOk()->assertSee('قيد المراجعة');

        // تقاطع مع طلب قائم
        $this->post(route('hr.my-leaves.store'), ['leave_type_id' => $type->id, 'start_date' => $end, 'end_date' => now()->addDays(8)->toDateString()])->assertSessionHasErrors('start_date');

        $this->actingAs($hr)->get(route('hr.leaves.index'))->assertOk()->assertSee($emp->name);
        $this->post(route('hr.leaves.decide', $req), ['decision' => 'approved'])->assertSessionHas('success');
        $this->assertSame('approved', $req->fresh()->status);
        $this->post(route('hr.leaves.decide', $req), ['decision' => 'rejected', 'decision_note' => 'x'])->assertSessionHasErrors('decision'); // قرار نهائي
        $this->assertSame(6, $type->remainingDays($emp->id, now()->addDays(3)->year));
    }

    public function test_balance_overrun_rejected_and_rejection_needs_note_and_cancel_rules(): void
    {
        $type = LeaveType::create(['name_ar' => 'سنوية', 'annual_days' => 3]);
        $emp = $this->staff('staff');
        $hr = $this->staff('hr_officer');

        $this->actingAs($emp)->post(route('hr.my-leaves.store'), ['leave_type_id' => $type->id, 'start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(5)->toDateString()])->assertSessionHasErrors('end_date');
        $this->post(route('hr.my-leaves.store'), ['leave_type_id' => $type->id, 'start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(2)->toDateString()])->assertSessionHasNoErrors();
        $req = LeaveRequest::firstOrFail();

        $this->actingAs($hr)->post(route('hr.leaves.decide', $req), ['decision' => 'rejected'])->assertSessionHasErrors('decision_note');
        $this->post(route('hr.leaves.decide', $req), ['decision' => 'rejected', 'decision_note' => 'ضغط عمل'])->assertSessionHasNoErrors();

        $other = $this->staff('staff');
        $req2 = LeaveRequest::create(['user_id' => $emp->id, 'leave_type_id' => $type->id, 'start_date' => now()->addDays(20), 'end_date' => now()->addDays(20), 'days' => 1]);
        $this->actingAs($other)->post(route('hr.my-leaves.cancel', $req2))->assertForbidden();
        $this->actingAs($emp)->post(route('hr.my-leaves.cancel', $req2))->assertSessionHas('success');
        $this->assertSame('cancelled', $req2->fresh()->status);
    }

    public function test_leave_type_crud_guard_and_access(): void
    {
        $hr = $this->staff('hr_officer');
        $this->actingAs($hr)->post(route('hr.leave-types.store'), ['name_ar' => 'مرضية', 'is_active' => 1])->assertRedirect(route('hr.leave-types.index'));
        $type = LeaveType::firstOrFail();
        $this->assertNull($type->annual_days);
        LeaveRequest::create(['user_id' => $hr->id, 'leave_type_id' => $type->id, 'start_date' => now()->addDay(), 'end_date' => now()->addDay(), 'days' => 1]);
        $this->delete(route('hr.leave-types.destroy', $type))->assertSessionHasErrors('type');

        $student = User::factory()->student()->create();
        $this->actingAs($student)->get(route('hr.my-leaves.index'))->assertForbidden();
        $this->actingAs($this->staff('media', 'student'))->get(route('hr.my-leaves.index'))->assertForbidden(); // طالب إعلامي
        $this->actingAs($this->staff('accountant'))->get(route('hr.my-leaves.index'))->assertOk();
        $this->actingAs($this->staff('accountant'))->get(route('hr.leaves.index'))->assertForbidden();
    }

    public function test_attendance_sheet_saves_only_active_employees_and_reports_month(): void
    {
        $hr = $this->staff('hr_officer');
        $a = User::factory()->create(['role' => 'staff', 'name' => 'موظف أ']);
        $b = User::factory()->create(['role' => 'staff', 'name' => 'موظف ب']);
        $ended = User::factory()->create(['role' => 'staff']);
        EmployeeRecord::create(['user_id' => $a->id]);
        EmployeeRecord::create(['user_id' => $b->id]);
        EmployeeRecord::create(['user_id' => $ended->id, 'status' => 'ended', 'end_date' => '2025-01-01']);
        $today = today()->toDateString();

        $this->actingAs($hr)->get(route('hr.attendance.sheet'))->assertOk()->assertSee('موظف أ')->assertSee('موظف ب');
        $this->post(route('hr.attendance.save'), ['date' => $today, 'rows' => [$a->id => ['status' => 'present'], $b->id => ['status' => 'late', 'note' => 'ازدحام'], $ended->id => ['status' => 'present'], $hr->id => ['status' => 'present']]])->assertSessionHasNoErrors();
        $this->assertSame(2, StaffAttendance::count());
        $this->post(route('hr.attendance.save'), ['date' => $today, 'rows' => [$a->id => ['status' => 'absent']]]);
        $this->assertSame('absent', StaffAttendance::where('user_id', $a->id)->first()->status);
        $this->assertSame(2, StaffAttendance::count());
        $this->post(route('hr.attendance.save'), ['date' => now()->addDay()->toDateString(), 'rows' => [$a->id => ['status' => 'present']]])->assertSessionHasErrors('date');
        $this->get(route('hr.attendance.report'))->assertOk()->assertSee('موظف أ')->assertSee('موظف ب');
    }
}
