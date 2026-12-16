<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AcademicFixtures;
use Tests\TestCase;

class MediaRoleAndExtraRolesTest extends TestCase
{
    use RefreshDatabase, AcademicFixtures;

    private function payload(User $u, array $extra = []): array
    {
        return array_merge([
            'name' => $u->name, 'email' => $u->email, 'role' => 'student',
            'student_id' => $u->student_id ?? 'S1', 'is_active' => 1,
        ], $extra);
    }

    public function test_admin_promotes_a_student_to_media_who_can_then_manage_announcements(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($student)->get(route('announcements.index'))->assertForbidden();

        $this->actingAs($admin)->put(route('admin.users.update', $student), $this->payload($student, ['extra_roles_present' => 1, 'extra_roles' => ['media']]))
            ->assertRedirect(route('admin.users.index'));
        $this->assertTrue($student->fresh()->hasRole('media'));
        $this->assertTrue($student->fresh()->hasRole('student'));

        $this->actingAs($student->fresh())->post(route('announcements.store'), ['title' => 'خبر', 'body' => 'نص', 'audience' => 'all', 'is_published' => 1])
            ->assertRedirect(route('announcements.index'));
        $this->assertDatabaseCount('announcements', 1);
        // الإعلامي لا يملك غير الإعلانات
        $this->get(route('fee-schedules.create'))->assertForbidden();
    }

    public function test_editing_a_user_without_the_extra_field_keeps_extra_roles(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('admin.users.update', $student), $this->payload($student, ['extra_roles_present' => 1, 'extra_roles' => ['media', 'control']]));
        $this->assertTrue($student->fresh()->hasRole('control'));

        $this->put(route('admin.users.update', $student), $this->payload($student, ['name' => 'اسم جديد']));
        $this->assertTrue($student->fresh()->hasRole('control'));
        $this->assertTrue($student->fresh()->hasRole('media'));
    }

    public function test_unchecking_removes_extra_role_and_keeps_primary(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('admin.users.update', $student), $this->payload($student, ['extra_roles_present' => 1, 'extra_roles' => ['media']]));
        $this->put(route('admin.users.update', $student), $this->payload($student, ['extra_roles_present' => 1]));
        $this->assertFalse($student->fresh()->hasRole('media'));
        $this->assertTrue($student->fresh()->hasRole('student'));
    }

    public function test_invalid_extra_role_and_primary_role_in_extras_are_rejected(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('admin.users.update', $student), $this->payload($student, ['extra_roles_present' => 1, 'extra_roles' => ['admin']]))
            ->assertSessionHasErrors('extra_roles.0');
        $this->assertFalse($student->fresh()->hasRole('admin'));
    }

    public function test_creating_staff_does_not_make_them_legacy_admin_and_faculty_can_be_created(): void
    {
        $this->setUpAcademic();
        $admin = User::factory()->create(['role' => 'admin']);
        $base = ['password' => 'secret1', 'password_confirmation' => 'secret1', 'is_active' => 1];

        $this->actingAs($admin)->post(route('admin.users.store'), $base + ['name' => 'موظف', 'email' => 's@x.com', 'role' => 'staff', 'employee_id' => 'E1', 'extra_roles_present' => 1, 'extra_roles' => ['media']])
            ->assertRedirect(route('admin.users.index'));
        $staff = User::where('email', 's@x.com')->firstOrFail();
        $this->assertSame('staff', $staff->role);
        $this->assertFalse($staff->isAdmin());
        $this->assertTrue($staff->hasRole('media'));
        $this->actingAs($staff)->get(route('fee-schedules.create'))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.users.store'), $base + ['name' => 'دكتور', 'email' => 'f@x.com', 'role' => 'faculty', 'employee_id' => 'E2'])
            ->assertRedirect(route('admin.users.index'));
        $fac = User::where('email', 'f@x.com')->firstOrFail();
        $this->assertTrue($fac->hasRole('faculty'));
    }

    public function test_media_role_has_only_announcement_permission_and_form_lists_extras(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->assertSame(['announcements.manage'], Role::where('slug', 'media')->firstOrFail()->permissions->pluck('slug')->all());

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk()->assertSee('إعلامي')->assertSee('extra_roles[]', false);
    }
}
