<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\EmployeeRecord;
use App\Models\JobTitle;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrModuleTest extends TestCase
{
    use RefreshDatabase;

    private function hr(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create(['role' => 'staff']);
        $u->newRoles()->attach(Role::where('slug', 'hr_officer')->first());

        return $u;
    }

    private function payload(array $o = []): array
    {
        return array_merge(['employment_type' => 'permanent', 'status' => 'active', 'hire_date' => '2020-01-01'], $o);
    }

    public function test_hr_creates_and_updates_an_employee_file(): void
    {
        $hr = $this->hr();
        $job = JobTitle::create(['name_ar' => 'محاضر', 'category' => 'academic']);
        $dept = Department::factory()->create();
        $emp = User::factory()->create(['role' => 'staff', 'name' => 'موظف أول']);

        $this->actingAs($hr)->get(route('hr.employees.index'))->assertOk()->assertSee('موظف أول')->assertSee('بلا ملف');
        $this->put(route('hr.employees.update', $emp), $this->payload(['job_title_id' => $job->id, 'department_id' => $dept->id, 'qualification' => 'بكالوريوس']))
            ->assertRedirect(route('hr.employees.show', $emp));
        $this->assertSame(1, EmployeeRecord::count());
        $this->put(route('hr.employees.update', $emp), $this->payload(['status' => 'on_leave']));
        $this->assertSame(1, EmployeeRecord::count());
        $this->get(route('hr.employees.show', $emp))->assertOk()->assertSee('في إجازة');
        $this->get(route('hr.employees.index', ['status' => 'on_leave']))->assertSee('موظف أول');
        $this->get(route('hr.employees.index', ['status' => 'none']))->assertDontSee('موظف أول');
    }

    public function test_ended_status_requires_end_date_and_students_are_excluded(): void
    {
        $hr = $this->hr();
        $emp = User::factory()->create(['role' => 'staff']);
        $student = User::factory()->student()->create(['name' => 'طالب فلان']);

        $this->actingAs($hr)->put(route('hr.employees.update', $emp), $this->payload(['status' => 'ended']))->assertSessionHasErrors('end_date');
        $this->put(route('hr.employees.update', $emp), $this->payload(['status' => 'ended', 'end_date' => '2026-06-01']))->assertSessionHasNoErrors();
        $this->get(route('hr.employees.index'))->assertDontSee('طالب فلان');
        $this->get(route('hr.employees.show', $student))->assertNotFound();
        $this->put(route('hr.employees.update', $student), $this->payload())->assertNotFound();
    }

    public function test_job_titles_crud_and_delete_guard(): void
    {
        $hr = $this->hr();
        $this->actingAs($hr)->post(route('hr.jobs.store'), ['name_ar' => 'أمين مكتبة', 'category' => 'administrative', 'is_active' => 1])->assertRedirect(route('hr.jobs.index'));
        $this->post(route('hr.jobs.store'), ['name_ar' => 'أمين مكتبة', 'category' => 'administrative'])->assertSessionHasErrors('name_ar');
        $job = JobTitle::firstOrFail();
        $this->put(route('hr.jobs.update', $job), ['name_ar' => 'أمين مكتبة أول', 'category' => 'administrative'])->assertRedirect();
        $this->assertFalse($job->fresh()->is_active);

        $emp = User::factory()->create(['role' => 'staff']);
        EmployeeRecord::create(['user_id' => $emp->id, 'job_title_id' => $job->id]);
        $this->delete(route('hr.jobs.destroy', $job))->assertSessionHasErrors('job');
        $this->assertNotNull(JobTitle::find($job->id));
        EmployeeRecord::query()->delete();
        $this->delete(route('hr.jobs.destroy', $job))->assertRedirect(route('hr.jobs.index'));
    }

    public function test_only_hr_and_admin_can_access(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $staff = User::factory()->create(['role' => 'staff']);
        $student = User::factory()->student()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($staff)->get(route('hr.employees.index'))->assertForbidden();
        $this->actingAs($student)->get(route('hr.jobs.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('hr.employees.index'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('الموارد البشرية');
    }

    public function test_hr_role_is_grantable_and_listed_in_user_form(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk()->assertSee('الموارد البشرية');
        $this->assertEqualsCanonicalizing(['hr.manage', 'hr.payroll.manage'], Role::where('slug', 'hr_officer')->firstOrFail()->permissions->pluck('slug')->all());
    }
}
