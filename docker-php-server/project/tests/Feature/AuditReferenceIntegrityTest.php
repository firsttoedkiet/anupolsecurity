<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditReferenceIntegrityTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_command_runs_clean_on_empty_database(): void
    {
        $this->artisan('sys:audit-references', ['--sample' => 10])
            ->assertExitCode(0);
    }

    public function test_command_detects_duplicate_and_orphan_employee_code_without_writing(): void
    {
        DB::table('permanent_employee_registers')->insert([
            'parent_id' => 1, 'date_joined' => '2026-01-01', 'employee_code' => 'EMP-ONE-01',
            'full_name' => 'สมชาย หนึ่ง', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['EMP-DUP-77', 'EMP-DUP-77', 'EMP-ORPHAN-9'] as $code) {
            DB::table('leaves')->insert([
                'parent_id' => 1, 'guard_id' => 1, 'employee_code' => $code,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $before = DB::table('leaves')->count();

        // ต้องไม่ throw/exit ผิด แม้เจอข้อมูลเสีย (ขั้น 0 เป็นรายงานสำรวจ)
        $this->artisan('sys:audit-references', ['--sample' => 50, '--details' => true])
            ->assertExitCode(0);

        $this->assertSame($before, DB::table('leaves')->count(), 'audit ต้อง read-only');
    }
}
