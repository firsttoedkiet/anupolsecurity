@extends('layouts.app')
@section('page-title','ศูนย์งาน HR')
@section('content')
@if(auth()->user()->type==='security guard')
<a href="{{ route('hr.slip') }}" class="btn btn-primary mb-2">ตรวจสอบสลิปงวดถัดไป</a>
@endif
@if(auth()->user()->type==='owner' || auth()->user()->can('manage payroll'))
<details class="mb-3"><summary>ประวัติยืนยันและทักท้วงสลิป 50 รายการล่าสุด</summary>
@foreach(DB::table('hr_slip_responses')->where('parent_id',parentId())->latest('id')->limit(50)->get() as $reply)
<div>#{{ $reply->payroll_id }} • พนักงาน #{{ $reply->employee_id }} • {{ $reply->created_at }} • {{ $reply->decision==='confirm' ? 'ยืนยัน' : 'ทักท้วง' }} {{ $reply->reason }}</div>
@endforeach
</details>
@endif
@php
    $labels = \App\Models\HrRecord::LABELS;
    $states = \App\Models\HrRecord::STATES;
@endphp
<style>
.hr-box{color:var(--bs-body-color);max-width:1400px;margin:auto}
.hr-box section,.hr-box details{border:1px solid #94a3b850;border-radius:14px;padding:18px;margin-bottom:16px}
.hr-box summary{font-size:16px;font-weight:600;cursor:pointer}
.hr-box .fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end;margin:14px 0}
.hr-box .stat{padding:14px;background:#129b9310;border-radius:12px}
.hr-box strong{display:block;font-size:22px;color:#10847e}
.hr-box td{white-space:normal;vertical-align:middle;min-width:100px}
.hr-box .badge{white-space:normal}
</style>
<div class="hr-box">
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
<h3 class="me-auto mb-0">ศูนย์งาน HR</h3>
@can('manage leave')
<a href="{{ route('leave.index') }}" class="btn btn-outline-primary">ใบลา</a>
@endcan
@if($owner)<a href="{{ route('leave.routing') }}" class="btn btn-outline-primary">ตั้งสายอนุมัติ</a>@endif
@if($manager)
@foreach(['personnel-request'=>'ขอกำลังพล','job-application'=>'สมัครงาน','employee-performance-form'=>'ประเมิน','payroll'=>'เงินเดือน'] as $url=>$text)
@can('manage '.str_replace('-', ' ', $url))
<a class="btn btn-light" href="{{ url($url) }}">{{ $text }}</a>
@endcan
@endforeach
@endif
</div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($inbox->isNotEmpty())
<section><h5>ใบลารอคุณตรวจสอบ {{ number_format($inboxTotal) }} ใบ</h5>
@if($inboxTotal > $inbox->count())<div class="text-muted">แสดง {{ $inbox->count() }} ใบล่าสุด ใบถัดไปจะขึ้นมาเมื่อตรวจแล้ว</div>@endif
@foreach($inbox as $leave)
<form class="fields" method="post" action="{{ route('leave.decide',$leave->id) }}">@csrf
<div>#{{ $leave->id }} {{ $leave->guards?->name }} · {{ \App\Support\LeaveTypeCatalog::options()[$leave->leave_type] ?? $leave->leave_type }}<br>{{ $leave->start_date }} ถึง {{ $leave->end_date }}<br>{{ $leave->reason }}</div>
<input name="rejection_reason" class="form-control" placeholder="เหตุผลหากไม่อนุมัติ" maxlength="1000">
<button class="btn btn-success" name="decision" value="approve">อนุมัติขั้นนี้</button>
<button class="btn btn-outline-danger" name="decision" value="reject">ไม่อนุมัติ</button>
</form>
@endforeach
</section>
@endif
@if($alerts->count())
<section class="bg-warning-subtle">
<h5>รายการถึงกำหนดและใกล้ครบกำหนด ({{ $alerts->count() }})</h5>
@foreach($alerts as $r)
<div><a href="#item-{{ $r->id }}">HR-{{ $r->id }} · {{ $r->title }}</a> — {{ $r->employee?->name }} · {{ $r->due->format('d/m/Y') }}</div>
@endforeach
</section>
@endif
@if($manager)
<section>
<h5>รายงานบุคลากร</h5>
<form class="fields" method="get">
<label>ตั้งแต่<input class="form-control" type="date" name="from" value="{{ $from }}"></label>
<label>ถึง<input class="form-control" type="date" name="to" value="{{ $to }}"></label>
<button class="btn btn-outline-primary">ดูรายงาน</button>
<button class="btn btn-outline-success" name="export" value="csv">ส่งออก CSV</button>
</form>
<div class="fields">
@foreach(['รับเข้า / ออก'=>$hires.' / '.$exits,'อัตราออก'=>$turnover === null ? '—' : $turnover.'%','ต้นทุนรวม (บาท)'=>number_format($cost,2),'ต้นทุนต่อคน'=>$hires ? number_format($cost/$hires,2) : '—','วันเติมอัตราเฉลี่ย'=>$fill === null ? '—' : round($fill,1)] as $name=>$value)
<div class="stat">{{ $name }}<strong>{{ $value }}</strong></div>
@endforeach
</div>
<small>ใช้รายการรับเข้า พ้นสภาพ และปิดอัตราในหน้านี้ อัตราออกใช้จำนวนคนเฉลี่ยต้นงวดและปลายงวด กรุณาลงประวัติเริ่มงานก่อนอ่านผล</small>
</section>
<details><summary>สรุปใบลารายเดือนตามวันเริ่มลา</summary>
<div class="table-responsive"><table class="table"><thead><tr><th>เดือน</th><th>ประเภท</th><th>สถานะ</th><th>ใบ</th><th>วัน</th><th>ชั่วโมง</th></tr></thead><tbody>
@forelse($leaves as $l)
<tr><td>{{ $l->month }}</td><td>{{ $l->leave_type }}</td><td>{{ $l->status }}</td><td>{{ $l->cases_count }}</td><td>{{ $l->days_count ?? 0 }}</td><td>{{ $l->hours_count ?? 0 }}</td></tr>
@empty<tr><td colspan="6">ไม่มีใบลาในช่วงที่เลือก</td></tr>@endforelse
</tbody></table></div></details>
<details open><summary>สร้างรายการ HR</summary>
<form action="{{ route('hr.store') }}" method="post" class="fields" id="hr-new">@csrf
<label>ประเภท<select class="form-select" name="kind" id="hr-kind">
@foreach($labels as $key=>$label)
@continue($key==='hold' && !$owner && !auth()->user()->can('manage payroll'))
<option value="{{ $key }}" @selected(old('kind')===$key)>{{ $label }}</option>
@endforeach
</select></label>
<label>พนักงาน<select name="employee_id" class="form-select"><option value="">เลือกพนักงาน</option>
@foreach($people as $id=>$name)<option value="{{ $id }}" @selected(old('employee_id')==$id)>{{ $name }} (#{{ $id }})</option>@endforeach
</select></label>
<label>ชื่อเอกสาร / รายการ<input class="form-control" name="title" required maxlength="200" value="{{ old('title') }}"></label>
<label>วันที่เริ่ม / วันที่ออก<input type="date" class="form-control" name="starts" required value="{{ old('starts',today()->toDateString()) }}"></label>
<label data-kinds="license training hold consent card probation">วันที่ครบกำหนด<input type="date" name="due" class="form-control" value="{{ old('due') }}"></label>
<label data-kinds="hire hold holiday">ต้นทุน / ยอดกัน / เงินเพิ่มต่อวัน<input type="number" min="0" step=".01" class="form-control" name="amount" value="{{ old('amount') }}"></label>
<label data-kinds="hold">ID งวดเงินเดือน<input type="number" class="form-control" name="payroll_id"></label>
<label data-kinds="license">เตือนล่วงหน้า (วัน)<input name="notice_days" type="number" min="0" max="3650" value="{{ old('notice_days',60) }}" class="form-control"></label>
<label data-kinds="license discipline exit consent">ประเภทเอกสาร / เหตุพ้นสภาพ<input class="form-control" name="subtype" maxlength="80" list="hr-subtypes" required></label>
<datalist id="hr-subtypes">@foreach(['ท.พ. 7','ท.พ. 12','พ.ร.บ. รถยนต์','ภาษีรถยนต์','ใบเตือน','ใบกล่าวโทษ','คำสั่งพักงาน','ลาออกปกติ','ลาออกผิดระเบียบ','เลิกจ้าง','ข้อมูลผู้สมัคร','ข้อมูลพนักงาน'] as $option)<option value="{{ $option }}">@endforeach</datalist>
<label data-kinds="exit">ความเสียหาย (บาท)<input class="form-control" type="number" min="0" step=".01" name="damage"></label>
<label data-kinds="consent">เวอร์ชันข้อความยินยอม<input class="form-control" name="consent_version" maxlength="60" required></label>
<label data-kinds="discipline">ID รายการลงเวลา<input class="form-control" type="number" name="attendance_id"></label>
<label>รายละเอียด / เหตุผล / เลขอ้างอิง<textarea name="note" class="form-control" rows="2">{{ old('note') }}</textarea></label>
<button class="btn btn-primary">บันทึกรายการ</button>
</form>
<small>เอกสารเตือนล่วงหน้า 60 วัน ทดลองงาน 90 วันเตือนล่วงหน้า 10 วัน • รายการส่งภายนอกต้องกรอกหลักฐานหลังส่งจริง • การลบข้อมูลความยินยอมมีผลเฉพาะรายการนี้</small>
</details>
<script>
(() => {
 const type = document.getElementById('hr-kind');
 function refresh() {
  document.querySelectorAll('#hr-new [data-kinds]').forEach(el => {
   el.hidden = !el.dataset.kinds.split(' ').includes(type.value);
   el.querySelector('input').disabled = el.hidden;
  });
 }
 type.addEventListener('change',refresh);refresh();
})();
</script>
@if($owner)
<details><summary>อัตราเงินเดือน รปภ. และค่าวันหยุด</summary>
<p class="mt-2">ใช้วันสิ้นงวดเลือกอัตรา มีผลในงวดที่ยังไม่จ่ายเท่านั้น</p>
<form action="{{ route('hr.rates') }}" method="post" class="fields">@csrf
<label>วันที่มีผล<input type="date" class="form-control" required name="effective"></label>
<label>ประกันสังคม (%)<input class="form-control" type="number" step=".001" min="0" max="100" required name="social"></label>
<label>ภาษีหัก ณ ที่จ่าย (%)<input class="form-control" type="number" step=".001" min="0" max="100" required name="tax"></label>
<label>ค่าแรงต่อวันเมื่อไม่มีเรทรายคน<input name="daily_default" type="number" step=".01" min="0" class="form-control"></label>
<label>OT ต่อชั่วโมงเมื่อไม่มีเรทรายคน<input name="ot_hour_default" type="number" step=".01" min="0" class="form-control"></label>
<label>อนุโลมสาย ณ วันลงเวลา (นาที)<input name="grace_minutes" type="number" min="0" max="1440" class="form-control"></label>
<small>ช่องที่เว้นว่างจะใช้ค่าตั้งต้นระบบ ไม่คัดลอกจากแถวก่อนหน้า</small>
<button class="btn btn-primary">เพิ่มอัตรา</button>
</form>
@foreach($rates as $r)<div>{{ $r->effective }} · ประกันสังคม {{ $r->social }}% · ภาษี {{ $r->tax }}% · ค่าแรง {{ $r->daily_default ?? 'ระบบ' }} · OT {{ $r->ot_hour_default ?? 'ระบบ' }} · อนุโลม {{ $r->grace_minutes ?? 'ระบบ' }}</div>@endforeach
@foreach(\App\Models\PayRoll::where('parent_id',parentId())->where('status','Unpaid')->orderByDesc('id')->limit(50)->get() as $slip)
<form method="post" action="{{ route('hr.holiday',$slip->id) }}" class="my-2">@csrf
#{{ $slip->id }} {{ $people[$slip->guard_id] ?? '' }} · {{ $slip->start_date }} — {{ $slip->end_date }}
<button class="btn btn-sm btn-outline-primary" @disabled((float)$slip->slip_holiday_pay!==0.0)>ใช้ค่าวันหยุดจากวันทำงาน</button>
</form>
@endforeach
</details>
@endif
@endif
<section>
<h5>รายการและประวัติการดำเนินงาน</h5>
<div class="table-responsive"><table class="table"><thead><tr><th>เอกสาร</th><th>พนักงาน</th><th>กำหนด</th><th>สถานะ</th><th>ดำเนินการ</th></tr></thead><tbody>
@forelse($records as $r)
<tr id="item-{{ $r->id }}"><td><a href="{{ route('hr.print',$r->id) }}" target="_blank">HR-{{ $r->id }} / v{{ count($r->history) }} · {{ $r->title }}</a><br>{{ $labels[$r->kind] }}</td>
<td>{{ $r->employee?->name ?? '—' }}</td><td>{{ $r->starts->format('d/m/Y') }}<br>{{ $r->due?->format('d/m/Y') }}</td>
<td>{{ $states[$r->state] }} @if($r->amount !== null)<br>{{ number_format($r->amount,2) }} บาท@endif</td>
<td>
@php
$next = \App\Models\HrRecord::NEXT[$r->kind][$r->state] ?? ($r->state==='returned' ? 'pending' : null);
@endphp
@if($manager && $next && ($owner || !in_array($next,['held','released','approved'])))
<form action="{{ route('hr.advance',$r->id) }}" method="post">@csrf
<input type="hidden" name="state" value="{{ $r->state }}">
@if(in_array($next,['sent','released','pending']) || $r->kind==='vacancy')
<input class="form-control mb-1" name="proof" placeholder="หลักฐาน / เหตุผล">
@endif
<button class="btn btn-sm btn-outline-primary" @if($r->state==='returned') name="action" value="resubmit" @endif @if($next==='anonymized') onclick="return confirm('ลบชื่อและรายละเอียดออกจากรายการนี้ถาวรหรือไม่')" @disabled($r->due->isFuture()) @endif>{{ ['approved'=>'อนุมัติ','pending'=>'ส่งใหม่','held'=>'อนุมัติกันเงิน','released'=>'ปลดรายการ','anonymized'=>'ลบข้อมูลส่วนบุคคล','sent'=>'ยืนยันหลักฐาน','filled'=>'ปิดอัตรา','retired'=>'ยกเลิก','published'=>'ลงประกาศ','interview'=>'บันทึกสัมภาษณ์'][$next] ?? 'ยืนยันเสร็จสิ้น' }}</button>
@if($r->kind==='vacancy' && $r->state==='pending')<button class="btn btn-sm btn-light" name="action" value="return">ส่งกลับ</button>@endif
</form>
@endif
</td></tr>
@empty<tr><td colspan="5">ยังไม่มีรายการ</td></tr>@endforelse
</tbody></table></div>
</section>
</div>
@endsection
