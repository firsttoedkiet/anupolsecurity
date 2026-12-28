<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\User;
use Carbon\CarbonImmutable as Day;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveLimits
{
    public const TYPES = ['personal'=>'ลากิจ','emergency_personal'=>'กิจฉุกเฉิน','sick'=>'ลาป่วย','vacation'=>'พักร้อน','other'=>'อื่น ๆ'];

    private function lockEmployee(int $tenant, int $id): void
    {
        User::where('parent_id',$tenant)->lockForUpdate()->findOrFail($id);
    }

    public function configure(int $tenant, int $actor, array $data): void
    {
        DB::transaction(function () use ($tenant,$actor,$data) {
            $this->lockEmployee($tenant,$data['guard_id']);
            $key = ['parent_id'=>$tenant,'guard_id'=>$data['guard_id'],'year'=>$data['year'],'kind'=>$data['kind']];
            $values = ['days'=>$data['days'],'minutes_per_day'=>$data['minutes_per_day'],
                'notice_days'=>$data['kind']==='emergency_personal' ? 0 : $data['notice_days'],
                'skip_holidays'=>$data['skip_holidays'] ?? false,'updated_by'=>$actor,'updated_at'=>now()];
            if ($this->remaining((object)($key+$values)) < 0) {
                throw ValidationException::withMessages(['days'=>'สิทธิ์น้อยกว่ายอดที่ใช้และรออนุมัติ']);
            }
            DB::table('leave_limits')->updateOrInsert($key,$values);
        });
    }

    private function minutes(object $rule, Leave $leave): int
    {
        $year = Day::createMidnightDate($rule->year,1,1);
        $from = Day::parse($leave->start_date)->max($year)->startOfDay();
        $to = Day::parse($leave->end_date)->min($year->endOfYear())->startOfDay();
        $count = (int)$from->diffInDays($to)+1;
        if ($rule->skip_holidays) {
            $count -= DB::table('hr_records')->where('parent_id',$rule->parent_id)->where('kind','holiday')
                ->whereBetween('starts',[$from->toDateString(),$to->toDateString()])->distinct()->count('starts');
        }
        if ($count <= 0) return 0;
        return match ($leave->leave_unit) {
            'hour' => (int)Day::parse($leave->hourly_from_time)->diffInMinutes(Day::parse($leave->hourly_to_time)),
            'half_day' => (int)round($rule->minutes_per_day/2),
            default => $count*$rule->minutes_per_day,
        };
    }

    public function remaining(object $rule, ?int $except = null): int
    {
        $used = Leave::where('parent_id',$rule->parent_id)->where('guard_id',$rule->guard_id)
            ->where('leave_type',$rule->kind)->whereIn('status',['Pending','Approve','Approved'])
            ->where('start_date','<=',$rule->year.'-12-31')->where('end_date','>=',$rule->year.'-01-01')
            ->when($except,fn($q)=>$q->where('id','<>',$except))
            ->get()->sum(fn($leave)=>$this->minutes($rule,$leave));
        return (int)round($rule->days*$rule->minutes_per_day)-$used;
    }

    public function save(Leave $leave): void
    {
        DB::transaction(function () use ($leave) {
            $this->lockEmployee($leave->parent_id,$leave->guard_id);
            $start = Day::parse($leave->start_date);
            $end = Day::parse($leave->end_date);
            $rules = DB::table('leave_limits')->where('parent_id',$leave->parent_id)
                ->where('guard_id',$leave->guard_id)->where('kind',$leave->leave_type)->get()->keyBy('year');
            if ($rules->isNotEmpty()) {
                for ($year=$start->year;$year<=$end->year;$year++) {
                    $rule = $rules->get($year);
                    if (!$rule) throw ValidationException::withMessages(['start_date'=>"ยังไม่กำหนดสิทธิ์ปี $year"]);
                    if ($rule->notice_days && $start->lt(today()->addDays($rule->notice_days))) {
                        throw ValidationException::withMessages(['start_date'=>"ต้องแจ้งล่วงหน้าอย่างน้อย $rule->notice_days วัน"]);
                    }
                    if ($this->minutes($rule,$leave)>$this->remaining($rule,$leave->id)) {
                        throw ValidationException::withMessages(['end_date'=>"เกินสิทธิ์ลาปี $year"]);
                    }
                }
            }
            $leave->save();
        });
    }
}
