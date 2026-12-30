<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use Illuminate\Http\Request;

class RehireReviewController extends Controller
{
    public const FLAGS = ['fraud'=>'ทุจริต', 'abandonment'=>'ทิ้งงาน', 'blacklist'=>'บัญชีดำ'];

    public function check(Request $request)
    {
        abort_unless($request->user()->can('manage job application') && $request->user()->can('create job application'), 403);
        $data = $request->validate(['number'=>'required|digits:13']);
        // เลขบัตรเข้ารหัสในฐานข้อมูล ค้นด้วย SQL ไม่เจอ ต้องถอดรหัสแล้วเทียบ
        $matches = JobApplication::where('parent_id', parentId())
            ->whereNotNull('id_card_number')
            ->get(['id','status','rehire_review','id_card_number'])
            ->filter(fn ($job) => str_replace(['-', ' '], '', (string) $job->id_card_number) === $data['number']);
        // Audit the lookup without storing national identification numbers.
        \Illuminate\Support\Facades\DB::table('hr_lookup_events')->insert([
            'parent_id'=>parentId(), 'actor_id'=>$request->user()->id,
            'application_ids'=>json_encode($matches->modelKeys()), 'created_at'=>now(),
        ]);
        $labels = [];
        if ($matches->isNotEmpty()) {
            $labels[] = $matches->contains('status','accepted') ? 'เคยรับเข้าทำงาน' : 'เคยสมัคร';
        }
        foreach ($matches->pluck('rehire_review')->unique() as $flag) {
            if (isset(self::FLAGS[$flag])) {
                $labels[] = self::FLAGS[$flag];
            }
        }
        return response()->json(['labels'=>$labels])->header('Cache-Control', 'no-store');
    }

    public function record(Request $request, int $id)
    {
        abort_unless($request->user()->type === 'owner' && $request->user()->can('manage job application'), 403);
        $data = $request->validate(['flag'=>'present|nullable|in:fraud,abandonment,blacklist']);
        $job = JobApplication::where('parent_id', parentId())->where('status','accepted')->findOrFail($id);
        abort_unless(preg_match('/^[0-9]{13}$/', str_replace(['-', ' '], '', (string) $job->id_card_number)), 422);
        $job->rehire_review = $data['flag'];
        $job->rehire_review_by = $request->user()->id;
        $job->rehire_review_at = now();
        $job->save();
        return back()->with('success','บันทึกสถานะตรวจประวัติแล้ว');
    }
}
