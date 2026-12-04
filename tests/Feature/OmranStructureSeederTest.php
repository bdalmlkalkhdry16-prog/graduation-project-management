<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Program;
use App\Models\Specialization;
use Database\Seeders\OmranStructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OmranStructureSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_structure_matches_college_rules_and_is_idempotent(): void
    {
        $this->seed(OmranStructureSeeder::class);
        $this->seed(OmranStructureSeeder::class);

        $this->assertSame(3, Department::count());
        $this->assertSame(6, Specialization::count());
        $this->assertSame(9, Program::count());

        foreach (['ACC', 'ITE', 'GRA'] as $code) {
            $spec = Specialization::where('code', $code)->firstOrFail();
            $this->assertEqualsCanonicalizing(['bachelor', 'diploma'], $spec->allowedLevels());
            $this->assertSame(4, $spec->programs()->where('level', 'bachelor')->firstOrFail()->levels()->count());
            $this->assertSame(3, $spec->programs()->where('level', 'diploma')->firstOrFail()->levels()->count());
        }
        foreach (['PHA', 'NUR', 'MID'] as $code) {
            $spec = Specialization::where('code', $code)->firstOrFail();
            $this->assertSame(['diploma'], $spec->allowedLevels());
            $this->assertSame(1, $spec->programs()->count());
            $this->assertSame(3, $spec->programs()->first()->levels()->count());
        }
        $this->assertNotNull(Specialization::where('name_ar', 'القبالة والتوليد')->first());
    }

    public function test_colleges_are_gone_from_admin_ui(): void
    {
        $this->seed(OmranStructureSeeder::class);
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $html = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString('/admin/colleges', $html);
        $this->get('/admin/colleges')->assertNotFound();
        $this->get(route('admin.departments.index'))->assertOk()->assertDontSee('الكلية</th>', false);
        $this->get(route('admin.specializations.index'))->assertOk()->assertSee('دبلوم 3 سنوات');
    }
}
