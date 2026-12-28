@extends('layouts.app')
@section('page-title', 'สายอนุมัติใบลา')
@section('content')
<div class="card p-4">
<h4>กำหนดผู้อนุมัติตามลำดับ</h4>
<p>เลือกผู้รับผิดชอบตามสายงานจริง ใช้ผู้มีสิทธิ์ leave approve หรือผู้รับผิดชอบที่ Owner มอบหมายเฉพาะรายผ่านศูนย์งาน HR การเปลี่ยนแปลงไม่มีผลกับใบที่ผ่านขั้นแรกแล้ว</p>
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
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
