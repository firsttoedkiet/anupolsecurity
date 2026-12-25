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
@else ไม่มีพนักงานที่เปิดใช้งาน @endif
<a href="{{ route('leave.index') }}" class="mt-3">กลับรายการใบลา</a>
</div>
@endsection
