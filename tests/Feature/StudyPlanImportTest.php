<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Specialization;
use App\Models\StudyPlan;
use App\Models\User;
use Database\Seeders\OmranStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudyPlanImportTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $body): UploadedFile
    {
        $h = "specialization_code,program_type,level_number,course_code,name_ar,credit_hours,is_mandatory\n";

        return UploadedFile::fake()->createWithContent('plan.csv', "\xEF\xBB\xBF".$h.$body);
    }

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(OmranStructureSeeder::class);

        return User::factory()->create(['role' => 'admin']);
    }

    public function test_imports_courses_into_both_programs_and_is_idempotent(): void
    {
        $this->actingAs($this->admin());
        $body = "ACC,bachelor,1,ACC101,مبادئ المحاسبة,3,1\nACC,دبلوم,1,ACC101,مبادئ المحاسبة,3,1\nACC,bachelor,2,ACC201,المحاسبة المتوسطة,3,\n";

        $this->post(route('academic.import.store'), ['file' => $this->csv($body)])->assertRedirect(route('academic.import.create'))->assertSessionHas('success');
        $this->assertSame(2, Course::count());
        $this->assertSame(3, StudyPlan::count());

        $this->post(route('academic.import.store'), ['file' => $this->csv($body)])->assertSessionHas('success');
        $this->assertSame(2, Course::count());
        $this->assertSame(3, StudyPlan::count());
    }

    public function test_any_bad_row_cancels_everything(): void
    {
        $this->actingAs($this->admin());
        $body = "ACC,bachelor,1,ACC101,مبادئ المحاسبة,3,1\nPHA,bachelor,1,PHA101,علم الأدوية,3,1\nACC,diploma,4,ACC401,خطأ,3,1\nXXX,diploma,1,X1,خطأ,3,1\n";

        $this->post(route('academic.import.store'), ['file' => $this->csv($body)])->assertSessionHas('import_errors', fn ($e) => count($e) === 3);
        $this->assertSame(0, Course::count());
        $this->assertSame(0, StudyPlan::count());
    }

    public function test_course_code_of_another_specialization_is_rejected(): void
    {
        $this->actingAs($this->admin());
        Course::create(['specialization_id' => Specialization::where('code', 'PHA')->first()->id, 'code' => 'C1', 'name_ar' => 'س', 'credit_hours' => 3]);

        $this->post(route('academic.import.store'), ['file' => $this->csv("ACC,bachelor,1,C1,س,3,1\n")])->assertSessionHas('import_errors');
        $this->assertSame(0, StudyPlan::count());
    }

    public function test_page_template_and_permission(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('academic.import.create'))->assertOk()->assertSee('تنزيل نموذج الملف');
        $this->get(route('academic.import.template'))->assertOk()->assertHeader('Content-Disposition');

        $student = User::factory()->student()->create();
        $this->actingAs($student)->get(route('academic.import.create'))->assertForbidden();
    }
}
