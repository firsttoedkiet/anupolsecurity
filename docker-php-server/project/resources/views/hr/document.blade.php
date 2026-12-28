<!doctype html><html lang="th"><meta charset="utf-8">
<title>HR-{{ $record->id }}</title>
<style>
body{font:16px/1.6 Tahoma,sans-serif;color:#15344a}main{margin:24px auto;max-width:740px;border-top:6px solid #078379;padding:20px}
small{color:#006c65}button{padding:10px 20px} @media print{button{display:none}body,main{margin:0}}
@if($record->kind==='card')
@page{size:85.6mm 53.98mm;margin:0}main{width:85.6mm;height:53.98mm;box-sizing:border-box;font-size:11px;padding:4mm;background:#eef9f7}h2{margin:4px 0}
@endif
</style>
<main><small>ANUPOL SECURITY • HR-{{ $record->id }} / v{{ count($record->history) }}</small>
<h2>{{ $record->title }}</h2>
<b>{{ $record->employee?->name }} @if($record->employee_id) #{{ $record->employee_id }} @endif</b>
<div>{{ $record->starts->format('d/m/Y') }} @if($record->due) — {{ $record->due->format('d/m/Y') }} @endif</div>
@if($record->kind==='card')บัตรพนักงานชั่วคราว
@else
@if(isset($record->details['subtype']))<p>ประเภท • {{ $record->details['subtype'] }}</p>@endif
@if(isset($record->details['damage']))<p>ความเสียหาย {{ number_format($record->details['damage'],2) }} บาท</p>@endif
@if(isset($record->details['consent_version']))<p>ข้อความยินยอมรุ่น {{ $record->details['consent_version'] }}</p>@endif
<p>{{ $record->details['note'] ?? '' }}</p>
@if($attendance)<p>ลงเวลา #{{ $attendance->id }} • {{ $attendance->date }} {{ $attendance->start_time }} — {{ $attendance->end_time }}</p>@endif
@if($record->amount !== null)<p>{{ number_format($record->amount,2) }} บาท</p>@endif
@foreach($record->history as $event)
<div>{{ $event['at'] }} · {{ \App\Models\HrRecord::STATES[$event['state']] }} โดย #{{ $event['by'] }} {{ $event['proof'] ?? '' }}</div>
@endforeach
@endif
</main><button onclick="window.print()">พิมพ์ / บันทึก PDF</button></html>
