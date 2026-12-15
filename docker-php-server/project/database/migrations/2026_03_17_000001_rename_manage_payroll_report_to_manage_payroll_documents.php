<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $tableNames = config('permission.table_names');
        $table = $tableNames['permissions'] ?? 'permissions';

        DB::table($table)
            ->where('name', 'manage payroll report')
            ->where('guard_name', 'web')
            ->update(['name' => 'manage payroll documents']);

        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
        $tableNames = config('permission.table_names');
        $table = $tableNames['permissions'] ?? 'permissions';

        DB::table($table)
            ->where('name', 'manage payroll documents')
            ->where('guard_name', 'web')
            ->update(['name' => 'manage payroll report']);

        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
