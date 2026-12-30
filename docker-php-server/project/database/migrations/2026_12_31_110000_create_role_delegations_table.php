<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Feedback #22: มอบหมายบทบาทชั่วคราว */
return new class extends Migration
{
    private const PERMISSIONS = ['manage role delegation', 'approve role delegation'];

    public function up(): void
    {
        if (! Schema::hasTable('role_delegations')) {
            Schema::create('role_delegations', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('parent_id');
                $table->unsignedBigInteger('delegator_id');
                $table->unsignedBigInteger('delegatee_id');
                $table->unsignedBigInteger('delegated_role_id');
                $table->unsignedBigInteger('leave_id')->nullable();
                // dateTime เพราะ timestamp ตัวแรกของ MariaDB อาจถูกเลื่อนเวลาเองทุกครั้งที่แก้แถว
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->string('status', 20)->default('pending_approval');
                $table->string('reason', 500)->nullable();
                $table->unsignedBigInteger('created_by');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->unsignedBigInteger('revoked_by')->nullable();
                $table->dateTime('revoked_at')->nullable();
                $table->string('revoke_reason', 255)->nullable();
                $table->timestamps();

                $table->index(['parent_id', 'delegatee_id', 'status', 'starts_at', 'ends_at'], 'rd_active_lookup_idx');
                $table->index(['parent_id', 'delegator_id', 'status'], 'rd_delegator_idx');
                $table->index(['status', 'ends_at'], 'rd_expiry_sweep_idx');
            });
        }

        // เริ่มที่เจ้าของบริษัทก่อน แล้วให้เจ้าของติ๊กให้บทบาทอื่นเอง
        $permissions = array_map(fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']), self::PERMISSIONS);
        foreach (Role::query()->whereIn('name', ['super admin', 'owner'])->where('guard_name', 'web')->get() as $role) {
            $role->givePermissionTo($permissions);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('role_delegations');
        Permission::query()->whereIn('name', self::PERMISSIONS)->get()->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
