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

        $user = User::firstOrNew(['email' => $email]);
        if ($user->exists && ($user->hasVerifiedEmail() || $user->hasRole('admin'))) {
            $user->assignRole('admin');
            return;
        }

        if (! $user->exists) {
            $user->name = 'Administrator';
        }
        $user->password = Str::random(64);
        $user->setRememberToken(Str::random(60));
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->getKey())->delete();
        }

        try {
            $status = Password::sendResetLink(['email' => $email]);
            if (! in_array($status, [Password::RESET_LINK_SENT, Password::RESET_THROTTLED], true)) {
                throw new RuntimeException('Unable to send the administrator password reset email.');
            }
        } catch (Throwable $error) {
            Password::deleteToken($user);
            throw $error;
        }

        $user->markEmailAsVerified();
        $user->assignRole('admin');
    }
};
