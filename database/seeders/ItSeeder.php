<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ItSeeder extends Seeder
{
    public function run(): void
    {
        $itUser = User::firstOrCreate(
            ['email' => 'it@example.com'],
            [
                'name' => 'IT User',
                'password' => Hash::make('password'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );

        $itRole = Role::where('slug', 'it')->first();

        if ($itRole && ! $itUser->roles()->where('role_id', $itRole->id)->exists()) {
            $itUser->roles()->attach($itRole->id);
        }
    }
}
