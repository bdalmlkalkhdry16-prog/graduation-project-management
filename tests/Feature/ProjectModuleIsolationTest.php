<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AcademicFixtures;
use Tests\TestCase;

class ProjectModuleIsolationTest extends TestCase
{
    use RefreshDatabase, AcademicFixtures;

    public static function outsiders(): array
    {
        return [['staff'], ['student_affairs'], ['accountant'], ['control'], ['eservices_officer']];
    }

    /** @dataProvider outsiders */
    public function test_staff_roles_cannot_see_or_create_graduation_projects(string $slug): void
    {
        $this->setUpAcademic();
        $user = User::factory()->create(['role' => 'staff']);
        $user->newRoles()->attach(Role::where('slug', $slug)->first());
        $project = Project::factory()->create();

        $this->actingAs($user);
        foreach (['projects.index', 'projects.create', 'projects.create_idea', 'development-requests.index', 'evaluations.index', 'projects.archive'] as $r) {
            $this->get(route($r))->assertForbidden();
        }
        $this->get(route('projects.show', $project))->assertForbidden();
        $this->post(route('projects.store'), ['title_ar' => 'x'])->assertForbidden();
        $this->assertSame(1, Project::count());
    }

    public function test_the_three_project_parties_still_reach_the_module(): void
    {
        $this->setUpAcademic();
        $project = Project::factory()->create();
        [$student] = $this->makeStudent();
        $supervisor = User::factory()->supervisor()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([$student, $supervisor, $admin] as $u) {
            $this->actingAs($u)->get(route('projects.index'))->assertOk();
            $this->get(route('evaluations.index'))->assertOk();
        }
        $this->actingAs($admin)->get(route('projects.show', $project))->assertOk();
    }
}
