<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * กระดิ่งแจ้งเตือน: อ่านแล้วต้องไม่หาย ล้างเฉพาะที่อ่าน และสถานะของแต่ละคนต้องแยกกัน
 */
class UserNotificationReadStateTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private User $first;
    private User $second;
    private UserNotificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->user('owner', 0);
        $this->first = $this->user('Bell Role', $this->owner->id);
        $this->second = $this->user('Bell Role', $this->owner->id);
        $this->service = app(UserNotificationService::class);
    }

    private function user(string $type, int $parentId): User
    {
        return User::forceCreate([
            'name' => 'Bell', 'email' => uniqid('bell-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
    }

    private function toRole(string $title, ?string $url = '/marketing/notifications/all'): UserNotification
    {
        return $this->service->sendToRole($this->owner->id, 'Bell Role', 'test', $title, null, $url);
    }

    private function toFirst(string $title): UserNotification
    {
        return $this->service->sendToUser($this->owner->id, $this->first->id, 'test', $title);
    }

    public function test_opening_a_notification_marks_it_read_for_that_user_only(): void
    {
        $notif = $this->toRole('งานของบทบาท');

        $this->actingAs($this->first)->get(route('marketing.notifications.open', $notif->id))
            ->assertRedirect('/marketing/notifications/all');

        $this->assertSame(0, $this->service->unreadCountForUser($this->first));
        $this->assertSame(1, $this->service->unreadCountForUser($this->second));
        $this->assertTrue($this->service->recentForUser($this->first)->contains('id', $notif->id));
        $this->actingAs($this->user('Other Role', $this->owner->id))
            ->get(route('marketing.notifications.open', $notif->id))->assertNotFound();
    }

    public function test_read_all_keeps_items_and_clear_removes_only_read_ones(): void
    {
        $role = $this->toRole('งานบทบาท');
        $mine = $this->toFirst('งานส่วนตัว');

        $this->actingAs($this->first)->postJson(route('marketing.notifications.read-all'))
            ->assertOk()->assertJson(['updated' => 2, 'unread_count' => 0]);
        $this->assertEqualsCanonicalizing([$role->id, $mine->id], $this->service->recentForUser($this->first)->modelKeys());
        $this->assertSame(1, $this->service->unreadCountForUser($this->second));

        $new = $this->toRole('งานใหม่');
        $this->postJson(route('marketing.notifications.clear-read'))
            ->assertOk()->assertJson(['updated' => 2, 'unread_count' => 1]);
        $this->assertSame([$new->id], $this->service->recentForUser($this->first)->modelKeys());
        $this->assertCount(2, $this->service->recentForUser($this->second));

        // ล้างออกจากกล่องแล้วยังดูย้อนหลังได้
        $this->get(route('marketing.notifications.all'))->assertOk()->assertSee('งานส่วนตัว')->assertSee('งานใหม่');
        $this->get(route('marketing.notifications.all', ['filter' => 'unread']))->assertOk()->assertViewHas(
            'notifications', fn ($page) => $page->getCollection()->modelKeys() === [$new->id]
        );
    }

    public function test_items_read_before_the_change_stay_read_for_the_whole_role(): void
    {
        $this->toRole('อ่านแล้วแบบเดิม')->update(['read_at' => now()]);

        foreach ([$this->first, $this->second] as $user) {
            $this->assertSame(0, $this->service->unreadCountForUser($user));
            $this->assertCount(1, $this->service->recentForUser($user));
        }
        $this->service->clearRead($this->first);
        $this->assertCount(0, $this->service->recentForUser($this->first));
        $this->assertCount(1, $this->service->recentForUser($this->second));
    }
}
