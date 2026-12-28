@php
    $pdfMode = $pdfMode ?? false;
    $contractSigSrc = function (?string $path) use ($pdfMode) {
        if ($path === null || $path === '') {
            return null;
        }
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }
        if ($pdfMode) {
            return 'data:image/png;base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($path));
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    };
@endphp
@include('partials.print-company-letterhead', [
    'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
    'letterheadPdfMode' => $pdfMode,
])

<div class="card bg-white">
    <div class="card-body p-4 paper-form"
        @unless ($pdfMode) style="font-family: 'Sarabun', sans-serif; font-size: 14px; line-height: 1.8;" @endunless>
        @php $duration = $contractUser->duration; @endphp
        <h3 class="text-center fw-bold mb-3" style="text-decoration: underline;">หนังสือสัญญาจ้างพนักงาน</h3>
        <p class="text-end mb-2"@unless ($pdfMode) style="font-size: 13px;" @endunless>เขียนที่ บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป
            จำกัด</p>
        <p class="text-end mb-4"@unless ($pdfMode) style="font-size: 13px;" @endunless>วันที่
            {{ $contractUser->start_date ? $contractUser->start_date->format('d') : '..............' }} เดือน
            {{ $contractUser->start_date ? $contractUser->start_date->locale('th')->translatedFormat('F') : '................' }}
            พ.ศ.
            {{ $contractUser->start_date ? $contractUser->start_date->copy()->addYears(543)->format('Y') : '...............' }}
        </p>

        <p class="mb-4" style="text-indent: 50px;{{ $pdfMode ? '' : ' text-align: justify; word-spacing: 2px;' }}">
            สัญญาฉบับนี้ทำขึ้นระหว่าง บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด
            ซึ่งต่อไปในสัญญานี้เรียกว่า "นายจ้าง" ฝ่ายหนึ่งกับ
            {{ $contractUser->title_prefix ?? 'นาย/นาง/นางสาว' }}
            <strong>{{ optional($contractUser->user)->name ?? '............................................................................' }}</strong>
            ซึ่งต่อไปในสัญญานี้เรียกว่า "ลูกจ้าง" อีกฝ่ายหนึ่ง โดยทั้งสองฝ่ายตกลงทำสัญญาดังมีข้อความต่อไปนี้
        </p>

        <h6 class="fw-bold mb-2" style="text-indent: 50px;">ข้อ 1. "นายจ้าง" ตกลงว่าจ้าง และ "ลูกจ้าง"
            ตกลงรับจ้างทำงานในตำแหน่ง</h6>
        <div class="mb-2" style="padding-left: 50px;">
            <div class="d-flex flex-wrap mb-1">
                <div class="me-5">
                    <span class="me-2 check-mark"
                        style="font-size: 1.2em;">{{ $contractUser->position_type === 'manager' ? '☑' : '☐' }}</span>ผู้จัดการหน่วยงาน
                </div>
                <div class="me-5">
                    <span class="me-2 check-mark"
                        style="font-size: 1.2em;">{{ $contractUser->position_type === 'patrol' ? '☑' : '☐' }}</span>สายตรวจ
                </div>
                <div>
                    <span class="me-2 check-mark"
                        style="font-size: 1.2em;">{{ $contractUser->position_type === 'other' ? '☑' : '☐' }}</span>อื่นๆ
                    (ระบุ)
                    {{ $contractUser->position_type === 'other' ? $contractUser->position_other ?? '....................................................' : '....................................................' }}
                </div>
            </div>
            <div class="d-flex flex-wrap">
                <div class="me-5">
                    <span class="me-2 check-mark"
                        style="font-size: 1.2em;">{{ $contractUser->position_type === 'supervisor' ? '☑' : '☐' }}</span>หัวหน้าชุดพนักงานรักษาความปลอดภัย
                </div>
                <div>
                    <span class="me-2 check-mark"
                        style="font-size: 1.2em;">{{ $contractUser->position_type === 'security_guard' ? '☑' : '☐' }}</span>พนักงานรักษาความปลอดภัย
                </div>
            </div>
        </div>

        <p class="mb-3">ประจำหน่วยงาน
            {{ $contractUser->unit_name ?? '...................................................................................................................................................................................' }}
        </p>

        <p class="mb-2">
            ข้าพเจ้า ตกลงทำสัญญาเข้าทำงานกับ "บริษัท" ตั้งแต่ วันที่
            {{ $contractUser->start_date ? $contractUser->start_date->format('d') : '..............' }}
            เดือน
            {{ $contractUser->start_date ? $contractUser->start_date->locale('th')->translatedFormat('F') : '.............................' }}
            พ.ศ.
            {{ $contractUser->start_date ? $contractUser->start_date->copy()->addYears(543)->format('Y') : '...................' }}
            ถึง <br>
            วันที่ {{ $contractUser->end_date ? $contractUser->end_date->format('d') : '..............' }}
            เดือน
            {{ $contractUser->end_date ? $contractUser->end_date->locale('th')->translatedFormat('F') : '.............................' }}
            พ.ศ.
            {{ $contractUser->end_date ? $contractUser->end_date->copy()->addYears(543)->format('Y') : '...................' }}
            มีกำหนดระยะเวลา
            {{ isset($duration['years']) && $duration['years'] !== '' ? $duration['years'] : '0' }}
            ปี
            {{ isset($duration['months']) && $duration['months'] !== '' ? $duration['months'] : '0' }}
            เดือน {{ isset($duration['days']) && $duration['days'] !== '' ? $duration['days'] : '0' }}
            วัน
        </p>
        <p class="mb-1">
            ในอัตราค่าจ้าง {{ number_format($contractUser->hourly_rate ?? 0) }} บาท /8 ชั่วโมง
            ({{ bahtText($contractUser->hourly_rate ?? 0) }})
        </p>
        <p class="mb-4">
            (ตามประกาศค่าจ้างขั้นต่ำตามประกาศคณะกรรมการค่าจ้าง)
        </p>

        @if ($contractSetting ?? null)
            <h6 class="fw-bold mt-4" style="text-indent: 50px;">ข้อ 2. วัน เวลาทำงาน</h6>
            @if ($contractSetting->contract_clause_2_1)
                <p class="mb-2" style="padding-left: 80px; text-indent: -20px;">2.1
                    {{ $contractSetting->contract_clause_2_1 }}</p>
            @endif
            @if ($contractSetting->contract_clause_2_2)
                <p class="mb-2" style="padding-left: 80px; text-indent: -20px;">2.2
                    {{ $contractSetting->contract_clause_2_2 }}</p>
            @endif
            @if ($contractSetting->contract_clause_2_3)
                <p class="mb-2" style="padding-left: 80px; text-indent: -20px;">2.3
                    {{ $contractSetting->contract_clause_2_3 }}</p>
            @endif
            @if ($contractSetting->contract_clause_2_4)
                <p class="mb-2" style="padding-left: 80px; text-indent: -20px;">2.4
                    {{ $contractSetting->contract_clause_2_4 }}</p>
            @endif
            @if ($contractSetting->contract_clause_2_5)
                <p class="mb-2" style="padding-left: 80px; text-indent: -20px;">2.5 {!! nl2br(e($contractSetting->contract_clause_2_5)) !!}
                </p>
            @endif

            @if ($contractSetting->contract_clause3_transfer)
                <p class="mb-2 mt-3" style="text-indent: 50px;"><span class="fw-bold">ข้อ 3. กรณีหน่วยงานประจำขอเปลี่ยนตัวลูกจ้าง</span> {{ $contractSetting->contract_clause3_transfer }}</p>
            @endif

            @if ($contractSetting->clauseItems->count() > 0)
                <div style="page-break-before: always;"></div>

                @include('partials.print-company-letterhead', [
                    'letterheadRowClass' => 'row align-items-start mb-3 pb-3 pt-5',
                    'letterheadPdfMode' => $pdfMode,
                ])

                @foreach ($contractSetting->clauseItems as $clause)
                    @if ($clause->content)
                        @if (strpos($clause->title ?? '', 'ข้อ 11') !== false || strpos($clause->title ?? '', 'ข้อ 17') !== false)
                            <div style="page-break-before: always;"></div>

                            @include('partials.print-company-letterhead', [
                                'letterheadRowClass' => 'row align-items-start mb-3 pb-3 pt-5',
                                'letterheadPdfMode' => $pdfMode,
                            ])
                        @endif

                        <p class="mb-2 mt-3" style="text-indent: 50px;"><span class="fw-bold">{{ $clause->title ?: '' }}</span> {!! nl2br(e($clause->content)) !!}</p>
                    @endif
                @endforeach
            @endif

            <p class="mb-2 mt-4" style="text-indent: 50px;{{ $pdfMode ? '' : ' text-align: justify; word-spacing: 2px;' }}">
                เงื่อนไขอื่นใดที่ไม่ได้ระบุไว้ในสัญญาจ้างฉบับนี้
                ให้มีผลบังคับใช้ได้ตามที่ได้ระบุไว้ในคู่มือพนักงาน กฎระเบียบข้อบังคับที่มีอยู่ก่อน
                และหลังการทำสัญญานี้ ข้อปฏิบัติและกฎระเบียบของการจ้างงานที่กล่าวมานี้
                อาจมีการเปลี่ยนแปลงภายหลังได้ โดยคู่สัญญาทั้งสองฝ่ายได้อ่านและเข้าใจข้อความในสัญญาฉบับนี้โดยตลอด
                แล้วโดยเห็นว่าถูกต้องและตรงตามความประสงค์ แล้วจึงได้ลงลายมือชื่อไว้เป็นหลักฐานต่อหน้าพยาน
            </p>

            <p class="text-center fw-bold mt-5 mb-5" style="text-decoration: underline;">
                ข้าพเจ้าได้อ่านและเข้าใจเนื้อหาใจความเป็นอย่างดี ยินดีรับเงื่อนไขสัญญาจ้างงานนี้
            </p>

            @php
                $employeeSigPath = $employeeSignaturePath
                    ?? app(\App\Services\ContractUserEmployeeSignatureResolverService::class)
                        ->resolveEmployeeSignaturePath($contractUser);
                $sigE = $contractSigSrc($employeeSigPath);
                $sigEr = $contractSigSrc($contractUser->employer_signature);
                $sigW1 = $contractSigSrc($contractUser->witness1_signature);
                $sigW2 = $contractSigSrc($contractUser->witness2_signature);
            @endphp
            <div class="row mt-5">
                <div class="col-6 text-center">
                    @if ($sigE)
                        <div class="mb-1"><img src="{{ $sigE }}" alt="" style="max-height: 80px; max-width: 100%;"></div>
                    @else
                        <p class="mb-1">ลายมือชื่อ........................................................</p>
                    @endif
                    <p class="mb-1">({{ optional($contractUser->user)->name ?? '........................................................' }})</p>
                    <p class="fw-bold">พนักงาน / ลูกจ้าง</p>
                </div>
                <div class="col-6 text-center">
                    @if ($sigEr)
                        <div class="mb-1"><img src="{{ $sigEr }}" alt="" style="max-height: 80px; max-width: 100%;"></div>
                    @else
                        <p class="mb-1">ลายมือชื่อ........................................................</p>
                    @endif
                    <p class="mb-1">({{ $contractUser->employer_signer_name ?? '........................................................' }})</p>
                    <p class="fw-bold">นายจ้าง / ตัวแทนจ้าง</p>
                </div>
            </div>

            <div class="row mt-5 mb-4">
                <div class="col-6 text-center">
                    @if ($sigW1)
                        <div class="mb-1"><img src="{{ $sigW1 }}" alt="" style="max-height: 80px; max-width: 100%;"></div>
                    @else
                        <p class="mb-1">ลายมือชื่อ........................................................</p>
                    @endif
                    <p class="mb-1">({{ $contractUser->witness1_name ?? '........................................................' }})</p>
                    <p class="fw-bold">พยาน</p>
                </div>
                <div class="col-6 text-center">
                    @if ($sigW2)
                        <div class="mb-1"><img src="{{ $sigW2 }}" alt="" style="max-height: 80px; max-width: 100%;"></div>
                    @else
                        <p class="mb-1">ลายมือชื่อ........................................................</p>
                    @endif
                    <p class="mb-1">({{ $contractUser->witness2_name ?? '........................................................' }})</p>
                    <p class="fw-bold">พยาน</p>
                </div>
            </div>

            @if ($contractSetting->contract)
                <div class="mt-3">{!! $contractSetting->contract !!}</div>
            @endif
        @endif
    </div>
</div>
