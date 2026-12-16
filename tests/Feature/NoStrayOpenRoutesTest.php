<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NoStrayOpenRoutesTest extends TestCase
{
    use RefreshDatabase;

    /** كل مسار غير GET يجب أن يمر عبر auth (عدا الدخول/الخروج وكلمات المرور). */
    public function test_every_mutating_route_requires_authentication(): void
    {
        $open = [];
        foreach (Route::getRoutes() as $route) {
            $mutating = array_diff($route->methods(), ['GET', 'HEAD']);
            if (! $mutating) {
                continue;
            }
            $mw = $route->gatherMiddleware();
            $isAuth = collect($mw)->contains(fn ($m) => is_string($m) && (str_starts_with($m, 'auth') || $m === 'guest'));
            if (! $isAuth && ! in_array($route->uri(), ['login', 'logout', 'forgot-password', 'reset-password'], true)) {
                $open[] = implode('|', $mutating).' '.$route->uri();
            }
        }
        $this->assertSame([], $open, 'مسارات تعديل بلا مصادقة: '.implode(', ', $open));
    }

    public function test_guest_post_to_old_root_review_url_is_not_a_server_error(): void
    {
        $this->post('/1/review')->assertStatus(405);
    }
}
