<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\PayRollController as PayrollApi;
use App\Models\PayRoll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrSlipController extends Controller
{
    public function preview(Request $request, PayrollApi $api)
    {
        $user = $request->user();
        abort_unless($user->type === 'security guard',403);
        return DB::transaction(function () use ($request,$api,$user) {
            $query = PayRoll::where('parent_id',parentId())->where('guard_id',$user->id)
                ->where(fn($q)=>$q->where('payroll_kind','guard')->orWhereNull('payroll_kind'))
                ->where('status','Unpaid')->where('payment_date','>=',today()->toDateString());
            $date = (clone $query)->min('payment_date');
            $items = $date ? $query->where('payment_date',$date)->orderBy('id')->lockForUpdate()->get() : collect();
            $slips = [];
            if ($request->isMethod('post')) {
                $data=$request->validate(['id'=>'required|integer','revision'=>'required|string|size:64',
                    'decision'=>'required|in:confirm,dispute','reason'=>'required_if:decision,dispute|nullable|string|max:500']);
                $items=$items->where('id',(int)$data['id']);
                abort_if($items->isEmpty(),409);
            }
            foreach ($items as $item) {
                $slip=$api->show($request,$item->id)->getData(true)['data']['thai_slip'];
                $key=['parent_id'=>parentId(),'payroll_id'=>$item->id,'employee_id'=>$user->id,
                    'revision'=>hash('sha256',json_encode([$item->getRawOriginal('updated_at'),$slip],JSON_THROW_ON_ERROR))];
                $totals=$slip['summary'];
                $expected=max(0,round(($totals['sum_income'] ?? 0)-($totals['sum_deduction'] ?? 0),2));
                $balanced=abs($expected-$totals['net_salary'])<0.005;
                $previous=DB::table('hr_slip_responses')->where($key)->first();
                if ($request->isMethod('post')) {
                    abort_if($previous || $data['revision']!==$key['revision'],409,'ข้อมูลเปลี่ยนแล้ว กรุณาเปิดใหม่');
                    abort_if(!$balanced && $data['decision']==='confirm',422,'ยอดสุทธิไม่ตรงกับรายการ');
                    DB::table('hr_slip_responses')->insert($key+['decision'=>$data['decision'],
                        'reason'=>$data['decision']==='dispute' ? trim($data['reason']) : null,'created_at'=>now()]);
                    return redirect()->route('hr.slip');
                }
                $slips[]=compact('slip','key','previous','balanced');
            }
            return response()->view('hr.slip',compact('slips'))->header('Cache-Control','private, no-store');
        });
    }
}
