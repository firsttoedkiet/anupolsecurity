<?php

namespace Tests\Feature;

use App\Http\Controllers\Marketing\RoleHandoverController;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Marketing\DocumentSequenceService;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarketingWave0FoundationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settings_by_id_sets_recaptcha_keys_without_swap(): void
    {
        $parentId = 999991;
        DB::table('settings')->insert([
            [
                'name' => 'recaptcha_key',
                'value' => 'test-site-key-123',
                'type' => 'general',
                'parent_id' => $parentId,
            ],
            [
                'name' => 'recaptcha_secret',
                'value' => 'test-secret-key-456',
                'type' => 'general',
                'parent_id' => $parentId,
            ],
        ]);

        settingsById($parentId);

        $this->assertSame('test-secret-key-456', config('captcha.secret'));
        $this->assertSame('test-site-key-123', config('captcha.sitekey'));
    }

    public function test_stock_requisition_fillable_contains_client_location_id(): void
    {
        $model = new StockRequisition();
        $this->assertContains('client_location_id', $model->getFillable());
    }

    public function test_document_sequence_service_is_sequential_and_persistent(): void
    {
        if (!Schema::hasTable('document_sequences')) {
            $this->markTestSkipped('document_sequences table not migrated yet.');
        }

        $service = app(DocumentSequenceService::class);
        $parentId = 999992;

        $first = $service->nextNumber($parentId, 'quotation_test', 'QT', '2569');
        $second = $service->nextNumber($parentId, 'quotation_test', 'QT', '2569');

        $this->assertSame('QT-2569-0001', $first);
        $this->assertSame('QT-2569-0002', $second);

        $row = DB::table('document_sequences')
            ->where('parent_id', $parentId)
            ->where('doc_type', 'quotation_test')
            ->where('period_key', '2569')
            ->first();

        $this->assertNotNull($row);
        $this->assertSame(2, (int) $row->last_number);
    }

    public function test_user_notification_service_send_read_and_deep_link(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            $this->markTestSkipped('user_notifications table not migrated yet.');
        }

        $user = User::query()->where('type', 'owner')->first() ?? User::query()->first();
        if (!$user) {
            $this->markTestSkipped('No user available in database.');
        }

        $parentId = method_exists($user, 'parentId') ? (int) $user->parentId() : (int) ($user->parent_id ?: $user->id);
        $service = app(UserNotificationService::class);

        $notif = $service->sendToUser(
            $parentId,
            (int) $user->id,
            'marketing_test',
            'Test Quotation Alert',
            'Body text',
            '/marketing/handover',
            'quotations',
            123
        );

        $this->assertInstanceOf(UserNotification::class, $notif);
        $this->assertSame('/marketing/handover', $notif->action_url);

        $unread = $service->unreadForUser($user, 50);
        $this->assertTrue($unread->contains('id', $notif->id));

        $marked = $service->markRead((int) $notif->id, $user);
        $this->assertTrue($marked);

        $notif->refresh();
        $this->assertNotNull($notif->read_at);
    }

    public function test_role_handover_controller_index_and_reassign(): void
    {
        if (!Schema::hasTable('quotations') || !Schema::hasColumn('quotations', 'assigned_role_id')) {
            $this->markTestSkipped('quotations.assigned_role_id column not migrated yet.');
        }

        $owner = User::query()->where('type', 'owner')->first()
            ?? User::query()->where('type', 'super admin')->first();
        $role = Role::query()->where('guard_name', 'web')->first();

        if (!$owner || !$role) {
            $this->markTestSkipped('Missing owner user or web role.');
        }

        $parentId = method_exists($owner, 'parentId') ? (int) $owner->parentId() : (int) ($owner->parent_id ?: $owner->id);
        $quotation = DB::table('quotations')->where('parent_id', $parentId)->first();
        if (!$quotation) {
            $quotationId = DB::table('quotations')->insertGetId([
                'parent_id' => $parentId,
                'client_id' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $quotation = DB::table('quotations')->where('id', $quotationId)->first();
        }

        $this->actingAs($owner);

        $controller = app(RoleHandoverController::class);
        $view = $controller->index(Request::create('/marketing/handover', 'GET', [
            'doc_type' => 'quotations',
        ]));

        $this->assertSame('marketing.handover.index', $view->name());

        $reassignRequest = Request::create('/marketing/handover/reassign', 'POST', [
            'doc_type' => 'quotations',
            'to_role_id' => $role->id,
            'document_ids' => [$quotation->id],
        ]);
        $reassignRequest->setUserResolver(fn () => $owner);

        $response = $controller->reassign($reassignRequest);
        $this->assertSame(302, $response->getStatusCode());

        $updated = DB::table('quotations')->where('id', $quotation->id)->first();
        $this->assertSame((int) $role->id, (int) $updated->assigned_role_id);
    }
}
