<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AcademicFixtures;
use Tests\TestCase;

class AdminUsersIndexTest extends TestCase
{
    use RefreshDatabase, AcademicFixtures;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'name' => 'مدير النظام']);
    }

    public function test_search_ignores_arabic_letter_variants_and_matches_multiple_words(): void
    {
        $this->setUpAcademic();
        $this->actingAs($this->admin());
        User::factory()->create(['role' => 'staff', 'name' => 'أحمد إبراهيم المقطري', 'email' => 'a1@x.com']);
        User::factory()->create(['role' => 'staff', 'name' => 'أحمد سالم العمراني', 'email' => 'a2@x.com']);

        $this->get(route('admin.users.index', ['search' => 'احمد ابراهيم']))->assertOk()->assertSee('أحمد إبراهيم المقطري')->assertDontSee('أحمد سالم العمراني');
        $this->get(route('admin.users.index', ['search' => 'المقطري احمد']))->assertSee('أحمد إبراهيم المقطري')->assertDontSee('العمراني');
        $this->get(route('admin.users.index', ['search' => 'zzz-none']))->assertSee('لا توجد نتائج مطابقة');
    }

    public function test_search_by_student_number_employee_id_and_phone(): void
    {
        $this->setUpAcademic();
        [$student, $profile] = $this->makeStudent('طالب البحث');
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'موظف الوظيفي', 'employee_id' => 'EMP-777', 'phone' => '777123456']);
        $this->actingAs($this->admin());

        $this->get(route('admin.users.index', ['search' => $profile->number_student]))->assertSee('طالب البحث')->assertDontSee('موظف الوظيفي');
        $this->get(route('admin.users.index', ['search' => 'EMP-777']))->assertSee('موظف الوظيفي');
        $this->get(route('admin.users.index', ['search' => '777123']))->assertSee('موظف الوظيفي');
    }

    public function test_role_filter_covers_extra_roles_and_status_filter(): void
    {
        $this->setUpAcademic();
        $media = User::factory()->create(['role' => 'staff', 'name' => 'الإعلامي فلان', 'is_active' => true]);
        $media->newRoles()->attach(Role::where('slug', 'media')->first());
        $off = User::factory()->create(['role' => 'staff', 'name' => 'المعطل فلان', 'is_active' => false]);
        $this->actingAs($this->admin());

        $this->get(route('admin.users.index', ['role' => 'media']))->assertSee('الإعلامي فلان')->assertDontSee('المعطل فلان');
        $this->get(route('admin.users.index', ['is_active' => '0']))->assertSee('المعطل فلان')->assertDontSee('الإعلامي فلان');
    }

    public function test_pagination_keeps_filters(): void
    {
        $this->setUpAcademic();
        User::factory()->count(20)->create(['role' => 'staff', 'is_active' => true]);
        $this->actingAs($this->admin());
        $html = $this->get(route('admin.users.index', ['is_active' => '1', 'sort' => 'name']))->assertOk()->getContent();
        $this->assertStringContainsString('is_active=1', $html);
        $this->assertStringContainsString('sort=name', $html);
        $this->assertStringContainsString('page=2', $html);
    }

    public function test_index_shows_all_roles_stats_and_cannot_act_on_self(): void
    {
        $this->setUpAcademic();
        $media = User::factory()->create(['role' => 'student', 'name' => 'طالب إعلامي']);
        $media->newRoles()->attach([Role::where('slug', 'student')->first()->id, Role::where('slug', 'media')->first()->id]);
        $admin = $this->admin();
        $html = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('إجمالي المستخدمين')->getContent();
        $this->assertStringContainsString('إعلامي', $html);
        $this->assertSame(User::count() - 1, substr_count($html, 'title="حذف"')); // لا حذف/تعطيل للمستخدم نفسه
        $this->assertSame(User::count() - 1, substr_count($html, 'onclick="return confirm(\'تغيير حالة المستخدم؟\')"'));
    }

    public function test_show_page_displays_profile_and_roles(): void
    {
        $this->setUpAcademic();
        [$student, $profile] = $this->makeStudent('طالب العرض');
        $student->newRoles()->attach(Role::where('slug', 'media')->first());
        $this->actingAs($this->admin())->get(route('admin.users.show', $student))->assertOk()
            ->assertSee($profile->number_student)->assertSee('الملف الأكاديمي للطالب')->assertSee('إعلامي');

        $staff = User::factory()->create(['role' => 'staff', 'employee_id' => 'EMP-9']);
        $this->get(route('admin.users.show', $staff))->assertOk()->assertSee('EMP-9')->assertDontSee('الملف الأكاديمي للطالب');
    }

    public function test_non_admin_cannot_open_the_page(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $this->actingAs($student)->get(route('admin.users.index'))->assertForbidden();
    }
}
