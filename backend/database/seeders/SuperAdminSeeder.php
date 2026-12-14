<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@inventory.test'],
            [
                'name' => 'SaaS Super Admin',
                'password' => Hash::make('ChangeMe123!'),
                'status' => 'active',
            ]
        );

        $user->is_super_admin = true;
        $user->status = 'active';
        $user->save();

        // Platform roles are bound to team 0 (no company), tenant roles to tenant ids.
        setPermissionsTeamId(0);
        $superAdminRole = Role::findByName('super_admin', 'sanctum');
        $user->unsetRelation('roles');
        if (! $user->hasRole($superAdminRole)) {
            $user->assignRole($superAdminRole);
        }
    }
}
