<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = array(
            array(
                'name' => "user",
                'guard_name' => 'web',
            ),
            array(
                'name' => "Super Admin",
                'guard_name' => 'web',
            ),
            array(
                'name' => "guest",
                'guard_name' => 'web',
            ),

        );
        foreach ($roles as $role) {
            $user = Role::updateOrCreate($role);
        }
    }
}
