<?php

namespace Tests\Feature;

use App\Models\Guard;
use App\Models\GuardArms;
use App\Models\GuardTraining;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** อบรม อาวุธ และวันว่างของ รปภ. ใช้เลข id ธรรมดาใน URL จึงต้องตรวจบริษัททุกคำขอ */
class GuardSubPageIsolationTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private const DATES = ['title' => 'รายการใหม่', 'start_date' => '2026-12-01', 'end_date' => '2026-12-02', 'status' => 'completed'];

    private User $owner;
    private User $own;
    private User $colleague;
    private User $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก', [
            'create guard training', 'delete guard training', 'create guard arms', 'delete guard arms', 'create guard availability',
        ]);
        $this->own = $this->guardOf($this->owner);
        $this->colleague = $this->guardOf($this->owner);
        $this->foreign = $this->guardOf($this->makeOwner('เจ้าของ ข'));
        $this->actingAs($this->owner);
    }

    private function guardOf(User $company): User
    {
        $user = $this->makeAccount('รปภ. ทดสอบ', 'security guard', (int) $company->id);
        Guard::forceCreate(['user_id' => $user->id, 'parent_id' => $company->id, 'guard_id' => 1]);

        return $user;
    }

    private function record(string $class, User $guard): int
    {
        return (int) $class::forceCreate(['user_id' => $guard->id] + array_diff_key(
            self::DATES,
            $class === GuardArms::class ? ['status' => 1] : []
        ))->id;
    }

    public function test_forms_open_only_for_own_guards(): void
    {
        foreach (['training', 'arms', 'availability'] as $page) {
            $this->get(route("guard.{$page}.create", $this->own->id))->assertOk();
            $this->get(route("guard.{$page}.create", $this->foreign->id))->assertNotFound();
        }
    }

    public function test_forms_need_the_create_permission(): void
    {
        $viewer = $this->makeAccount('ผู้ดู', 'employee', (int) $this->owner->id);

        foreach (['training', 'arms', 'availability'] as $page) {
            $this->actingAs($viewer)->get(route("guard.{$page}.create", $this->own->id))
                ->assertRedirect()->assertSessionHas('error');
        }
    }

    public function test_saving_works_only_for_own_guards(): void
    {
        foreach (['training' => GuardTraining::class, 'arms' => GuardArms::class] as $page => $class) {
            $this->post(route("guard.{$page}.store", $this->own->id), self::DATES)->assertSessionHas('success');
            $this->post(route("guard.{$page}.store", $this->foreign->id), self::DATES)->assertNotFound();
            $this->assertSame(1, $class::where('user_id', $this->own->id)->count());
            $this->assertSame(0, $class::where('user_id', $this->foreign->id)->count());
        }
    }

    public function test_availability_is_saved_only_for_own_guards(): void
    {
        $day = array_key_first(Guard::$days);
        $form = ['availability' => [$day => ['start_time' => '08:00', 'end_time' => '16:00']]];

        $this->post(route('guard.availability.store', $this->own->id), $form)->assertSessionHas('success');
        $this->post(route('guard.availability.store', $this->foreign->id), $form)->assertNotFound();

        $this->assertNotEmpty(Guard::where('user_id', $this->own->id)->value('availability'));
        $this->assertEmpty(Guard::where('user_id', $this->foreign->id)->value('availability'));
    }

    public function test_delete_needs_own_guard_and_a_record_of_that_guard(): void
    {
        foreach (['training' => GuardTraining::class, 'arms' => GuardArms::class] as $page => $class) {
            $foreignRecord = $this->record($class, $this->foreign);
            $colleagueRecord = $this->record($class, $this->colleague);
            $ownRecord = $this->record($class, $this->own);

            $this->delete(route("guard.{$page}.destroy", [$this->foreign->id, $foreignRecord]))->assertNotFound();
            // ใส่ รปภ. ของตัวเองใน URL แต่ใช้เลขรายการของคนอื่น
            $this->delete(route("guard.{$page}.destroy", [$this->own->id, $foreignRecord]))->assertNotFound();
            $this->delete(route("guard.{$page}.destroy", [$this->own->id, $colleagueRecord]))->assertNotFound();
            $this->delete(route("guard.{$page}.destroy", [$this->own->id, $ownRecord]))->assertSessionHas('success');

            $this->assertSame([$foreignRecord, $colleagueRecord], $class::whereIn('id', [$foreignRecord, $colleagueRecord, $ownRecord])
                ->orderBy('id')->pluck('id')->all());
        }
    }
}
