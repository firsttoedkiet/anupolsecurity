@foreach(\Illuminate\Support\Facades\DB::table('leave_limits')->where('parent_id',parentId())->where('guard_id',$person->id)->orderByDesc('year')->get() as $limit)
@php($left=app(\App\Services\LeaveLimits::class)->remaining($limit))
<div class="alert alert-info py-2">
{{ $limit->year }} • {{ \App\Services\LeaveLimits::TYPES[$limit->kind] }} {{ $limit->days }} วัน
เหลือ {{ round($left/$limit->minutes_per_day,3) }} วัน ({{ $left }} นาที) หลังหักใบที่รออนุมัติและอนุมัติแล้ว
• {{ $limit->minutes_per_day }} นาที/วัน • แจ้งล่วงหน้า {{ $limit->notice_days }} วัน
{{ $limit->skip_holidays ? '• ไม่นับวันหยุดบริษัท' : '' }}
</div>
@endforeach
