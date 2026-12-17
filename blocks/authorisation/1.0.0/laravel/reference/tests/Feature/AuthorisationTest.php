<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorisationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_reset_and_roles(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk();
        $this->post(route('verification.send'))->assertRedirect();
        $verification = Notification::sent($user, VerifyEmail::class)->sole();
        $this->get($verification->toMail($user)->actionUrl)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        auth()->logout();
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();
        $reset = Notification::sent($user, ResetPassword::class)->sole();
        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => $reset->token,
            'password' => 'New-Test-Passphrase-2!',
            'password_confirmation' => 'New-Test-Passphrase-2!',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('New-Test-Passphrase-2!', $user->fresh()->password));
        foreach (['admin', 'editor', 'customer'] as $name) {
            $this->assertTrue(Role::findByName($name, 'web')->exists);
        }
        $this->assertFalse($user->hasRole('admin'));
    }
}
