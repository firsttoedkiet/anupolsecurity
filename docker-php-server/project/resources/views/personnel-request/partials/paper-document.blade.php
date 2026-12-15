@php
    $prSigUrl = function (?string $path) {
        if ($path === null || $path === '') {
            return null;
        }
        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    };
    $qtyDisp = function ($v) {
        return $v !== null ? (string) $v : '';
    };

    $day = '';
    $month = '';
    $year = '';
    if ($personnelRequest->document_date) {
        $parts = explode(' ', dateFormatThaiBuddhist($personnelRequest->document_date));
        if (count($parts) >= 3) {
            $day = $parts[0];
            $month = $parts[1];
            $year = $parts[2];
        }
    }
@endphp

<div class="paper-form" style="background-color: #fff; overflow-x: auto;">
    <div style="width: 100%;">
        <table class="paper-table" style="width: 100%; border-collapse: collapse; border: 1px solid #000; font-family: 'Sarabun', sans-serif; font-size: 14px; line-height: 1.3;">
            <tbody>
                <tr>
                    <td colspan="2" class="text-center font-weight-bold" style="font-size: 16px; padding: 4px; border: 1px solid #000; text-align: center; font-weight: bold;">ใบแจ้งขออัตรากำลังคน</td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex; justify-content: flex-end; width: 100%; padding-right: 20px;">
                            <div style="width: 60px; text-align: right; padding-right: 10px;">วันที่</div>
                            <div style="width: 80px; text-align: center;">{{ $day }}</div>
                            <div style="width: 60px; text-align: right; padding-right: 10px;">เดือน</div>
                            <div style="width: 120px; text-align: center;">{{ $month }}</div>
                            <div style="width: 60px; text-align: right; padding-right: 10px;">พ.ศ.</div>
                            <div style="width: 80px; text-align: center;">{{ $year }}</div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex;">
                            <div style="width: 60px;">ข้าพเจ้า</div>
                            <div style="flex: 1;">{{ $personnelRequest->requester_first_name }}</div>
                            <div style="width: 70px;">นามสกุล</div>
                            <div style="flex: 1;">{{ $personnelRequest->requester_last_name }}</div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex;">
                            <div style="width: 60px;">ตำแหน่ง</div>
                            <div style="flex: 1;">{{ $personnelRequest->requester_position }}</div>
                            <div style="width: 70px;">หน่วยงาน</div>
                            <div style="flex: 1;">{{ $personnelRequest->requester_department }}</div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        มีความประสงค์จะขอกำลังคนในตำแหน่งหน้าที่ดังต่อไปนี้
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex;">
                            <div style="flex: 1; padding-left: 10px;">1. ตำแหน่ง พนักงานรักษาความปลอดภัย(ผู้ชาย)</div>
                            <div style="width: 250px; display: flex;">
                                <div style="width: 60px;">จำนวน</div>
                                <div style="flex: 1; text-align: center;">{{ $qtyDisp($personnelRequest->qty_security_guard_male) }}</div>
                                <div style="width: 40px; text-align: right;">คน</div>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex;">
                            <div style="flex: 1; padding-left: 10px;">2. ตำแหน่ง พนักงานรักษาความปลอดภัย (ผู้หญิง)</div>
                            <div style="width: 250px; display: flex;">
                                <div style="width: 60px;">จำนวน</div>
                                <div style="flex: 1; text-align: center;">{{ $qtyDisp($personnelRequest->qty_security_guard_female) }}</div>
                                <div style="width: 40px; text-align: right;">คน</div>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex;">
                            <div style="width: 100px;">วันที่ต้องการ</div>
                            <div style="flex: 1; padding-left: 20px;">
                                @if ($personnelRequest->required_date)
                                    @php
                                        $reqDateParts = explode(' ', dateFormatThaiBuddhist($personnelRequest->required_date));
                                        $reqDay = $reqDateParts[0] ?? '';
                                        $reqMonth = $reqDateParts[1] ?? '';
                                        $reqYear = $reqDateParts[2] ?? '';
                                    @endphp
                                    วันที่ &nbsp;&nbsp;&nbsp;&nbsp; {{ $reqDay }} &nbsp;&nbsp;&nbsp;&nbsp; {{ $reqMonth }} &nbsp;&nbsp;&nbsp;&nbsp; {{ $reqYear }}
                                @else
                                    วันที่ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; เดือน &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; พ.ศ.
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="font-weight-bold" style="padding: 4px 8px; border: 1px solid #000; font-weight: bold;">วัตถุประสงค์ในการขอ</td>
                </tr>
                @php
                    $purposesList = is_array($personnelRequest->purposes) ? $personnelRequest->purposes : [];
                    if(count($purposesList) == 0) $purposesList = [' ', ' '];
                @endphp
                @foreach($purposesList as $i => $line)
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex;">
                            <div style="width: 60px; text-align: center;">{{ $i + 1 }}</div>
                            <div style="flex: 1; white-space: pre-wrap;">{{ trim($line) !== '' ? $line : '&nbsp;' }}</div>
                        </div>
                    </td>
                </tr>
                @endforeach
                
                <tr>
                    <td colspan="2" class="font-weight-bold" style="padding: 4px 8px; border: 1px solid #000; font-weight: bold;">คุณสมบัติ / อ้างอิง JD</td>
                </tr>
                @php
                    $qualList = is_array($personnelRequest->qualifications) ? $personnelRequest->qualifications : [];
                    if(count($qualList) == 0) $qualList = [' ', ' ', ' '];
                @endphp
                @foreach($qualList as $i => $line)
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex;">
                            <div style="width: 60px; text-align: center;">{{ $i + 1 }}</div>
                            <div style="flex: 1; white-space: pre-wrap;">{{ trim($line) !== '' ? $line : '&nbsp;' }}</div>
                        </div>
                    </td>
                </tr>
                @endforeach

                <tr>
                    <td colspan="2" class="font-weight-bold" style="padding: 4px 8px; border: 1px solid #000; font-weight: bold;">ลักษณะงานที่ต้องรับผิดชอบ / อ้างอิง JD</td>
                </tr>
                @php
                    $respList = is_array($personnelRequest->responsibilities) ? $personnelRequest->responsibilities : [];
                    if(count($respList) == 0) $respList = [' ', ' ', ' '];
                @endphp
                @foreach($respList as $i => $line)
                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000;">
                        <div style="display: flex;">
                            <div style="width: 60px; text-align: center;">{{ $i + 1 }}</div>
                            <div style="flex: 1; white-space: pre-wrap;">{{ trim($line) !== '' ? $line : '&nbsp;' }}</div>
                        </div>
                    </td>
                </tr>
                @endforeach

                <tr>
                    <td colspan="2" style="padding: 4px 8px; border: 1px solid #000; height: 80px; vertical-align: top;">
                        <div style="display: flex; justify-content: space-between; height: 100%;">
                            <div style="padding-top: 10px; padding-left: 60px;">
                                จึงเรียนมาเพื่อโปรดพิจารณาอนุมัติ
                            </div>
                            <div style="text-align: center; padding-right: 40px; padding-top: 10px;">
                                <div style="display: flex; align-items: flex-end; justify-content: center;">
                                    <div style="margin-right: 10px;">ลงชื่อ</div>
                                    <div style="width: 180px; text-align: center;">
                                        @if ($u = $prSigUrl($personnelRequest->requester_signature))
                                            <img src="{{ $u }}" alt="" style="max-height: 40px; max-width: 160px; vertical-align: bottom;">
                                        @else
                                            <br><br>
                                        @endif
                                    </div>
                                    <div style="margin-left: 10px;">ผู้ยื่นคำขอ</div>
                                </div>
                                <div style="margin-top: 5px;">
                                    ( {{ $personnelRequest->requester_first_name }} {{ $personnelRequest->requester_last_name }} )
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="width: 50%; padding: 4px 8px; border: 1px solid #000; vertical-align: top; height: 110px;">
                        <div style="text-align: center; margin-bottom: 5px;">ความคิดเห็น</div>
                        <div style="padding: 0 10px; min-height: 30px; white-space: pre-wrap;">{{ $personnelRequest->hr_comment }}</div>
                        
                        <div style="margin-top: 10px; text-align: center;">
                            <div style="display: flex; align-items: flex-end; justify-content: center;">
                                <div style="margin-right: 10px;">ลงชื่อ</div>
                                <div style="width: 220px; border-bottom: 1px solid #000; text-align: center; height: 40px;">
                                    @if ($u = $prSigUrl($personnelRequest->hr_signature))
                                        <img src="{{ $u }}" alt="" style="max-height: 40px; max-width: 200px; vertical-align: bottom;">
                                    @endif
                                </div>
                            </div>
                            <div style="margin-top: 5px;">ฝ่ายทรัพยากรมนุษย์</div>
                        </div>
                    </td>
                    <td style="width: 50%; padding: 4px 8px; border: 1px solid #000; vertical-align: top; height: 110px;">
                        <div style="text-align: center; margin-bottom: 5px;">ความคิดเห็น</div>
                        <div style="padding: 0 10px; min-height: 30px; white-space: pre-wrap;">{{ $personnelRequest->director_comment }}</div>
                        
                        <div style="margin-top: 10px; text-align: center;">
                            <div style="display: flex; align-items: flex-end; justify-content: center;">
                                <div style="margin-right: 10px;">ลงชื่อ</div>
                                <div style="width: 220px; border-bottom: 1px solid #000; text-align: center; height: 40px;">
                                    @if ($u = $prSigUrl($personnelRequest->director_signature))
                                        <img src="{{ $u }}" alt="" style="max-height: 40px; max-width: 200px; vertical-align: bottom;">
                                    @endif
                                </div>
                            </div>
                            <div style="margin-top: 5px;">กรรมการผู้จัดการ</div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
