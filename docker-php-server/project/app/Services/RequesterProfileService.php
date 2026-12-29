<?php

namespace App\Services;

use App\Models\ContractUser;
use App\Models\Scheduling;
use App\Models\User;

/**
 * ตำแหน่งและสังกัดของผู้เบิก ใช้ร่วมกันทั้งเว็บ มือถือ และการนำเข้า Excel
 */
class RequesterProfileService
{
    private const POSITIONS = [
        'security guard' => 'พนักงานรักษาความปลอดภัย',
        'security_guard' => 'พนักงานรักษาความปลอดภัย',
        'patrol' => 'สายตรวจ',
        'team leader' => 'หัวหน้าชุด',
        'operations' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ',
        'hr' => 'เจ้าหน้าที่ฝ่ายบุคคล',
        'hr manager' => 'ผู้จัดการฝ่ายบุคคล',
        'finance' => 'เจ้าหน้าที่ฝ่ายการเงิน',
        'purchasing' => 'เจ้าหน้าที่จัดซื้อ',
        'resource' => 'เจ้าหน้าที่คลังสินค้า',
        'warehouse' => 'เจ้าหน้าที่คลังสินค้า',
        'warehouse head' => 'หัวหน้าคลังสินค้า',
        'marketing' => 'เจ้าหน้าที่ฝ่ายการตลาด',
        'marketing manager' => 'ผู้จัดการฝ่ายการตลาด',
        'maid' => 'แม่บ้าน',
        'employee' => 'พนักงาน',
        'manager' => 'ผู้จัดการ',
        'ceo' => 'ผู้บริหาร',
        'owner' => 'เจ้าของ',
    ];

    /** ระบบไม่มีช่องเก็บฝ่ายของพนักงาน จึงใช้ฝ่ายตามประเภทบัญชี ประเภทที่ไม่รู้ฝ่ายปล่อยว่างให้กรอกเอง */
    private const DEPARTMENTS = [
        'patrol' => 'ฝ่ายปฏิบัติการ',
        'team leader' => 'ฝ่ายปฏิบัติการ',
        'operations' => 'ฝ่ายปฏิบัติการ',
        'hr' => 'ฝ่ายบุคคล',
        'hr manager' => 'ฝ่ายบุคคล',
        'finance' => 'ฝ่ายการเงิน',
        'purchasing' => 'ฝ่ายจัดซื้อ',
        'resource' => 'ฝ่ายคลังสินค้า',
        'warehouse' => 'ฝ่ายคลังสินค้า',
        'warehouse head' => 'ฝ่ายคลังสินค้า',
        'marketing' => 'ฝ่ายการตลาด',
        'marketing manager' => 'ฝ่ายการตลาด',
        'ceo' => 'ผู้บริหาร',
    ];

    /**
     * ค่าที่ไม่มีข้อมูลเป็นข้อความว่าง
     *
     * @param  iterable<int>  $userIds
     * @return array<int, array{position: string, affiliation: string}>
     */
    public function forUsers(iterable $userIds): array
    {
        $ids = collect($userIds)->map(fn ($id) => (int) $id)->unique()->values();
        $users = User::with('guards.types')->whereIn('id', $ids)->get();
        $contracts = ContractUser::whereIn('user_id', $ids)->orderByDesc('id')->get()->unique('user_id')->keyBy('user_id');
        $today = now()->toDateString();
        // หน่วยงานที่เข้าเวรวันนี้มาก่อนเวรที่ยังไม่เริ่ม
        $schedules = Scheduling::with('clients')->whereIn('guard_id', $ids)->whereDate('end_date', '>=', $today)
            ->orderByRaw('start_date <= ? desc', [$today])->latest()->get()->unique('guard_id')->keyBy('guard_id');

        $result = [];
        foreach ($users as $user) {
            $type = $this->normalizeType((string) $user->type);
            $contract = $contracts->get($user->id);
            $guardType = $this->clean($user->guards?->types?->name);
            $result[$user->id] = [
                'position' => (self::POSITIONS[strtolower($guardType)] ?? $guardType)
                    ?: $this->clean($contract?->position_label)
                    ?: (self::POSITIONS[$type] ?? (string) $user->type),
                'affiliation' => $this->clean($contract?->unit_name)
                    ?: $this->clean($schedules->get($user->id)?->clients?->name)
                    ?: (self::DEPARTMENTS[$type] ?? ''),
            ];
        }

        return $result;
    }

    /** ประเภทบัญชีบางตัวมีคำต่อท้าย เช่น HR(tip) หรือบัญชีทดสอบ Test - HR2 */
    private function normalizeType(string $type): string
    {
        $type = preg_replace('/^test - |\s*\(.*\)$/', '', strtolower(trim($type)));

        return rtrim($type, '0123456789 ');
    }

    private function clean(?string $value): string
    {
        $value = trim((string) $value);

        return $value === '-' ? '' : $value;
    }
}
