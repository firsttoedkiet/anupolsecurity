<?php

namespace App\Services;

use App\Models\HrRecord;
use App\Models\PayRoll;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HrPayrollPolicy
{
    public function rates(int $tenant, string $date): ?object
    {
        return DB::table('hr_rates')->where('parent_id',$tenant)
            ->where('effective','<=',$date)->orderByDesc('effective')->first();
    }

    public function addRate(int $tenant, int $actor, array $data): void
    {
        if (PayRoll::where('parent_id',$tenant)->where('status','Paid')
            ->where('end_date','>=',$data['effective'])->exists()) {
            throw ValidationException::withMessages(['effective'=>'วันมีผลทับงวดที่จ่ายแล้ว']);
        }
        DB::table('hr_rates')->insert([
            'parent_id'=>$tenant, 'created_by'=>$actor, 'effective'=>$data['effective'],
            'daily_default'=>$data['daily_default'] ?? null,
            'ot_hour_default'=>$data['ot_hour_default'] ?? null,
            'grace_minutes'=>$data['grace_minutes'] ?? null,
            'social'=>$data['social'], 'tax'=>$data['tax'], 'created_at'=>now(), 'updated_at'=>now(),
        ]);
    }

    public function holidayExtra(int $tenant, array $dates): float
    {
        return (float) HrRecord::where('parent_id',$tenant)->where('kind','holiday')
            ->whereIn('starts',array_unique($dates))->sum('amount');
    }

    public function held(int $tenant, int $payroll): float
    {
        return (float) HrRecord::where('parent_id',$tenant)->where('kind','hold')
            ->where('details->payroll_id',$payroll)->where('state','held')->sum('amount');
    }
}
