<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AcademicFixtures;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase, AcademicFixtures;

    private function make(array $a = []): Announcement
    {
        return Announcement::create($a + ['title' => 'عنوان', 'body' => 'نص', 'audience' => 'all', 'is_published' => true]);
    }

    public function test_admin_creates_edits_and_deletes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('announcements.store'), ['title' => 'بدء التسجيل', 'body' => 'نص', 'audience' => 'student', 'is_published' => 1])
            ->assertRedirect(route('announcements.index'));
        $a = Announcement::firstOrFail();
        $this->assertSame($admin->id, $a->created_by);
        $this->assertTrue($a->is_published);

        $this->put(route('announcements.update', $a), ['title' => 'معدّل', 'body' => 'نص', 'audience' => 'all'])->assertRedirect();
        $a->refresh();
        $this->assertSame('معدّل', $a->title);
        $this->assertFalse($a->is_published); // الصندوق غير محدد = مسودة

        $this->delete(route('announcements.destroy', $a))->assertRedirect();
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_non_admin_cannot_manage(): void
    {
        $this->setUpAcademic();
        [$user] = $this->makeStudent();
        $this->actingAs($user)->get(route('announcements.index'))->assertForbidden();
        $this->post(route('announcements.store'), ['title' => 'x', 'body' => 'y', 'audience' => 'all'])->assertForbidden();
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_validation_and_expiry_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('announcements.store'), ['title' => '', 'body' => 'y', 'audience' => 'x'])
            ->assertSessionHasErrors(['title', 'audience']);
        $this->post(route('announcements.store'), ['title' => 't', 'body' => 'y', 'audience' => 'all', 'publish_at' => '2026-12-10 10:00', 'expires_at' => '2026-12-01 10:00'])
            ->assertSessionHasErrors('expires_at');
    }

    public function test_visibility_by_audience_draft_schedule_and_expiry(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $this->make(['title' => 'للجميع']);
        $this->make(['title' => 'للطلاب', 'audience' => 'student']);
        $this->make(['title' => 'للموظفين', 'audience' => 'staff']);
        $this->make(['title' => 'مسودة', 'is_published' => false]);
        $this->make(['title' => 'مجدول', 'publish_at' => now()->addDay()]);
        $this->make(['title' => 'منتهٍ', 'expires_at' => now()->subMinute()]);

        $this->actingAs($student)->get(route('news.index'))->assertOk()
            ->assertSee('للجميع')->assertSee('للطلاب')
            ->assertDontSee('للموظفين')->assertDontSee('مسودة')->assertDontSee('مجدول')->assertDontSee('منتهٍ');
    }

    public function test_dashboard_shows_announcements_and_sidebar_link(): void
    {
        $this->setUpAcademic();
        [$student] = $this->makeStudent();
        $this->make(['title' => 'موعد الاختبارات']);
        $html = $this->actingAs($student)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('موعد الاختبارات', $html);
        $this->assertStringContainsString(route('news.index'), $html);
        $this->assertStringNotContainsString(route('announcements.index'), $html);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee(route('announcements.index'), false);
    }

    public function test_migration_rolls_back(): void
    {
        $m = require database_path('migrations/2026_11_27_000000_create_announcements_table.php');
        $m->down();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('announcements'));
        $m->up();
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('announcements'));
    }
}
