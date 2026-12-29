<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** AUTH-12: บันทึกข้อมูลบัญชีแล้วการเชื่อม LINE ต้องไม่หลุดหรือถูกเปลี่ยน */
class AccountProfileTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    public function test_saving_the_profile_keeps_the_line_link(): void
    {
        $user = $this->makeOwner('ชื่อเดิม');
        $user->forceFill(['line_user_id' => 'U-linked'])->save();
        $form = ['name' => 'ชื่อใหม่', 'email' => $user->email, 'phone_number' => '0811111111'];

        $this->actingAs($user)->post(route('setting.account'), $form)->assertSessionHas('success');
        $this->assertSame(['ชื่อใหม่', '0811111111', 'U-linked'], array_values($user->fresh()->only(['name', 'phone_number', 'line_user_id'])));

        // เชื่อม LINE ได้จากขั้นตอนยืนยันกับ LINE เท่านั้น ส่งค่ามาในฟอร์มไม่มีผล
        $this->post(route('setting.account'), $form + ['line_user_id' => 'U-other'])->assertSessionHas('success');
        $this->assertSame('U-linked', $user->fresh()->line_user_id);
    }
}
