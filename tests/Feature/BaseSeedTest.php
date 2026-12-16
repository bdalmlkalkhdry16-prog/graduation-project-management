<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BaseSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_base_seed_has_only_admin_and_clean_structure(): void
    {
        $this->seed();
        $this->assertSame(1, User::count());
        $admin = User::firstOrFail();
        $this->assertSame('admin@graduation.com', $admin->email);
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertSame(6, \App\Models\Specialization::count());
        $this->assertSame(0, \App\Models\Project::count());
    }

    public function test_seeding_again_never_changes_admin_email_or_password(): void
    {
        $this->seed();
        User::firstOrFail()->update(['password' => Hash::make('my-own-password')]);
        $this->seed();
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('my-own-password', User::firstOrFail()->password));
    }
}
