<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Support\AcademicFixtures;
use Tests\TestCase;

/**
 * مراجعة شاملة: لكل دور نزور كل صفحات GET بلا معاملات.
 * - لا تُقبل أخطاء الخادم (500) في أي صفحة لأي دور.
 * - كل رابط في القائمة الجانبية يجب أن يفتح (200) لصاحبه.
 */
class RoleCrawlTest extends TestCase
{
    use RefreshDatabase, AcademicFixtures;

    /** @return array<string, array{0:string,1:string}> دور => [slug, legacy state] */
    public static function roles(): array
    {
        return [
            'admin' => ['admin', 'admin'],
            'student' => ['student', 'student'],
            'supervisor' => ['faculty', 'supervisor'],
            'staff' => ['staff', 'staff'],
            'student_affairs' => ['student_affairs', 'staff'],
            'accountant' => ['accountant', 'staff'],
            'control' => ['control', 'staff'],
            'eservices_officer' => ['eservices_officer', 'staff'],
            'media' => ['media', 'student'],
            'academic_affairs' => ['academic_affairs', 'staff'],
            'hr_officer' => ['hr_officer', 'staff'],
        ];
    }

    private function actor(string $slug, string $state): User
    {
        if ($slug === 'student') {
            return $this->makeStudent()[0];
        }

        $user = User::factory()->create(['role' => $state]);
        $user->newRoles()->attach(\App\Models\Role::where('slug', $slug)->first());

        return $user;
    }

    private function simpleGetUris(): array
    {
        $skip = ['logout', 'login', 'register', 'password', 'storage', 'up', 'sanctum', 'export', 'download', 'pdf'];
        $uris = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || str_contains($route->uri(), '{')) {
                continue;
            }
            $uri = '/'.ltrim($route->uri(), '/');
            foreach ($skip as $s) {
                if (str_contains($uri, $s)) {
                    continue 2;
                }
            }
            $uris[] = $uri;
        }

        return array_values(array_unique($uris));
    }

    /** @dataProvider roles */
    public function test_no_page_returns_a_server_error_for_any_role(string $slug, string $state): void
    {
        $this->setUpAcademic();
        $user = $this->actor($slug, $state);
        $this->actingAs($user);
        $bad = [];
        foreach ($this->simpleGetUris() as $uri) {
            $status = $this->get($uri)->getStatusCode();
            if ($status >= 500) {
                $bad[] = "$status $uri";
            }
        }
        $this->assertSame([], $bad, "صفحات تنهار للدور $slug");
    }

    /** @dataProvider roles */
    public function test_every_sidebar_link_opens_for_its_owner(string $slug, string $state): void
    {
        $this->setUpAcademic();
        $user = $this->actor($slug, $state);
        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();
        $start = strpos($html, 'id="sidebar"');
        $end = strpos($html, 'Main Content', $start);
        $sidebar = substr($html, $start, $end - $start);
        preg_match_all('/href="(http[^"#]+)"/', $sidebar, $m);
        $bad = [];
        foreach (array_unique($m[1]) as $url) {
            $s = $this->get($url)->getStatusCode();
            if ($s !== 200) {
                $bad[] = "$s $url";
            }
        }
        $this->assertSame([], $bad, "روابط قائمة لا تفتح للدور $slug");
    }
}
