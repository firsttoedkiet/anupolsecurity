<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up()
    {
        $permissions = [
            'manage daily incident report',
            'create daily incident report',
            'edit daily incident report',
            'delete daily incident report',
        ];

        foreach ($permissions as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        $roleNames = ['owner', 'manager'];
        foreach ($roleNames as $roleName) {
            $roles = DB::table('roles')->where('name', $roleName)->get();
            foreach ($roles as $role) {
                foreach ($permissions as $permName) {
                    $perm = DB::table('permissions')->where('name', $permName)->where('guard_name', 'web')->first();
                    if ($perm) {
                        $exists = DB::table('role_has_permissions')
                            ->where('permission_id', $perm->id)
                            ->where('role_id', $role->id)
                            ->exists();
                        if (!$exists) {
                            DB::table('role_has_permissions')->insert([
                                'permission_id' => $perm->id,
                                'role_id' => $role->id,
                            ]);
                        }
                    }
                }
            }
        }
    }

    public function down()
    {
        //
    }
};
