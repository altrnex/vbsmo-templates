<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['admin', 'editor', 'customer'] as $name) {
            Role::findOrCreate($name, 'web');
        }

        if (Schema::hasColumn('users', 'is_admin')) {
            User::where('is_admin', true)->eachById(fn (User $user) => $user->assignRole('admin'));
        }
    }
};
