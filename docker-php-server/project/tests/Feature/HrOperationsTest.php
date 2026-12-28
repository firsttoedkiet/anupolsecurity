<?php

namespace Tests\Feature;

use App\Models\HrRecord;
use App\Models\PayRoll;
use App\Models\User;
use App\Services\HrPayrollPolicy;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HrOperationsTest extends TestCase
{
    private User $owner;
    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        if (!str_starts_with(DB::connection()->getDatabaseName(), 'hr_e2e_')) {
            $this->markTestSkipped('Only for isolated HR databases.');
        }
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        foreach (['owner','employee'] as $type) {
            $id = DB::table('users')->insertGetId(['name'=>'QA '.$type,'type'=>$type,
                'email'=>uniqid().'@example.test','password'=>'!','is_active'=>1,
                'parent_id'=>$this->owner->id ?? 0,'email_verified_at'=>now()]);
            $this->$type = User::findOrFail($id);
        }
        $this->actingAs($this->owner);
    }

    private function makeRecord(string $kind, array $fields=[]): HrRecord
    {
        $this->post('/hr/records',$fields+['kind'=>$kind,'title'=>'QA '.$kind,
            'employee_id'=>$this->employee->id,'starts'=>today()->toDateString(),'note'=>'QA evidence'])
            ->assertRedirect()->assertSessionHasNoErrors();
        return HrRecord::tenant()->latest('id')->firstOrFail();
    }

    private function step(HrRecord $r, string $next, array $data=[]): void
    {
        $this->post('/hr/records/'.$r->id,$data+['state'=>$r->state])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($next,$r->refresh()->state);
    }

    public function test_vacancy_return_then_fill_and_report(): void
    {
        $r = $this->makeRecord('vacancy',['starts'=>today()->subDays(15)->toDateString()]);
        $this->step($r,'returned',['action'=>'return','proof'=>'revise']);
        $this->step($r,'pending',['action'=>'resubmit','proof'=>'updated']);
        foreach (['approved','published','interview','filled'] as $state) {
            $this->step($r,$state);
        }
        $this->makeRecord('hire',['amount'=>3000]);
        $this->get('/hr?from='.today()->subDays(30)->toDateString().'&to='.today()->toDateString())
            ->assertOk()->assertViewHas('cost',3000)->assertViewHas('fill',15);
    }

    public function test_expiry_and_probation_boundaries(): void
    {
        foreach ([61=>false,60=>true] as $days=>$expected) {
            $row = $this->makeRecord('license',['due'=>today()->addDays($days)->toDateString()]);
            $this->assertSame($expected,$row->alert);
        }
        foreach ([11=>false,10=>true] as $days=>$expected) {
            $row = $this->makeRecord('probation',['starts'=>today()->subDays(89-$days)->toDateString()]);
            $this->assertSame($expected,$row->alert);
        }
        $this->get('/hr')->assertOk()->assertViewHas('alerts',fn ($list)=>$list->count()===2);
    }

    public function test_consent_card_and_training(): void
    {
        $card = $this->makeRecord('card',['due'=>today()->addDays(30)->toDateString()]);
        $consent = $this->makeRecord('consent',['due'=>today()->toDateString()]);
        $course = $this->makeRecord('training',['due'=>today()->toDateString()]);
        $this->step($course,'completed');
        $this->step($consent,'anonymized');
        $this->assertNull($consent->employee_id);
        $this->assertEmpty($consent->details);
        $this->actingAs($this->employee)->get('/hr/records/'.$card->id.'/print')->assertOk()->assertSee('85.6mm');
        $this->get('/hr/records/'.$consent->id.'/print')->assertNotFound();
        $this->post('/hr/records',['kind'=>'holiday'])->assertForbidden();
        $this->actingAs($this->owner);
        $this->step($card,'retired');
        $this->get('/hr/records/'.$card->id.'/print')->assertStatus(410);
    }

    public function test_effective_rates_and_holiday_days(): void
    {
        $policy = app(HrPayrollPolicy::class);
        $this->post('/hr/rates',['effective'=>'2027-01-01','social'=>4,'tax'=>2,'daily_default'=>410,'ot_hour_default'=>80,'grace_minutes'=>0])->assertRedirect()->assertSessionHasNoErrors();
        $rate=$policy->rates($this->owner->id,'2027-01-01');
        $this->assertEquals(410,$rate->daily_default);
        $this->assertEquals(80,$rate->ot_hour_default);
        $this->assertEquals(0,$rate->grace_minutes);
        $this->assertNull($policy->rates($this->owner->id,'2026-12-31'));
        $this->assertEquals(4,$policy->rates($this->owner->id,'2027-01-01')->social);
        $this->assertEquals(2,$policy->rates($this->owner->id,'2027-01-01')->tax);
        $this->makeRecord('holiday',['starts'=>'2027-01-01','amount'=>400]);
        $this->assertEquals(400,$policy->holidayExtra($this->owner->id,['2027-01-01','2027-01-01']));
        PayRoll::create(['payroll_id'=>1,'guard_id'=>$this->employee->id,'parent_id'=>$this->owner->id,
            'salary'=>5000,'status'=>'Paid','end_date'=>'2027-01-25','payroll_kind'=>'guard']);
        $this->post('/hr/rates',['effective'=>'2027-01-24','social'=>6,'tax'=>3])->assertSessionHasErrors('effective');
        $this->post('/hr/rates',['effective'=>'2027-01-26','social'=>6,'tax'=>3])->assertSessionHasNoErrors();
        $this->assertEquals(4,$policy->rates($this->owner->id,'2027-01-25')->social);
        $this->assertEquals(6,$policy->rates($this->owner->id,'2027-01-26')->social);
        $this->actingAs($this->employee)->post('/hr/rates',[])->assertForbidden();
    }

    public function test_guard_preview_lists_early_checkout_once(): void
    {
        $slip = PayRoll::create(['payroll_id'=>1,'guard_id'=>$this->employee->id,'parent_id'=>$this->owner->id,
            'salary'=>170,'status'=>'Unpaid','start_date'=>today(),'end_date'=>today(),'payment_date'=>today(),'payroll_kind'=>'guard']);
        $empty=['total'=>0,'items'=>collect()];
        $result=app(\App\Services\GuardPayrollThaiSlipPayloadService::class)->build(
            $slip,['total_early_checkout_fine'=>100],270,0,0,0,0,false,false,$empty,$empty,$empty
        );
        $this->assertEquals(100,$result['summary']['sum_deduction']);
        $this->assertEquals(170,$result['summary']['net_salary']);
        $this->assertEquals(100,collect($result['deduction_rows'])->sum('amount'));
    }

    public function test_hold_and_release_only_once(): void
    {
        $slip = PayRoll::create(['payroll_id'=>1,'guard_id'=>$this->employee->id,'parent_id'=>$this->owner->id,
            'salary'=>5000,'status'=>'Unpaid','payment_date'=>today(),'payroll_kind'=>'guard']);
        $row = $this->makeRecord('hold',['due'=>today()->toDateString(),'amount'=>100,'payroll_id'=>$slip->id]);
        $this->step($row,'held');
        $this->assertEquals(100,$slip->refresh()->slip_extra_deductions[0]['amount']);
          $this->assertEquals(100,app(\App\Services\GuardPayrollSlipManualLinesService::class)->totalManualDeductions($slip));
          $this->assertEquals(4900,$slip->refresh()->salary);
        $this->step($row,'released',['proof'=>'payment 1']);
          $this->assertEquals(5000,$slip->refresh()->salary);
        $this->assertEmpty($slip->refresh()->slip_extra_deductions);
        $this->post('/hr/records/'.$row->id,['state'=>'held','proof'=>'duplicate'])->assertStatus(409);
    }

    public function test_tc02_application_date_birth_and_duplicate_email(): void
    {
        $this->owner->givePermissionTo('create job application');
        $payload = [
            'application_date'=>today()->toDateString(), 'first_name'=>'QA', 'last_name'=>'Candidate',
            'email'=>uniqid().'@example.test', 'phone_number'=>'0000000000', 'position'=>'Guard',
            'date_of_birth'=>'1995-02-04',
        ];
        $this->post('/job-application',$payload)->assertRedirect()->assertSessionMissing('error');
        $this->post('/job-application',$payload)->assertRedirect()->assertSessionHas('error');
        $row = DB::table('job_applications')->where('parent_id',$this->owner->id)->sole();
        $this->assertSame('1995-02-04',substr($row->date_of_birth,0,10));
    }

    public function test_tc05_handoff_requires_proof_and_cannot_be_replayed(): void
    {
        foreach (['school','sso'] as $kind) {
            $row = $this->makeRecord($kind);
            $url = '/hr/records/'.$row->id;
            $this->postJson($url,['state'=>'pending'])->assertStatus(422);
            $this->step($row,'sent',['proof'=>'QA-001']);
            $this->assertSame('QA-001',$row->history[1]['proof']);
            $this->postJson($url,['state'=>'pending','proof'=>'duplicate'])->assertStatus(409);
        }
    }

    public function test_tc07_handbook_and_training_history(): void
    {
        $book = $this->makeRecord('handbook',['title'=>'QA Handbook v2']);
        $course = $this->makeRecord('training',['title'=>'QA Orientation','due'=>today()->toDateString()]);
        $this->step($course,'completed');
        $this->actingAs($this->employee)->get('/hr')->assertOk()->assertSee('QA Orientation')->assertSee('QA Handbook v2');
        $this->get('/hr/records/'.$book->id.'/print')->assertOk()->assertSee('QA Handbook v2');
        $this->get('/hr/records/'.$course->id.'/print')->assertOk()->assertSee('v2');
    }

    public function test_tc08_weighted_scores_are_persisted_and_invalid_weights_rejected(): void
    {
        $this->owner->givePermissionTo('create employee performance form');
        $data = ['criteria'=>[3,4,3,4,3,4,3,4,3,4],'weights'=>[8,12,8,12,8,12,8,12,8,12]];
        $this->post('/employee-performance-form',$data)->assertRedirect()->assertSessionHasNoErrors();
        $form = \App\Models\EmployeePerformanceForm::where('parent_id',$this->owner->id)->sole();
        $this->assertEquals(90,$form->evaluation_data['weighted_percent']);
        $data['weights'][0] = 9;
        $this->post('/employee-performance-form',$data)->assertSessionHasErrors('weights');
        $data['weights'][0] = 8;
        $data['criteria'][1] = 5;
        $this->post('/employee-performance-form',$data)->assertSessionHasErrors('criteria.1');
    }

    public function test_tc10_handoff_preserves_version_and_identity(): void
    {
        $row = $this->makeRecord('handoff');
        $url = '/hr/records/'.$row->id.'/print';
        $this->get($url)->assertOk()->assertSee('HR-'.$row->id.' / v1');
        $this->step($row,'completed');
        $this->assertSame($this->owner->id,$row->history[0]['by']);
        $this->actingAs($this->employee)->get($url)->assertOk()->assertSee('HR-'.$row->id.' / v2');
    }

    private function attendance(string $start, string $end, int $payroll): int
    {
        return DB::table('attendances')->insertGetId([
            'guard_id'=>$this->employee->id,'parent_id'=>$this->owner->id,
            'date'=>'2027-01-01','start_time'=>$start,'end_time'=>$end,'generate_payroll'=>$payroll,
        ]);
    }

    public function test_tc11_holiday_applied_once_across_year_end(): void
    {
        $slip = PayRoll::create(['payroll_id'=>1,'guard_id'=>$this->employee->id,'parent_id'=>$this->owner->id,
            'salary'=>5000,'status'=>'Unpaid','start_date'=>'2026-12-26','end_date'=>'2027-01-25','payroll_kind'=>'guard']);
        $this->makeRecord('holiday',['starts'=>'2027-01-01','amount'=>450]);
        $this->attendance('08:00','12:00',$slip->id);
        $this->attendance('13:00','17:00',$slip->id);
        $url = '/hr/payroll/'.$slip->id.'/holiday';
        $this->post($url)->assertRedirect();
        $this->assertEquals(450,$slip->refresh()->slip_holiday_pay);
        $this->post($url)->assertStatus(409);
    }

    public function test_tc16_only_attendance_linked_to_payroll_counts(): void
    {
        $slip = PayRoll::create(['payroll_id'=>1,'guard_id'=>$this->employee->id,'parent_id'=>$this->owner->id,
            'salary'=>5000,'status'=>'Unpaid','start_date'=>'2027-01-01','end_date'=>'2027-01-15','payroll_kind'=>'guard']);
        $this->makeRecord('holiday',['starts'=>'2027-01-01','amount'=>500]);
        $this->attendance('08:00','12:00',0);
        $id = $this->attendance('13:00','17:00',0);
        $url = '/hr/payroll/'.$slip->id.'/holiday';
        $this->post($url)->assertRedirect();
        $this->assertEquals(0,$slip->refresh()->slip_holiday_pay);
        DB::table('attendances')->where('id',$id)->update(['generate_payroll'=>$slip->id]);
        $this->post($url)->assertRedirect();
        $this->assertEquals(500,$slip->refresh()->slip_holiday_pay);
    }

    public function test_tc17_separate_daily_rates_and_tax_calculation(): void
    {
        $rows = collect([new \App\Models\Attendance(['date'=>'2027-01-01','start_time'=>'07:00:00','end_time'=>'19:00:00'])]);
        foreach ([400,600] as $rate) {
            $result = app(\App\Services\GuardPayrollBracketEarningsService::class)
                ->computeFromAttendanceRows($rows,$rate,120,90,'2027-01-01','2027-01-15',4);
            $this->assertEquals($rate,$result['gross_salary']);
            $this->assertEquals($rate*0.04,$result['social_security_employee']);
            $this->assertEquals($rate*0.02,app(\App\Services\GuardPayrollWithholdingTaxService::class)->amount($rate,true,2));
        }
    }

    public function test_tc20_unprivileged_employee_cannot_view_hold_or_rates(): void
    {
        $slip = PayRoll::create(['payroll_id'=>1,'guard_id'=>$this->employee->id,'parent_id'=>$this->owner->id,
            'salary'=>5000,'status'=>'Unpaid','payment_date'=>today(),'payroll_kind'=>'guard']);
        $row = $this->makeRecord('hold',['due'=>today()->toDateString(),'amount'=>100,'payroll_id'=>$slip->id]);
        $this->actingAs($this->employee)->get('/hr')->assertOk()->assertDontSee('QA hold');
        $this->get('/hr/records/'.$row->id.'/print')->assertNotFound();
        $this->post('/hr/rates',[])->assertForbidden();
    }

    public function test_tc21_discipline_approval_and_attendance_print(): void
    {
        $id = $this->attendance('08:00','17:00',0);
        foreach (['warning','accusation','suspension'] as $title) {
            $record = $this->makeRecord('discipline',['title'=>$title,'attendance_id'=>$id]);
            $this->step($record,'approved');
            $this->get('/hr/records/'.$record->id.'/print')->assertOk()->assertSee($title)->assertSee('08:00')->assertSee('17:00');
        }
    }

    public function test_tc23_only_expired_consent_is_anonymized(): void
    {
        $due = $this->makeRecord('consent',['due'=>today()->toDateString()]);
        $later = $this->makeRecord('consent',['due'=>today()->addMonth()->toDateString()]);
        $this->get('/hr')->assertViewHas('alerts',fn ($rows)=>$rows->pluck('id')->all()===[$due->id]);
        $this->post('/hr/records/'.$later->id,['state'=>'active'])->assertStatus(409);
        $this->step($due,'anonymized');
        $this->assertSame($this->employee->id,(int)$later->refresh()->employee_id);
        $this->assertNull($due->employee_id);
    }

    public function test_tc24_turnover_recruiting_cost_and_fill_days(): void
    {
        $from = today()->subDays(30);
        $ids = [];
        for ($i=0;$i<22;$i++) {
            $ids[] = DB::table('users')->insertGetId(['name'=>'QA '.$i,'type'=>'employee','email'=>uniqid().'@example.test',
                'password'=>'!','is_active'=>1,'parent_id'=>$this->owner->id]);
            $this->makeRecord('hire',['employee_id'=>$ids[$i],'starts'=>today()->subDays($i<20?40:5)->toDateString(),'amount'=>$i<20?0:3000]);
        }
        foreach ([0,1] as $i) {
            $this->makeRecord('exit',['employee_id'=>$ids[$i]]);
            $row = $this->makeRecord('vacancy',['starts'=>today()->subDays(10+10*$i)->toDateString()]);
            foreach (['approved','published','interview','filled'] as $state) {
                $this->step($row,$state);
            }
        }
        $this->get('/hr?from='.$from->toDateString().'&to='.today()->toDateString())->assertOk()
            ->assertViewHas('hires',2)->assertViewHas('exits',2)->assertViewHas('turnover',10)
            ->assertViewHas('cost',6000)->assertViewHas('fill',15);
    }
}
