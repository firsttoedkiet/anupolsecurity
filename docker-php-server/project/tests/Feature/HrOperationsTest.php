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
        $this->post('/hr/rates',['effective'=>'2027-01-01','social'=>4,'tax'=>2])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($policy->rates($this->owner->id,'2026-12-31'));
        $this->assertEquals(4,$policy->rates($this->owner->id,'2027-01-01')->social);
        $this->assertEquals(2,$policy->rates($this->owner->id,'2027-01-01')->tax);
        $this->makeRecord('holiday',['starts'=>'2027-01-01','amount'=>400]);
        $this->assertEquals(400,$policy->holidayExtra($this->owner->id,['2027-01-01','2027-01-01']));
        $this->actingAs($this->employee)->post('/hr/rates',[])->assertForbidden();
    }

    public function test_hold_and_release_only_once(): void
    {
        $slip = PayRoll::create(['payroll_id'=>1,'guard_id'=>$this->employee->id,'parent_id'=>$this->owner->id,
            'salary'=>5000,'status'=>'Unpaid','payment_date'=>today(),'payroll_kind'=>'guard']);
        $row = $this->makeRecord('hold',['due'=>today()->toDateString(),'amount'=>100,'payroll_id'=>$slip->id]);
        $this->step($row,'held');
        $this->assertEquals(100,$slip->refresh()->slip_extra_deductions[0]['amount']);
        $this->step($row,'released',['proof'=>'payment 1']);
        $this->assertEmpty($slip->refresh()->slip_extra_deductions);
        $this->post('/hr/records/'.$row->id,['state'=>'held','proof'=>'duplicate'])->assertStatus(409);
    }
}
