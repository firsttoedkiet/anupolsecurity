@extends('layouts.app')
@section('page-title','ตรวจสอบสลิปงวดถัดไป')
@section('content')
<style>@media print{form,nav,aside,header,.no-print{display:none!important}.slip-sheet{break-inside:avoid}}</style>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@forelse($slips as $entry)
@php($s=$entry['slip'])
<section class="card p-4 slip-sheet">
<h4>สลิป #{{ $entry['key']['payroll_id'] }} • {{ auth()->user()->name }}</h4>
<p>{{ $s['period']['start_date'] }} – {{ $s['period']['end_date'] }} • กำหนดจ่าย {{ $s['period']['payment_date'] }} • ยังไม่จ่าย</p>
@foreach(['income_rows'=>'รายได้','deduction_rows'=>'รายการหัก'] as $k=>$label)
<h5>{{ $label }}</h5>
@foreach($s[$k] as $row)
@if(isset($row['amount']))<div class="d-flex justify-content-between"><span>{{ $row['label'] }}</span><b>{{ number_format($row['amount'],2) }}</b></div>@endif
@endforeach
@endforeach
<h4 class="mt-3">สุทธิ {{ number_format($s['summary']['net_salary'],2) }} บาท</h4>
@if(!$entry['balanced'])<p class="alert alert-warning">ยอดสุทธิไม่ตรงกับรายได้หักรายการหัก กรุณาทักท้วงเพื่อให้ตรวจสอบก่อนยืนยัน</p>@endif
@if($entry['previous'])
<p>{{ $entry['previous']->decision==='confirm' ? 'ยืนยันยอดแล้ว' : 'ทักท้วงแล้ว' }} • {{ $entry['previous']->created_at }} {{ $entry['previous']->reason }}</p>
@else
<form method="post" action="{{ route('hr.slip') }}">@csrf
<input type="hidden" name="id" value="{{ $entry['key']['payroll_id'] }}">
<input type="hidden" name="revision" value="{{ $entry['key']['revision'] }}">
<label class="w-100">เหตุผลเมื่อทักท้วง<input name="reason" class="form-control" maxlength="500"></label>
<button name="decision" value="confirm" @disabled(!$entry['balanced']) class="btn btn-success mt-2">ยืนยันยอด</button>
<button name="decision" value="dispute" class="btn btn-outline-danger mt-2">ทักท้วง</button>
</form>
@endif
</section>
@empty
<p>ไม่มีงวดที่กำลังจะจ่าย</p>
@endforelse
@if(count($slips))<button class="btn btn-light no-print" onclick="window.print()">พิมพ์ / บันทึก PDF</button>@endif
@endsection
