<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_bootstrapped_admin_can_open_dashboard(): void
    {
        $user = User::whereEmail(config('admin.email'))->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue($user->hasRole('admin'));
        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_ordinary_user_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }
}
