<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AcademicFixtures;
use Tests\TestCase;

class HelpGuideTest extends TestCase
{
    use RefreshDatabase, AcademicFixtures;

    public function test_each_role_sees_its_own_guide_section_only(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $this->actingAs($student)->get(route('help'))->assertOk()
            ->assertSee('🎓 الطالب')->assertDontSee('📝 الكنترول')->assertDontSee('👑 المدير')->assertDontSee('💰 المحاسب');

        $control = User::factory()->create(['role' => 'staff']);
        $control->newRoles()->attach(Role::where('slug', 'control')->first());
        $this->actingAs($control)->get(route('help'))->assertOk()
            ->assertSee('📝 الكنترول')->assertDontSee('🎓 الطالب')->assertDontSee('💰 المحاسب');
    }

    public function test_extra_role_adds_its_section_and_admin_sees_all(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $student->newRoles()->attach(Role::where('slug', 'media')->first());
        $this->actingAs($student)->get(route('help'))->assertOk()->assertSee('🎓 الطالب')->assertSee('📣 الإعلامي');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('help'))->assertOk()
            ->assertSee('👑 المدير')->assertSee('💰 المحاسب')->assertSee('📝 الكنترول')->assertSee('🛎️ موظف البوابة الإلكترونية')->assertSee('🏛️ الشؤون الأكاديمية');
    }
}
