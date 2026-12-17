<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $email = config('admin.email');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set ADMIN_EMAIL before running the Admin migration.');
        }

        DB::transaction(function () use ($email) {
            $user = User::whereEmail($email)->lockForUpdate()->first();
            if ($user && $user->hasVerifiedEmail() && $user->hasRole('admin')) {
                return;
            }
            if ($user && ! $user->hasVerifiedEmail()) {
                throw new RuntimeException('Verify the existing ADMIN_EMAIL account before granting access.');
            }
            if (! $user) {
                $user = new User(['name' => 'Administrator', 'email' => $email, 'password' => Str::random(64)]);
                $user->markEmailAsVerified();
            }
            $user->assignRole('admin');
            if (Password::sendResetLink(['email' => $email]) !== Password::RESET_LINK_SENT) {
                throw new RuntimeException('Unable to send the administrator password reset email.');
            }
        });
    }
};
