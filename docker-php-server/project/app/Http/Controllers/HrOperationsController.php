<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\HrRecord;
use App\Models\Leave;
use App\Models\PayRoll;
use App\Models\User;
use App\Services\HrPayrollPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HrOperationsController extends Controller
{
    private function manager(): bool
    {
        return auth()->user()->actsAsType(['owner','hr','hr manager','hr(golf)','hr(tip)','it(hr)']);
    }

    private function visible()
    {
        $query = HrRecord::tenant();
        if (!$this->manager()) {
            $query->where(function ($q) {
                $q->whereIn('kind',['holiday','handbook'])
                    ->orWhere(fn ($sub) => $sub->where('employee_id',auth()->id())
                        ->whereIn('kind',['card','training','probation','consent','handoff','license']));
                if (auth()->user()->actsAsType(['operations','team leader','หัวหน้าชุด'])) {
                    $q->orWhere('kind','license');
                }
            });
        } elseif (auth()->user()->type !== 'owner' && !auth()->user()->can('manage payroll')) {
            $query->where('kind','<>','hold');
        }
        return $query;
    }

    public function index(Request $request)
    {
        $request->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        $from = $request->input('from') ?: today()->startOfYear()->toDateString();
        $to = $request->input('to') ?: today()->endOfYear()->toDateString();
        abort_if($from > $to, 422);
        $manager = $this->manager();
        $owner = auth()->user()->type === 'owner';
        $inbox = Leave::where('parent_id',parentId())->where('status','Pending')
            ->with('guards:id,name,type,leave_reviewers')->get()->filter(function ($leave) {
                $chain = json_decode($leave->review_chain ?? $leave->guards?->leave_reviewers ?? '[]',true);
                $i = count(json_decode($leave->review_log ?? '[]',true));
                return (array_values($chain)[$i] ?? null) === auth()->id();
            });
        // เมื่อตั้งสายให้ทั้งบริษัท คนเดียวอาจมีใบลารอหลายร้อยใบ
        $inboxTotal = $inbox->count();
        $inbox = $inbox->sortByDesc('id')->take(50);
        $records = $this->visible()->with('employee:id,name')->latest('id')->get();
        $alerts = $records->filter->alert;
        $people = $manager ? User::where('parent_id',parentId())->whereNotIn('type',['client','tenant','super admin'])
            ->orderBy('name')->pluck('name','id') : collect();
        $rates = $owner ? DB::table('hr_rates')->where('parent_id',parentId())->orderByDesc('effective')->get() : collect();
        $leaves = $manager ? Leave::where('parent_id',parentId())->whereBetween('start_date',[$from,$to])
            ->selectRaw("DATE_FORMAT(start_date,'%Y-%m') AS month, leave_type, status, COUNT(*) AS cases_count, SUM(total_days) AS days_count, SUM(hourly_hours) AS hours_count")
            ->groupBy('month','leave_type','status')->orderBy('month')->get() : collect();
        $rows = $records->filter(fn ($r) => $r->starts->toDateString() >= $from && $r->starts->toDateString() <= $to);
        $hires = $rows->where('kind','hire')->count();
        $exits = $rows->where('kind','exit')->count();
        $cost = $rows->where('kind','hire')->sum('amount');
        $fill = $records->where('kind','vacancy')->where('state','filled')
            ->filter(fn ($r) => $r->due && $r->due->toDateString() >= $from && $r->due->toDateString() <= $to)
            ->avg(fn ($r) => $r->starts->diffInDays($r->due));
        $countAt = function ($day) use ($records) {
            return $records->whereIn('kind',['hire','exit'])->filter(fn ($r) => $r->starts->toDateString() <= $day)
                ->sortBy(fn ($r) => $r->starts->format('Ymd').sprintf('%012d',$r->id))
                ->keyBy('employee_id')->where('kind','hire')->count();
        };
        $average = ($countAt(Carbon::parse($from)->subDay()->toDateString()) + $countAt($to))/2;
        $turnover = $average ? round(100*$exits/$average,2) : null;
        if ($request->input('export') === 'csv') {
            abort_unless($manager, 403);
            return response()->streamDownload(function () use ($from,$to,$hires,$exits,$turnover,$cost,$fill) {
                $out = fopen('php://output','w');
                fwrite($out,"\xEF\xBB\xBF");
                fputcsv($out,['ตั้งแต่','ถึง','รับเข้า','ออก','อัตราออก (%)','ต้นทุนรวม','ต้นทุนต่อคน','วันเติมอัตราเฉลี่ย']);
                fputcsv($out,[$from,$to,$hires,$exits,$turnover,$cost,$hires ? round($cost/$hires,2) : null,$fill===null ? null : round($fill,1)]);
                fclose($out);
            }, "hr-$from-$to.csv", ['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
        }
        return view('hr.index',compact('inbox','inboxTotal','from','to','manager','owner','records','alerts','people','rates','leaves','hires','exits','cost','fill','turnover'));
    }

    public function store(Request $request)
    {
        abort_unless($this->manager(),403);
        $kind = $request->input('kind');
        $data = $request->validate([
            'kind'=>['required',Rule::in(array_keys(HrRecord::LABELS))],
            'employee_id'=>[Rule::requiredIf(!in_array($kind,['vacancy','handbook','holiday'],true)),'nullable','integer'],
            'title'=>'required|string|max:200', 'starts'=>'required|date_format:Y-m-d',
            'due'=>'required_if:kind,license,training,consent,hold,card|nullable|date_format:Y-m-d|after_or_equal:starts',
            'amount'=>'required_if:kind,hire,hold,holiday|nullable|numeric|min:0|max:999999999',
            'note'=>'required_if:kind,hold,consent,discipline,handoff,exit|nullable|string|max:2000',
            'payroll_id'=>'required_if:kind,hold|nullable|integer',
            'attendance_id'=>'required_if:kind,discipline|nullable|integer',
            'notice_days'=>'nullable|integer|min:0|max:3650',
            'subtype'=>'nullable|string|max:80',
            'consent_version'=>'nullable|string|max:60',
            'damage'=>'nullable|numeric|min:0|max:999999999',
        ]);
        $employee = $data['employee_id'] ?? null;
        if ($employee) {
            User::where('parent_id',parentId())->findOrFail($employee);
        }
        if ($kind === 'hold') {
            abort_unless(auth()->user()->type === 'owner' || auth()->user()->can('manage payroll'),403);
            $slip = $this->payroll($data['payroll_id'])->where('guard_id',$employee)->firstOrFail();
            if ($data['amount'] <= 0 || $data['amount'] > $slip->salary) {
                throw ValidationException::withMessages(['amount'=>'ยอดกันเงินต้องมากกว่าศูนย์และไม่เกินยอดเงินเดือน']);
            }
        }
        if ($kind === 'discipline') {
            Attendance::where('parent_id',parentId())->where('guard_id',$employee)->findOrFail($data['attendance_id']);
        }
        if ($kind === 'probation') {
            $start = Carbon::parse($data['starts']);
            $data['due'] ??= $start->copy()->addDays(89)->toDateString();
            if ($start->diffInDays($data['due']) >= 120) {
                throw ValidationException::withMessages(['due'=>'ระยะทดลองงานเกิน 120 วัน']);
            }
        }
        if ($kind === 'holiday' && HrRecord::tenant()->where('kind',$kind)->whereDate('starts',$data['starts'])->exists()) {
            throw ValidationException::withMessages(['starts'=>'ตั้งวันหยุดนี้แล้ว']);
        }
        $state = array_key_first(HrRecord::NEXT[$kind] ?? ['active'=>null]);
        HrRecord::create([
            'kind'=>$kind,'employee_id'=>$employee,'parent_id'=>parentId(),'created_by'=>auth()->id(),
            'title'=>$data['title'],'starts'=>$data['starts'],'due'=>$kind === 'vacancy' ? null : ($data['due'] ?? null),
            'amount'=>in_array($kind,['hire','hold','holiday']) ? $data['amount'] : null,
            'details'=>array_filter([
                'note'=>$data['note'] ?? null,
                'payroll_id'=>$kind === 'hold' ? (int)$data['payroll_id'] : null,
                'attendance_id'=>$kind === 'discipline' ? (int)$data['attendance_id'] : null,
                'notice_days'=>$kind === 'license' ? (int)($data['notice_days'] ?? 60) : null,
                'subtype'=>in_array($kind,['license','exit','discipline','consent']) ? ($data['subtype'] ?? null) : null,
                'damage'=>$kind === 'exit' ? ($data['damage'] ?? null) : null,
                'consent_version'=>$kind === 'consent' ? ($data['consent_version'] ?? null) : null,
            ],fn($v)=>$v!==null),
            'state'=>$state,'history'=>[$this->event($state)],
        ]);
        return back()->with('success','บันทึกรายการแล้ว');
    }

    private function event(string $state): array
    {
        return ['state'=>$state,'by'=>auth()->id(),'at'=>now()->toIso8601String()];
    }

    private function payroll(int $id)
    {
        return PayRoll::where('parent_id',parentId())->whereKey($id)->where('status','Unpaid');
    }

    public function advance(Request $request, int $id)
    {
        abort_unless($this->manager(),403);
        $request->validate(['state'=>'required|string','proof'=>'nullable|string|max:300','action'=>'nullable|in:return,resubmit']);
        DB::transaction(function () use ($request,$id) {
            $row = $this->visible()->lockForUpdate()->findOrFail($id);
            abort_unless($row->state === $request->state,409);
            $next = HrRecord::NEXT[$row->kind][$row->state] ?? null;
            if ($row->kind === 'vacancy' && $row->state === 'pending' && $request->action === 'return') {
                $next = 'returned';
            } elseif ($row->kind === 'vacancy' && $row->state === 'returned' && $request->action === 'resubmit') {
                $next = 'pending';
            }
            abort_unless($next,409);
            if (in_array($next,['approved','held','released','returned'],true)) {
                abort_unless(auth()->user()->type === 'owner',403);
            }
            if (in_array($next,['sent','returned','released'],true) || $row->state === 'returned') {
                $request->validate(['proof'=>'required|string|max:300']);
            }
            if ($next === 'filled') {
                abort_if($row->starts->isFuture(),422);
                $row->due = today();
            }
            if ($next === 'anonymized') {
                abort_if($row->due->isFuture(),409);
                $row->employee_id = null;
                $row->details = [];
                $row->title = 'ลบข้อมูลระบุตัวตนในรายการนี้แล้ว';
            }
            if ($row->kind === 'hold') {
                $slip = $this->payroll($row->details['payroll_id'])->where('guard_id',$row->employee_id)->lockForUpdate()->firstOrFail();
                $label = 'HR HOLD #'.$id;
                $lines = array_values(array_filter($slip->slip_extra_deductions ?? [],fn ($line) => ($line['label'] ?? '') !== $label));
                if ($next === 'held') {
                    abort_if($row->amount > $slip->salary,422);
                    $lines[] = ['label'=>$label,'amount'=>(float)$row->amount];
                    $row->details = array_merge($row->details,['net_adjusted'=>true]);
                    $slip->salary = round($slip->salary - $row->amount,2);
                } else {
                    abort_unless(count($lines)+1 === count($slip->slip_extra_deductions ?? []),409);
                    if ($row->details['net_adjusted'] ?? false) {
                        $slip->salary = round($slip->salary + $row->amount,2);
                    }
                }
                $slip->slip_extra_deductions = $lines;
                $slip->save();
            }
            $row->state = $next;
            $event = $this->event($next);
            if ($request->filled('proof') && $next !== 'anonymized') {
                $event['proof'] = $request->proof;
            }
            $row->history = [...$row->history,$event];
            $row->save();
        });
        return back()->with('success','อัปเดตสถานะแล้ว');
    }

    public function document(int $id)
    {
        $record = $this->visible()->findOrFail($id);
        if ($record->kind === 'card') {
            abort_unless($record->state === 'active' && today()->betweenIncluded($record->starts,$record->due),410);
        }
        $attendance = $record->kind === 'discipline' ? Attendance::where('parent_id',parentId())
            ->where('guard_id',$record->employee_id)->find($record->details['attendance_id']) : null;
        return response()->view('hr.document',compact('record','attendance'))->header('Cache-Control','private, no-store');
    }

    public function rates(Request $request, HrPayrollPolicy $policy)
    {
        abort_unless(auth()->user()->type === 'owner',403);
        $data = $request->validate([
            'effective'=>['required','date_format:Y-m-d',Rule::unique('hr_rates')->where('parent_id',parentId())],
            'daily_default'=>'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
            'ot_hour_default'=>'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
            'grace_minutes'=>'nullable|integer|between:0,1440',
            'social'=>'required|numeric|between:0,100','tax'=>'required|numeric|between:0,100',
        ]);
        $policy->addRate(parentId(),auth()->id(),$data);
        return back()->with('success','เพิ่มอัตราแล้ว');
    }

    public function holiday(int $id, HrPayrollPolicy $policy)
    {
        abort_unless(auth()->user()->type === 'owner',403);
        DB::transaction(function () use ($id,$policy) {
            $slip = $this->payroll($id)->lockForUpdate()->firstOrFail();
            $dates = Attendance::where('parent_id',parentId())->where('guard_id',$slip->guard_id)
                ->where('generate_payroll',$id)->whereNotNull('end_time')
                ->whereBetween('date',[$slip->start_date,$slip->end_date])->pluck('date')->all();
            $amount = $policy->holidayExtra(parentId(),$dates);
            abort_if((float)$slip->slip_holiday_pay !== 0.0,409,'งวดนี้มีค่าวันหยุดแล้ว');
            $slip->slip_holiday_pay = $amount;
            $slip->save();
        });
        return back()->with('success','คำนวณค่าวันหยุดแล้ว');
    }
}
