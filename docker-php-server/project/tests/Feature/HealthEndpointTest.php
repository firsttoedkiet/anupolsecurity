<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * TOR SYS-19: /up health endpoint — public, ไม่ redirect, ตอบ 200/503 ตามผลตรวจ db+storage
 */
class HealthEndpointTest extends TestCase
{
    public function test_up_returns_ok_when_healthy(): void
    {
        $response = $this->getJson('/up');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.db', true)
            ->assertJsonPath('checks.storage', true);
    }

    public function test_up_returns_503_when_database_down(): void
    {
        config(['database.connections.mysql.host' => '203.0.113.1', 'database.connections.mysql.connectTimeout' => 1]);
        DB::purge('mysql');

        try {
            $this->getJson('/up')->assertStatus(503)->assertJsonPath('status', 'degraded');
        } finally {
            config(['database.connections.mysql.host' => env('DB_HOST', '127.0.0.1')]);
            DB::purge('mysql');
        }
    }

    public function test_up_is_reachable_without_auth(): void
    {
        // guest ล้วน — ห้าม redirect ไป login (healthcheck ยิงจาก container ไม่มี session)
        $this->get('/up')->assertOk();
    }
}
