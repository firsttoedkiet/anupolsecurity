<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $tableNames = config('permission.table_names');
        $table = $tableNames['permissions'] ?? 'permissions';

        $duplicates = DB::table($table)
            ->select('name', 'guard_name', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
            ->whereIn('name', [
                'manage daily incident report',
                'create daily incident report',
                'edit daily incident report',
                'delete daily incident report',
            ])
            ->where('guard_name', 'web')
            ->groupBy('name', 'guard_name')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicates as $d) {
            $idsToDelete = DB::table($table)
                ->where('name', $d->name)
                ->where('guard_name', $d->guard_name)
                ->where('id', '!=', $d->keep_id)
                ->pluck('id');

            foreach ($idsToDelete as $dupId) {
                DB::table('role_has_permissions')->where('permission_id', $dupId)->delete();
                DB::table('model_has_permissions')->where('permission_id', $dupId)->delete();
                DB::table($table)->where('id', $dupId)->delete();
            }
        }

        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
    }
};
