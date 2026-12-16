<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** مراجعة أمنية: الصفحات المفتوحة للزائر محصورة في البوابة العامة وصفحات الدخول. */
class GuestAccessAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_reaches_only_the_public_portal_and_login(): void
    {
        $open = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || $route->uri() === '{fallbackPlaceholder}') {
                continue;
            }
            $url = '/'.ltrim(preg_replace('/\{[^}]+\}/', '1', $route->uri()), '/');
            if ($this->get($url)->getStatusCode() === 200) {
                $open[] = '/'.ltrim($route->uri(), '/');
            }
        }
        sort($open);
        $this->assertSame(['/', '/login', '/portal', '/portal/admission', '/portal/departments', '/up'], $open);
    }

    public function test_self_registration_is_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@x.com', 'password' => 'secret1', 'password_confirmation' => 'secret1', 'role' => 'admin'])->assertStatus(405);
        $this->assertDatabaseCount('users', 0);
        $this->get('/login')->assertOk()->assertDontSee('سجل الآن');
    }
}
