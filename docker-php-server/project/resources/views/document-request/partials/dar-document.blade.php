@php
    $d = $documentRequest;
    $rows = $d->distributionRows->values();
    // Use at least 10 rows for distribution to match the image style
    $rowCount = max(10, $rows->count());
@endphp
<div class="anupol-doc dar-doc">
    @include('partials.standard-print-styles')
<style>
        .dar-doc {color: #000; font-size: 16pt; line-height: 1.15; }
        .dar-doc .dar-title { text-align: center; font-weight: bold; font-size: 20pt; margin: 0; }
        .dar-doc .dar-sub { text-align: center; font-weight: bold; font-size: 17pt; margin-bottom: 10px; }
        .dar-doc table.dar-main-table { width: 100%; border-collapse: collapse; border: 1px solid #000; }
        .dar-doc table.dar-main-table > tbody > tr > td { border: 1px solid #000; padding: 6px; vertical-align: top; }
        .dar-checkbox { display: inline-flex; align-items: center; justify-content: center; width: 14px; height: 14px; border: 1px solid #000; margin-right: 6px; font-size: 14px; font-weight: bold; vertical-align: middle; }
        .dar-checkbox.checked { color: #A00; }
        .dotted-line { display: inline-block; border-bottom: 1px dotted #000; min-width: 40px; text-align: center; padding: 0 5px; }
        .dar-inner-table { width: 100%; border-collapse: collapse; }
        .dar-inner-table td { border: none !important; padding: 3px !important; }
        .dist-table { width: 100%; border-collapse: collapse; text-align: center; }
        .dist-table td { border: 1px solid #000; padding: 5px; }
        .dist-table tr:first-child td { border-top: none; }
        .dist-table tr td:first-child { border-left: none; }
        .dist-table tr td:last-child { border-right: none; }
        .dist-table tr:last-child td { border-bottom: none; }
    </style>

    <div class="dar-title">ใบขอดำเนินการเอกสาร</div>
    <div class="dar-sub">Document Action Request ( DAR)</div>

    <div class="table-responsive">
    <table class="dar-main-table">
        <tr>
            <td style="width: 50%;">วันที่ร้องขอ : {{ $d->request_date?->format('d-m-') . ($d->request_date ? $d->request_date->year + 543 : '') }}</td>
            <td style="width: 50%;">DAR No. : {{ $d->dar_no }} ( สำหรับ DC)</td>
        </tr>
        <tr>
            <td>
                <div style="text-align: center; margin-bottom: 10px;">ยื่นคำร้องเพื่อ :</div>
                <table class="dar-inner-table">
                    <tr>
                        <td style="width: 50%;"><span class="dar-checkbox {{ $d->req_new_document ? 'checked' : '' }}">{!! $d->req_new_document ? '✓' : '' !!}</span> ขอจัดทำเอกสารใหม่</td>
                        <td style="width: 50%;"><span class="dar-checkbox {{ $d->req_change_revision ? 'checked' : '' }}">{!! $d->req_change_revision ? '✓' : '' !!}</span> ขอเปลี่ยนแปลงแก้ไข</td>
                    </tr>
                    <tr>
                        <td><span class="dar-checkbox {{ $d->req_cancel_document ? 'checked' : '' }}">{!! $d->req_cancel_document ? '✓' : '' !!}</span> ยกเลิกเอกสาร</td>
                        <td><span class="dar-checkbox {{ $d->req_controlled_copy ? 'checked' : '' }}">{!! $d->req_controlled_copy ? '✓' : '' !!}</span> ขอสำเนาควบคุม</td>
                    </tr>
                    <tr>
                        <td><span class="dar-checkbox {{ $d->req_uncontrolled_copy ? 'checked' : '' }}">{!! $d->req_uncontrolled_copy ? '✓' : '' !!}</span> ขอสำเนาไม่ควบคุม</td>
                        <td>
                            <span class="dar-checkbox {{ $d->req_other ? 'checked' : '' }}">{!! $d->req_other ? '✓' : '' !!}</span> อื่นๆ
                            <span class="dotted-line" style="width: 100px;">{{ $d->req_other_detail }}</span>
                        </td>
                    </tr>
                </table>
            </td>
            <td>
                <div style="text-align: center; margin-bottom: 10px;">ประเภทของเอกสาร :</div>
                <table class="dar-inner-table">
                    <tr>
                        <td style="width: 50%;"><span class="dar-checkbox {{ $d->dtype_qm ? 'checked' : '' }}">{!! $d->dtype_qm ? '✓' : '' !!}</span> คู่มือคุณภาพ (QM)</td>
                        <td style="width: 50%;"><span class="dar-checkbox {{ $d->dtype_pm ? 'checked' : '' }}">{!! $d->dtype_pm ? '✓' : '' !!}</span> ขั้นตอนการปฏิบัติงาน (PM)</td>
                    </tr>
                    <tr>
                        <td><span class="dar-checkbox {{ $d->dtype_wi ? 'checked' : '' }}">{!! $d->dtype_wi ? '✓' : '' !!}</span> วิธีปฏิบัติงาน (WI)</td>
                        <td><span class="dar-checkbox {{ $d->dtype_fm ? 'checked' : '' }}">{!! $d->dtype_fm ? '✓' : '' !!}</span> แบบฟอร์ม (FM)</td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <span class="dar-checkbox {{ $d->dtype_other ? 'checked' : '' }}">{!! $d->dtype_other ? '✓' : '' !!}</span> อื่นๆ
                            <span class="dotted-line" style="width: 250px;">{{ $d->dtype_other_detail }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div style="font-weight: bold; margin-bottom: 10px;">รายละเอียดเอกสารเดิม</div>
                <div style="display: flex; gap: 20px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div>ชื่อเอกสาร <span style="margin-left: 10px;">{{ $d->original_document_name }}</span></div>
                    <div>รหัส <span style="margin-left: 10px;">{{ $d->original_code }}</span></div>
                    <div>แก้ไขครั้งที่ <span style="margin-left: 10px;">{{ $d->original_revision_no }}</span></div>
                    <div>วันที่เริ่มใช้ <span style="margin-left: 10px;">{{ $d->original_effective_date?->format('d-m-Y') }}</span></div>
                </div>

                <div style="font-weight: bold; margin-bottom: 10px;">รายละเอียดการแก้ไข</div>
                <div style="display: flex; gap: 15px; margin-bottom: 15px; flex-wrap: wrap;">
                    <div>แก้ไขครั้งที่ใหม่ <span class="dotted-line" style="min-width: 80px;">{{ $d->new_revision_no }}</span></div>
                    <div>วันที่เริ่มใช้ <span class="dotted-line" style="min-width: 120px;">{{ $d->new_effective_date?->format('d-m-Y') }}</span></div>
                    <div>หน้าที่แก้ไข <span class="dotted-line" style="min-width: 150px;">{{ $d->revised_page }}</span></div>
                    <div>จำนวนที่แก้ไข <span class="dotted-line" style="min-width: 50px; text-align: center;">{{ $d->revised_pages_count }}</span> หน้า</div>
                </div>

                <div style="display: flex; margin-bottom: 15px; flex-wrap: wrap;">
                    <div style="width: 130px; font-weight: bold;">รายละเอียดการแก้ไข</div>
                    <div style="flex: 1; white-space: pre-wrap;">{{ $d->revision_details }}</div>
                </div>

                <div style="margin-top: 20px; display: flex;">
                    <div style="width: 150px;">เอกสารที่แนบมาด้วย :</div>
                    <div>
                        <div style="margin-bottom: 5px;">
                            <span class="dar-checkbox {{ $d->attachments_has === true ? 'checked' : '' }}">{!! $d->attachments_has === true ? '✓' : '' !!}</span> มี
                            <span class="dotted-line" style="width: 400px;">{{ $d->attachments_note }}</span>
                        </div>
                        <div>
                            <span class="dar-checkbox {{ $d->attachments_has === false ? 'checked' : '' }}">{!! $d->attachments_has === false ? '✓' : '' !!}</span> ไม่มี
                        </div>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding: 0;">
                <table style="width: 100%; border-collapse: collapse; border: none;">
                    <tr>
                        <td style="width: 33.33%; border: none; border-right: 1px solid #000; padding: 10px; height: 60px; vertical-align: bottom;">
                            ผู้ยื่นคำร้อง <span style="margin-left: 10px;">{{ $d->requester_name }}</span>
                        </td>
                        <td style="width: 33.33%; border: none; border-right: 1px solid #000; padding: 10px; height: 60px; vertical-align: bottom;">
                            ผู้ทบทวน <span style="margin-left: 10px;">{{ $d->reviewer_name }}</span>
                        </td>
                        <td style="width: 33.33%; border: none; padding: 10px; height: 60px; vertical-align: bottom;">
                            ผู้อนุมัติ <span style="margin-left: 10px;">{{ $d->approver_name }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="background-color: #8faadc; text-align: center; font-weight: bold; padding: 5px;">
                ส่วนการแจกจ่าย / เรียกคืนเอกสาร
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding: 0; border: none;">
                <table class="dist-table">
                    <tr>
                        <td rowspan="2" style="width: 8%;">ลำดับที่</td>
                        <td rowspan="2" style="width: 25%;">รายนามผู้ได้รับเอกสาร</td>
                        <td rowspan="2" style="width: 20%;">หน่วยงาน</td>
                        <td colspan="2">ลายมือชื่อผู้รับ / คืนเอกสาร</td>
                        <td rowspan="2" style="width: 17%;">วันที่รับ / คืนเอกสาร</td>
                    </tr>
                    <tr>
                        <td style="width: 15%;">รับเอกสาร</td>
                        <td style="width: 15%;">คืนเอกสาร</td>
                    </tr>
                    @for ($i = 0; $i < $rowCount; $i++)
                        @php $r = $rows->get($i); @endphp
                        <tr>
                            <td style="height: 30px;">{{ $i + 1 }}</td>
                            <td>{{ $r?->recipient_name ?: '' }}</td>
                            <td>{{ $r?->department ?: '' }}</td>
                            <td></td>
                            <td></td>
                            <td>
                                @if ($r)
                                    @php
                                        $rd = btDate($r->receive_date, 'd/m/Y');
                                        $rt = btDate($r->return_date, 'd/m/Y');
                                    @endphp
                                    @if ($rd || $rt)
                                        {{ $rd ?: ' ' }} / {{ $rt ?: ' ' }}
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endfor
                </table>
            </td>
        </tr>
    </table>
    </div>
</div>
