<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]
            ->forgetCachedPermissions();

        /*
        |--------------------------------------------------------------------------
        | Permissions
        |--------------------------------------------------------------------------
        */

        $permissions = [

            'view dashboard',

            'manage members',
            'manage contributions',
            'manage loans',
            'manage repayments',

            'view reports',

            'manage settings',
            'manage users',

            'approve loans',
            'disburse loans',
        ];

        foreach ($permissions as $permission) {

            Permission::firstOrCreate([
                'name' => $permission
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Roles
        |--------------------------------------------------------------------------
        */

        $admin = Role::firstOrCreate([
            'name' => 'admin'
        ]);

        $manager = Role::firstOrCreate([
            'name' => 'manager'
        ]);

        $treasurer = Role::firstOrCreate([
            'name' => 'treasurer'
        ]);

        $member = Role::firstOrCreate([
            'name' => 'member'
        ]);

        /*
        |--------------------------------------------------------------------------
        | Assign Permissions
        |--------------------------------------------------------------------------
        */

        $admin->syncPermissions(
            Permission::all()
        );

        $manager->syncPermissions([
            'view dashboard',
            'manage members',
            'manage loans',
            'approve loans',
            'view reports',
        ]);

        $treasurer->syncPermissions([
            'view dashboard',
            'manage contributions',
            'manage repayments',
            'disburse loans',
            'view reports',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Admin User
        |--------------------------------------------------------------------------
        */

        $user = User::where(
            'email',
            'admin@chama.test'
        )->first();

        if ($user) {

            $user->syncRoles([
                'admin'
            ]);
        }
    }
}
