<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AuditSeeder extends Seeder
{
    public function run(): void
    {
        $auditUser = User::firstOrCreate(
            ['email' => 'audit@example.com'],
            [
                'name' => 'Audit User',
                'password' => Hash::make('password'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );

        $auditRole = Role::where('slug', 'audit')->first();

        if ($auditRole && ! $auditUser->roles()->where('role_id', $auditRole->id)->exists()) {
            $auditUser->roles()->attach($auditRole->id);
        }
    }
}
