@extends('layouts.app')
@section('page-title', 'สายอนุมัติใบลา')
@section('content')
<div class="card p-4">
<h4>กำหนดผู้อนุมัติตามลำดับ</h4>
<p>เลือกผู้รับผิดชอบตามสายงานจริง ใช้ผู้มีสิทธิ์ leave approve หรือผู้รับผิดชอบที่ Owner มอบหมายเฉพาะรายผ่านศูนย์งาน HR การเปลี่ยนแปลงไม่มีผลกับใบที่ผ่านขั้นแรกแล้ว</p>
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<h5 class="mt-2">ตั้งให้หลายคนพร้อมกัน</h5>
<div class="row g-3 mb-4">
@foreach ($groups as $group => $info)
<div class="col-lg-6"><form method="post" action="{{ route('leave.routing.bulk') }}" class="border rounded p-3 h-100">@csrf
<input type="hidden" name="group" value="{{ $group }}">
<div class="fw-semibold">{{ $info['label'] }} {{ number_format($info['total']) }} คน</div>
<div class="{{ $info['unset'] ? 'text-danger' : 'text-success' }}">{{ $info['unset'] ? 'ยังไม่ได้ตั้งสาย '.number_format($info['unset']).' คน ใบลาของคนกลุ่มนี้ยังอนุมัติไม่ได้' : 'ตั้งครบทุกคนแล้ว' }}</div>
@if ($group === 'guard')
<label class="mt-3" for="bulk-client">เฉพาะ รปภ. ที่มีตารางงานกับลูกค้า</label>
<select class="form-select" id="bulk-client" name="client"><option value="">ทุกลูกค้า</option>
@foreach ($clients as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
</select>
@endif
@foreach (\App\Services\LeaveReviewService::GROUP_STAGES[$group] as $stage)
<label class="mt-3" for="bulk-{{ $group }}-{{ $loop->index }}">{{ $loop->iteration }}. {{ $stage }}</label>
<select required name="reviewers[]" class="form-select" id="bulk-{{ $group }}-{{ $loop->index }}">
<option value="">เลือกผู้อนุมัติ</option>
@foreach ($reviewers as $person)
@continue(!app(\App\Services\LeaveReviewService::class)->matchesStage($person, $stage))
<option value="{{ $person->id }}">{{ $person->name }} (#{{ $person->id }})</option>
@endforeach
</select>
@endforeach
<div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="overwrite" value="1" id="bulk-over-{{ $group }}"><label class="form-check-label" for="bulk-over-{{ $group }}">เปลี่ยนคนที่ตั้งไว้แล้วด้วย</label></div>
<button class="btn btn-primary mt-3">ตั้งสายให้กลุ่มนี้</button></form></div>
@endforeach
</div>
<h5>ตั้งรายคน</h5>
@if ($employee)
<form method="get"><label>พนักงาน</label>
<select class="form-select" name="employee" onchange="this.form.submit()">
@foreach ($employees as $person)
<option value="{{ $person->id }}" @selected($employee->id == $person->id)>{{ $person->name }} (#{{ $person->id }})</option>
@endforeach
</select></form>
<form method="post" action="{{ route('leave.routing.store') }}">@csrf
<input type="hidden" name="employee" value="{{ $employee->id }}">
@foreach ($stages as $stage)
<label class="mt-3">{{ $loop->iteration }}. {{ $stage }}</label>
<select required name="reviewers[]" class="form-select">
<option value="">เลือกผู้อนุมัติ</option>
@foreach ($reviewers as $person)
@continue($person->id == $employee->id || !app(\App\Services\LeaveReviewService::class)->matchesStage($person, $stage))
<option value="{{ $person->id }}" @selected(($assigned[$stage] ?? null) == $person->id)>{{ $person->name }} (#{{ $person->id }})</option>
@endforeach
</select>
@endforeach
<button class="btn btn-primary mt-3">บันทึก</button></form>
<h5 class="mt-4">สิทธิ์ลารายปี • {{ $employee->name }}</h5>
@include('leave.limits',['person'=>$employee])
<form action="{{ route('leave.limits') }}" method="post" class="row g-2">@csrf
<input type="hidden" name="guard_id" value="{{ $employee->id }}">
<label class="col-md-2">ปี ค.ศ.<input class="form-control" type="number" name="year" required value="{{ now()->year }}"></label>
<label class="col-md-2">ประเภท<select class="form-select" name="kind">@foreach(\App\Services\LeaveLimits::TYPES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
<label class="col-md-2">สิทธิ์ (วัน)<input class="form-control" type="number" step=".01" min="0" name="days" required></label>
<label class="col-md-3">นาทีทำงานต่อวัน<input class="form-control" type="number" step="2" name="minutes_per_day" required></label>
<label class="col-md-3">แจ้งล่วงหน้า (วัน)<input class="form-control" type="number" name="notice_days" required min="0"></label>
<label><input type="checkbox" name="skip_holidays" value="1"> ไม่นับวันหยุดบริษัทในโควตา</label>
<small>ตั้งซ้ำปีและประเภทเดิมเพื่อปรับสิทธิ์ • ลากิจฉุกเฉินยกเว้นการแจ้งล่วงหน้า • ประเภทที่ยังไม่ได้ตั้งไม่จำกัดโควตา</small>
<div><button class="btn btn-primary">บันทึกสิทธิ์ลา</button></div></form>
@else ไม่มีพนักงานที่เปิดใช้งาน @endif
<a href="{{ route('leave.index') }}" class="mt-3">กลับรายการใบลา</a>
</div>
@endsection
