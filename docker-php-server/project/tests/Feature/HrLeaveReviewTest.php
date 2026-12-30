<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Leave;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HrLeaveReviewTest extends TestCase
{
    private array $people = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!str_starts_with(DB::connection()->getDatabaseName(), 'hr_e2e_')) {
            $this->markTestSkipped('Requires an isolated hr_e2e_ database with leave permissions.');
        }
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        Http::fake();
        Storage::fake('public');
        foreach (['owner','security guard','patrol','operations','hr','employee','manager','ceo','super admin','team leader'] as $type) {
            $id = DB::table('users')->insertGetId([
                'name'=>$type, 'email'=>uniqid().'@example.test', 'type'=>$type, 'password'=>'!',
                'parent_id'=>$this->people['owner']->id ?? 0, 'is_active'=>1, 'email_verified_at'=>now(),
            ]);
            $user = User::findOrFail($id);
            if (!in_array($type, ['security guard','employee'])) {
                $user->givePermissionTo('leave approve');
            }
            $this->people[$type] = $user;
        }
    }

    /** คำขอจริงเริ่มกระบวนการใหม่ทุกครั้ง ในเทสต์ต้องล้างผู้ใช้ที่ guard sanctum จำไว้จากคำขอก่อนหน้าเอง */
    public function actingAs($user, $guard = null)
    {
        $this->app['auth']->forgetGuards();

        return parent::actingAs($user, $guard);
    }

    private function submit(string $type, array $steps): Leave
    {
        $person = $this->people[$type];
        $this->actingAs($this->people['owner'])->post('/leave-routing', [
            'employee'=>$person->id, 'reviewers'=>array_map(fn ($s) => $this->people[$s]->id, $steps)
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($person->refresh()->leave_reviewers);
        $response = $this->actingAs($person)->postJson('/api/leave/submit', [
            'leave_type'=>'sick', 'leave_unit'=>'day','reason'=>'QA', 'start_date'=>'2027-01-10','end_date'=>'2027-01-10',
            'signature_applicant'=>'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=',
        ]);
        $response->assertOk();
        return Leave::where('guard_id', $person->id)->sole();
    }

    public function test_limit_reservation_and_release(): void
    {
        $guard=$this->people['security guard'];
        $data=['guard_id'=>$guard->id,'year'=>2027,'kind'=>'sick','days'=>1,'minutes_per_day'=>480,'notice_days'=>0];
        $this->actingAs($guard)->postJson('/leave-limits',$data)->assertForbidden();
        $this->actingAs($this->people['owner'])->post('/leave-limits',$data)->assertRedirect()->assertSessionHasNoErrors();
        $rule=DB::table('leave_limits')->where('guard_id',$guard->id)->first();
        $limits=app(\App\Services\LeaveLimits::class);
        $leave=$this->submit('security guard',['patrol','operations','hr']);
        $this->assertSame(0,$limits->remaining($rule));
        $this->postJson('/api/leave/submit',['leave_type'=>'sick','leave_unit'=>'day','reason'=>'QA','start_date'=>'2027-01-11','end_date'=>'2027-01-11',
            'signature_applicant'=>'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='])->assertJsonValidationErrors('end_date');
        $this->actingAs($this->people['patrol'])->putJson('/api/leave/'.$leave->id.'/reject',['rejection_reason'=>'QA'])->assertOk();
        $this->assertSame(480,$limits->remaining($rule));
    }

    public function test_company_holiday_charge_and_policy_boundaries(): void
    {
        $owner=$this->people['owner'];
        $person=$this->people['employee'];
        $this->actingAs($owner);
        $limits=app(\App\Services\LeaveLimits::class);
        $limits->configure($owner->id,$owner->id,[
            'guard_id'=>$person->id,'kind'=>'emergency_personal','year'=>2031,
            'minutes_per_day'=>480,'notice_days'=>7,'days'=>1,'skip_holidays'=>true,
        ]);
        $rule=DB::table('leave_limits')->where('guard_id',$person->id)->sole();
        $this->assertEquals(0,$rule->notice_days);
        $this->post('/hr/records',['kind'=>'holiday','title'=>'QA day','starts'=>'2031-01-01','amount'=>50])->assertSessionHasNoErrors();
        $leave=new Leave();
        $leave->guard_id=$person->id;
        $leave->parent_id=$owner->id;
        $leave->leave_type='emergency_personal';
        $leave->leave_unit='day';
        $leave->start_date='2031-01-01';
        $leave->end_date='2031-01-02';
        $leave->total_days=2;
        $leave->reason='QA';
        $leave->status='Pending';
        $limits->save($leave);
        $this->assertSame(0,$limits->remaining($rule));
        $this->assertEquals(50,app(\App\Services\HrPayrollPolicy::class)->holidayExtra($owner->id,['2031-01-01']));
    }

    public function test_report_export_access(): void
    {
        $this->actingAs($this->people['employee'])->get('/hr?export=csv')->assertForbidden();
        $response=$this->actingAs($this->people['owner'])->get('/hr?export=csv&from=2027-01-01&to=2027-01-31');
        $response->assertOk();
        $this->assertStringContainsString('2027-01-01,2027-01-31',$response->streamedContent());
    }

    public function test_guard_chain_and_replay(): void
    {
        $steps = ['patrol','operations','hr'];
        $leave = $this->submit('security guard', $steps);
        $url = '/api/leave/'.$leave->id.'/approve';
        foreach (['security guard','owner','operations','hr'] as $type) {
            $this->actingAs($this->people[$type])->putJson($url)->assertForbidden();
        }
        foreach ($steps as $i=>$type) {
            $this->actingAs($this->people[$type])->putJson($url)->assertOk();
            $this->assertSame($i===2?'Approved':'Pending', $leave->refresh()->status);
            $this->assertCount($i+1, json_decode($leave->review_log));
        }
        $this->putJson($url)->assertStatus(409);
    }

    public function test_chain_can_be_set_for_a_whole_group_at_once(): void
    {
        $p = $this->people;
        $ids = fn (...$types) => array_map(fn ($t) => $p[$t]->id, $types);
        $guard = ['group' => 'guard', 'reviewers' => $ids('patrol', 'operations', 'hr')];

        $this->actingAs($p['hr'])->post('/leave-routing/bulk', $guard)->assertForbidden();
        $this->actingAs($p['owner'])->post('/leave-routing/bulk', ['reviewers' => $ids('hr', 'operations', 'patrol')] + $guard)
            ->assertSessionHasErrors('reviewers');
        $this->assertNull($p['security guard']->refresh()->leave_reviewers);

        $this->get('/leave-routing')->assertOk()->assertSee('ยังไม่ได้ตั้งสาย 1 คน');
        $this->post('/leave-routing/bulk', $guard)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame($guard['reviewers'], array_values(json_decode($p['security guard']->refresh()->leave_reviewers, true)));
        $this->assertNull($p['employee']->refresh()->leave_reviewers);

        // ผู้อนุมัติในสายไม่ถูกตั้งให้อนุมัติใบลาของตัวเอง และค่าที่ตั้งไว้แล้วไม่ถูกทับถ้าไม่ได้เลือก
        $office = ['group' => 'office', 'reviewers' => $ids('manager', 'hr', 'ceo')];
        $this->post('/leave-routing/bulk', $office)->assertSessionHas('success', fn ($m) => str_contains($m, 'ข้าม 3 คน'));
        $this->assertNotNull($p['employee']->refresh()->leave_reviewers);
        $this->assertNull($p['hr']->refresh()->leave_reviewers);

        $changed = ['reviewers' => $ids('team leader', 'operations', 'hr')] + $guard;
        $this->post('/leave-routing/bulk', $changed);
        $this->assertStringContainsString((string) $p['patrol']->id, $p['security guard']->refresh()->leave_reviewers);
        $this->post('/leave-routing/bulk', $changed + ['client' => 999999999, 'overwrite' => 1]);
        $this->assertStringContainsString((string) $p['patrol']->id, $p['security guard']->refresh()->leave_reviewers);
        $this->post('/leave-routing/bulk', $changed + ['overwrite' => 1]);
        $this->assertSame($changed['reviewers'], array_values(json_decode($p['security guard']->refresh()->leave_reviewers, true)));
    }

    public function test_office_chain(): void
    {
        $steps = ['manager','hr','ceo'];
        $leave = $this->submit('employee', $steps);
        $url = '/api/leave/'.$leave->id.'/approve';
        $this->actingAs($this->people['patrol'])->putJson($url)->assertForbidden();
        foreach ($steps as $type) {
            $this->actingAs($this->people[$type])->putJson($url)->assertOk();
        }
        $this->assertSame('Approved', $leave->refresh()->status);
    }

    public function test_rejection_requires_reason_and_is_final(): void
    {
        $leave = $this->submit('security guard', ['patrol','operations','hr']);
        $url = '/api/leave/'.$leave->id.'/reject';
        $this->actingAs($this->people['super admin'])->putJson('/api/super-admin/leave/'.$leave->id.'/reject')->assertStatus(422);
        $this->actingAs($this->people['patrol'])->putJson($url, ['rejection_reason'=>'   '])->assertStatus(422);
        $this->postJson('/leave/'.$leave->id.'/decision', ['decision'=>'reject'])->assertStatus(422);
        $this->assertSame('Pending', $leave->refresh()->status);
        $this->putJson($url, ['rejection_reason'=>'Missing document'])->assertOk();
        $this->assertSame('Reject', $leave->refresh()->status);
        $this->assertSame('Missing document', $leave->rejection_reason);
        $this->putJson($url, ['rejection_reason'=>'Changed'])->assertStatus(409);
        $this->actingAs($this->people['owner'])->get('/hr?from=2027-01-01&to=2027-01-31')
            ->assertOk()->assertViewHas('leaves', function ($rows) {
                $row = $rows->sole();
                return $row->month === '2027-01' && $row->status === 'Reject' && (int) $row->cases_count === 1;
            });
    }

    public function test_leave_duration_and_invalid_ranges(): void
    {
        $this->actingAs($this->people['employee']);
        $payload = [
            'leave_type'=>'vacation','leave_unit'=>'half_day','reason'=>'QA',
            'start_date'=>'2027-01-10','end_date'=>'2027-01-11',
            'signature_applicant'=>'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=',
        ];
        $this->postJson('/api/leave/submit', $payload)->assertStatus(422);
        $payload['end_date'] = $payload['start_date'];
        $this->postJson('/api/leave/submit', $payload)->assertOk();
        $this->assertDatabaseHas('leaves', ['guard_id'=>$this->people['employee']->id,'total_days'=>0.5]);
        $payload['leave_unit'] = 'hour';
        $payload['hourly_leave_date'] = '2027-01-11';
        $payload['hourly_from_time'] = '10:00';
        $payload['hourly_to_time'] = '09:00';
        $payload['hourly_hours'] = 99;
        $this->postJson('/api/leave/submit', $payload)->assertStatus(422);
        $payload['hourly_to_time'] = '11:30';
        $this->postJson('/api/leave/submit', $payload)->assertOk();
        $this->assertDatabaseHas('leaves', ['guard_id'=>$this->people['employee']->id,'hourly_hours'=>1.5]);
    }

    public function test_owner_can_render_configuration_and_leave_pages(): void
    {
        $this->actingAs($this->people['owner']);
        $this->get('/leave-routing')->assertOk()->assertSee('reviewers[]', false);
        $this->people['owner']->givePermissionTo('manage leave');
        $this->get('/leave')->assertOk()->assertSee('leave-routing');
    }

    public function test_probation_dates_and_score_boundaries(): void
    {
        $this->actingAs($this->people['owner']);
        $service = app(\App\Services\EmployeePerformanceFormService::class);
        $this->assertSame(86.0, $service::weightedPercent([80, 90], [40, 60]));
        foreach ([89, 90, 91, 119, 120] as $days) {
            $record = $service->createForParent(parentId(), [
                'probation_from'=>'2026-01-01',
                'probation_to'=>now()->parse('2026-01-01')->addDays($days-1)->toDateString(),
                'criteria'=>array_fill(0, 10, 4),
            ]);
            $this->assertSame(40, (int) $record->criteria_total_score);
            $this->assertSame('A', $record->criteria_grade);
            $this->assertEquals(100, $record->evaluation_data['weighted_percent']);
        }
        foreach ([10=>'D',11=>'C',20=>'C',21=>'B',30=>'B',31=>'A'] as $score=>$grade) {
            $this->assertSame($grade, $service::gradeFromTotal($score));
        }
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->createForParent(parentId(), ['probation_from'=>'2026-01-01','probation_to'=>'2026-05-01']);
    }

    public function test_slip_preview_and_versioned_response(): void
    {
        $guard=$this->people['security guard'];
        $id=DB::table('pay_rolls')->insertGetId([
            'guard_id'=>$guard->id,'parent_id'=>$guard->parent_id,'payroll_id'=>1001,
            'start_date'=>today()->subDays(10),'end_date'=>today(),'payment_date'=>today()->addDay(),
            'payroll_kind'=>'guard','status'=>'Unpaid','salary'=>500,
        ]);
        $this->actingAs($this->people['employee'])->get('/hr/my-slip')->assertForbidden();
        $page=$this->actingAs($guard)->get('/hr/my-slip')->assertOk();
        $key=$page->viewData('slips')[0]['key'];
        $form=['id'=>$id,'revision'=>$key['revision'],'decision'=>'dispute'];
        $this->postJson('/hr/my-slip',['decision'=>'confirm']+$form)->assertStatus(422);
        $this->postJson('/hr/my-slip',$form)->assertStatus(422);
        $this->post('/hr/my-slip',$form+['reason'=>'QA'])->assertRedirect();
        $this->post('/hr/my-slip',$form+['reason'=>'QA'])->assertStatus(409);
        DB::table('pay_rolls')->where('id',$id)->update(['salary'=>550,'slip_bonus'=>550]);
        $form['decision']='confirm';
        $this->post('/hr/my-slip',$form)->assertStatus(409);
        $form['revision']=$this->get('/hr/my-slip')->viewData('slips')[0]['key']['revision'];
        $this->post('/hr/my-slip',$form)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('hr_slip_responses',['payroll_id'=>$id,'decision'=>'confirm']);
        $this->assertDatabaseHas('pay_rolls',['id'=>$id,'status'=>'Unpaid']);
    }

    public function test_slip_history_and_details_are_limited_to_next_payment(): void
    {
        $guard = $this->people['security guard'];
        $this->actingAs($guard);
        $ids = [];
        foreach ([-1, 0, 1, 14, 2] as $i => $days) {
            $ids[] = DB::table('pay_rolls')->insertGetId([
                'guard_id'=>$i === 4 ? $this->people['employee']->id : $guard->id,
                'parent_id'=>$guard->parent_id,'payroll_id'=>1000+$i,
                'payment_date'=>today()->addDays($days),'payroll_kind'=>'guard',
                'status'=>$i===1?'Paid':'Unpaid','salary'=>500,
            ]);
        }
        $this->getJson('/api/payroll/history')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ids[2]);
        foreach ([0,1,3,4] as $i) {
            $this->getJson('/api/payroll/'.$ids[$i])->assertNotFound();
        }
    }

    public function test_guard_application_needs_three_reviews_before_provisioning(): void
    {
        foreach (['team leader', 'hr', 'owner'] as $role) {
            $this->people[$role]->givePermissionTo('manage job application');
        }
        $owner = $this->people['owner'];
        $owner->givePermissionTo('create job application');
        $email = uniqid().'@example.test';
        $this->actingAs($owner)->post('/job-application', [
            'first_name'=>'QA','last_name'=>'Guard','phone_number'=>'0000000000',
            'position'=>'Guard','application_date'=>'2026-12-25','email'=>$email,'status'=>'accepted',
        ])->assertRedirect();
        $job = \App\Models\JobApplication::where('email',$email)->sole();
        $this->assertSame('pending',$job->status);
        $url = '/job-application/'.$job->id.'/approve';
        $this->putJson($url)->assertForbidden();
        foreach (['team leader','hr','owner'] as $role) {
            $this->assertDatabaseMissing('users', ['email'=>$email]);
            $this->actingAs($this->people[$role])->putJson($url)->assertSuccessful();
        }
        $this->assertSame('accepted',$job->refresh()->status);
        $this->assertCount(3,json_decode($job->screening_log));
        $this->assertDatabaseHas('guards',['job_application_id'=>$job->id]);
        $this->putJson($url)->assertForbidden();
    }

    public function test_rehire_flags_are_scoped_and_do_not_auto_reject(): void
    {
        $owner = $this->people['owner'];
        $owner->givePermissionTo(['manage job application','create job application']);
        $this->actingAs($owner);
        $number = '0000000000000';
        $this->postJson('/rehire/check',['number'=>$number])->assertOk()->assertJsonCount(0,'labels');
        $this->post('/job-application', [
            'first_name'=>'QA','last_name'=>'Applicant','email'=>uniqid().'@example.test',
            'position'=>'Guard','phone_number'=>'0000000000','id_card_number'=>$number,'application_date'=>'2026-12-25',
        ])->assertRedirect();
        $job = \App\Models\JobApplication::where('parent_id',$owner->id)->sole();
        $job->update(['status'=>'accepted']);
        foreach (\App\Http\Controllers\RehireReviewController::FLAGS as $flag=>$label) {
            $this->post('/rehire/'.$job->id,['flag'=>$flag])->assertRedirect();
            $this->postJson('/rehire/check',['number'=>$number])->assertOk()->assertJsonPath('labels.1',$label);
            $this->assertSame('accepted',$job->refresh()->status);
        }
        $this->actingAs($this->people['employee'])->postJson('/rehire/check',['number'=>$number])->assertForbidden();
        $this->assertSame(4,DB::table('hr_lookup_events')->where('actor_id',$this->people['owner']->id)->count());
    }
}
