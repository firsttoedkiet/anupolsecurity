@extends('layouts.app')
@section('page-title')
    {{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }} — {{ $contract->contract_no }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('security-employment-contract.index') }}">{{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รายละเอียด') }}</li>
    </ul>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @php
        $execStatusCode = $contract->executive_approval_status ?: 'draft';
        $signStatusCode = $contract->customer_sign_status ?: 'pending';
        $u = auth()->user();
        $uType = strtolower(trim((string) ($u->type ?? '')));
        $isAdmin = in_array($uType, ['super admin', 'owner'], true)
            || (method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['super admin', 'owner']));
        $isMarketingRole = in_array($uType, ['marketing', 'marketing manager', 'หัวหน้าฝ่ายการตลาด'], true)
            || str_contains($uType, 'marketing')
            || (method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['Marketing', 'Test - Marketing (MK)', 'Marketing Manager', 'Test - Marketing Manager']));
        $isCeoOnly = !$isAdmin && !$isMarketingRole && (
            $uType === 'ceo'
            || str_contains($uType, 'ceo')
            || (method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['CEO', 'Test - CEO']))
            || \App\Services\Marketing\MarketingWorkflowLogService::isExecutive($u)
        );
        $isContractPendingApproval = $contract->isPendingApproval();
        $isApprovalLocked = $contract->isApprovalLocked();
        $canEditContract = !$isCeoOnly
            && !$isContractPendingApproval
            && !$isApprovalLocked
            && (Gate::check('edit security employment contract')
                || (Gate::check('manage marketing workspace')
                    && (in_array($execStatusCode, ['draft', 'mk_manager_rejected', 'executive_rejected', 'rejected'], true) || $signStatusCode === 'revision_requested')));
        $canDeleteContract = !$isCeoOnly
            && !$isContractPendingApproval
            && !$isApprovalLocked
            && $contract->status === 'draft'
            && Gate::check('delete security employment contract');
        $contractTotalGuards = $contract->items->sum('total_count')
            ?: (($contract->head_count ?? 0) + ($contract->guard_count ?? 0))
            ?: ($contract->quotation?->total_guards ?? 0);

        $execStatusMap = [
            'draft' => [__('ฉบับร่าง'), 'secondary'],
            'pending' => [__('รอดำเนินการ'), 'warning'],
            'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'info'],
            'mk_manager_rejected' => [__('หัวหน้าการตลาดส่งกลับแก้ไข'), 'danger'],
            'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'warning'],
            'approved' => [__('ผู้บริหารอนุมัติแล้ว'), 'success'],
            'executive_rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'danger'],
            'rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'danger'],
        ];
        $signStatusMap = [
            'pending' => [__('รอลูกค้าลงนาม'), 'secondary'],
            'sent_to_client' => [__('ส่งสัญญาให้ลูกค้าแล้ว'), 'info'],
            'revision_requested' => [__('ลูกค้าขอแก้ไขสัญญา'), 'warning'],
            'signed' => [__('ลูกค้าลงนามแล้ว'), 'success'],
        ];
        [$execStatusLabel, $execStatusBadge] = $execStatusMap[$execStatusCode] ?? [__('รอดำเนินการ'), 'secondary'];
        [$signStatusLabel, $signStatusBadge] = $signStatusMap[$signStatusCode] ?? [__('รอดำเนินการ'), 'secondary'];
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
                <div class="small"><i class="ti ti-file-check text-primary me-1"></i> <strong>{{ __('ขั้นตอนอนุมัติสัญญา') }}:</strong> {{ __('สถานะ') }} <span class="badge bg-{{ $execStatusBadge }}">{{ $execStatusLabel }}</span> / <span class="badge bg-{{ $signStatusBadge }}">{{ $signStatusLabel }}</span></div>
                <a href="{{ route('marketing.v24.contract.show', $contract->id) }}" class="btn btn-sm btn-primary">{{ __('เปิดจัดการขั้นตอนอนุมัติสัญญา') }} →</a>
            </div>
        </div>
        <div class="col-lg-8">
            {{-- คู่สัญญา --}}
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="ti ti-users me-1"></i> {{ __('คู่สัญญา') }}</h5>
                    <span class="badge bg-{{ $contract->status === 'published' ? 'success' : 'secondary' }}">
                        {{ $contract->status === 'published' ? __('เผยแพร่') : __('ร่าง') }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <small class="text-muted d-block mb-1">{{ __('ผู้ว่าจ้าง') }}</small>
                                <h6 class="mb-1">{{ $contract->employer_company_name }}</h6>
                                @if ($contract->employer_client_location_id && trim($contract->employer_site_label) !== '')
                                    <small class="text-muted d-block mb-1">{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }}</small>
                                    <div class="mb-2">{{ $contract->employer_site_label }}</div>
                                @endif
                                <small class="text-muted">{{ $contract->employer_address }}</small>
                                <hr class="my-2">
                                <small class="text-muted">{{ __('ผู้มีอำนาจลงนาม') }}:</small>
                                <div>{{ $contract->employer_rep_name ?: '—' }} <span class="text-muted">{{ $contract->employer_rep_title ? '('.$contract->employer_rep_title.')' : '' }}</span></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <small class="text-muted d-block mb-1">{{ __('ผู้รับจ้าง') }}</small>
                                <h6 class="mb-1">{{ $contract->contractor_company_name }}</h6>
                                <small class="text-muted">{{ $contract->contractor_address }}</small>
                                <hr class="my-2">
                                <small class="text-muted">{{ __('ผู้มีอำนาจลงนาม') }}:</small>
                                <div>{{ $contract->contractor_rep_name ?: '—' }} <span class="text-muted">{{ $contract->contractor_rep_title ? '('.$contract->contractor_rep_title.')' : '' }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ค่าบริการ --}}
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-report-money me-1"></i> {{ __('ค่าบริการรายเดือน') }}</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('ตำแหน่ง') }}</th>
                                    <th class="text-center">{{ __('กะกลางวัน') }}</th>
                                    <th class="text-center">{{ __('กะกลางคืน') }}</th>
                                    <th class="text-center">{{ __('รวม (คน)') }}</th>
                                    <th class="text-end">{{ __('ราคา/คน') }}</th>
                                    <th class="text-end">{{ __('ราคา/ต่อเดือน') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($contract->items as $item)
                                <tr>
                                    <td>{{ $item->position }}</td>
                                    <td class="text-center">{{ $item->day_shift_count }}</td>
                                    <td class="text-center">{{ $item->night_shift_count }}</td>
                                    <td class="text-center fw-bold">{{ $item->total_count }}</td>
                                    <td class="text-end">{{ number_format($item->price_per_person, 2) }}</td>
                                    <td class="text-end">{{ number_format($item->price_per_month, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                @if ((float) $contract->discount_amount > 0)
                                <tr>
                                    <td colspan="5" class="text-end">{{ __('ค่าบริการก่อนส่วนลด') }}</td>
                                    <td class="text-end">{{ number_format((float) $contract->subtotal_before_discount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="5" class="text-end">{{ __('ส่วนลด') }}</td>
                                    <td class="text-end">-{{ number_format((float) $contract->discount_amount, 2) }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td colspan="5" class="text-end">{{ __('รวมค่าบริการ (ก่อน VAT)') }}</td>
                                    <td class="text-end">{{ number_format($contract->subtotal_amount, 2) }}</td>
                                </tr>
                                @if ((float)$contract->vat_rate > 0)
                                <tr>
                                    <td colspan="5" class="text-end">{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }} {{ number_format($contract->vat_rate, 0) }}%</td>
                                    <td class="text-end">{{ number_format($contract->vat_amount, 2) }}</td>
                                </tr>
                                @endif
                                <tr class="fw-bold">
                                    <td colspan="5" class="text-end">{{ __('รวมทั้งสิ้น') }}</td>
                                    <td class="text-end">{{ number_format($contract->total_amount, 2) }} {{ __('บาท') }}</td>
                                </tr>
                                @if ($contract->total_amount_thai)
                                <tr>
                                    <td colspan="6" class="text-center text-muted fst-italic">({{ $contract->total_amount_thai }})</td>
                                </tr>
                                @endif
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- พยาน --}}
            @if ($contract->equipmentItems->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-package me-1"></i> {{ __('อุปกรณ์ตามสัญญา') }}</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>{{ __('รายการ') }}</th><th>{{ __('ประเภท') }}</th><th class="text-end">{{ __('จำนวน') }}</th></tr></thead>
                            <tbody>
                                @foreach ($contract->equipmentItems as $equipment)
                                    <tr>
                                        <td>{{ $equipment->item_name }}</td>
                                        <td>{{ __(\App\Models\StockCategory::$equipmentScopes[$equipment->equipment_scope] ?? $equipment->equipment_scope) }}</td>
                                        <td class="text-end">{{ number_format($equipment->quantity) }} {{ $equipment->unit }}{{ $equipment->equipment_scope === 'personal' ? ' ' . __('ต่อคน') : '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-writing me-1"></i> {{ __('พยาน') }}</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <small class="text-muted d-block mb-1">{{ __('ฝ่ายผู้ว่าจ้าง') }}</small>
                                <div>{{ $contract->employer_witness_name ?: '—' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <small class="text-muted d-block mb-1">{{ __('ฝ่ายผู้รับจ้าง') }}</small>
                                <div>{{ $contract->contractor_witness_name ?: '—' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-file-info me-1"></i> {{ __('ข้อมูลสัญญา') }}</h5></div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('เลขที่สัญญา') }}</span>
                            <strong>{{ $contract->contract_no }}</strong>
                        </li>
                        @if ($contract->quotation)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span class="text-muted">{{ __('ใบเสนอราคาอ้างอิง') }}</span>
                            <a href="{{ route('marketing.v24.quotation.show', $contract->quotation->id) }}" class="badge bg-light-primary text-primary text-decoration-none">
                                {{ $contract->quotation->quotation_prefix_id ?: ('#' . $contract->quotation->id) }}
                            </a>
                        </li>
                        @endif
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('กำลังพลรวม') }}</span>
                            <strong>{{ $contractTotalGuards ?: '-' }} {{ __('นาย') }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('วันที่ทำสัญญา') }}</span>
                            <span>{{ btDate($contract->contract_date, 'd/m/Y') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('วันเริ่มสัญญา') }}</span>
                            <span>{{ btDate($contract->contract_start_date, 'd/m/Y') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('วันสิ้นสุดสัญญา') }}</span>
                            <span>{{ btDate($contract->contract_end_date, 'd/m/Y') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('ต่ออายุคราวละ') }}</span>
                            <span>{{ $contract->renewal_period_months }} {{ __('เดือน') }}</span>
                        </li>
                        @if ((float)$contract->liability_cap_amount > 0)
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('วงเงินรับผิดสูงสุด') }}</span>
                            <span>{{ number_format($contract->liability_cap_amount, 2) }} {{ __('บาท') }}</span>
                        </li>
                        @endif
                        @if (trim((string) ($contract->invoice_note ?? '')) !== '')
                        <li class="list-group-item">
                            <span class="text-muted d-block mb-1">{{ __('หมายเหตุใบวางบิล') }}</span>
                            <span class="small" style="white-space: pre-wrap;">{{ $contract->invoice_note }}</span>
                        </li>
                        @endif
                        @if (!empty($contract->invoice_new_id) && Gate::check('show invoice-new'))
                        <li class="list-group-item">
                            <span class="text-muted d-block mb-1">{{ __('ใบวางบิล / แจ้งหนี้ (อัตโนมัติ)') }}</span>
                            <a href="{{ route('invoice-new.show', encrypt($contract->invoice_new_id)) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-file-invoice me-1"></i> {{ __('เปิดใบวางบิล') }}
                            </a>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-paperclip me-1"></i> {{ __('ไฟล์แนบ PDF และติดตามไปรษณีย์') }}</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="text-muted">{{ __('ไฟล์ร่างสัญญา (PDF)') }}</small>
                            @if (!empty($contract->client_draft_pdf_path))
                                <a href="{{ signedDownloadUrl('security-employment-contract.attachments.download', [encrypt($contract->id), 'draft']) }}" class="btn btn-sm btn-outline-info">
                                    <i class="ti ti-download me-1"></i> {{ __('ดาวน์โหลด') }}
                                </a>
                            @endif
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">{{ __('ไฟล์สัญญาฉบับลงนาม (PDF)') }}</small>
                            @if (!empty($contract->signed_attachment))
                                <a href="{{ signedDownloadUrl('security-employment-contract.attachments.download', [encrypt($contract->id), 'signed']) }}" class="btn btn-sm btn-outline-success">
                                    <i class="ti ti-download me-1"></i> {{ __('ดาวน์โหลด') }}
                                </a>
                            @endif
                        </div>
                    </div>

                    @if (!$isCeoOnly && !$isContractPendingApproval && Gate::check('edit security employment contract'))
                        <form action="{{ route('security-employment-contract.attachments', encrypt($contract->id)) }}" method="POST" enctype="multipart/form-data" class="border-top pt-3 mb-3">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small mb-1">{{ __('อัปโหลดไฟล์ร่างสัญญา (PDF)') }}</label>
                                <input type="file" name="client_draft_pdf" class="form-control form-control-sm" accept="application/pdf">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small mb-1">{{ __('อัปโหลดไฟล์สัญญาฉบับลงนาม (PDF)') }}</label>
                                <input type="file" name="signed_attachment" class="form-control form-control-sm" accept="application/pdf">
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                                <i class="ti ti-upload me-1"></i> {{ __('อัปโหลดไฟล์แนบ') }}
                            </button>
                        </form>

                        <form action="{{ route('security-employment-contract.tracking', encrypt($contract->id)) }}" method="POST" class="border-top pt-3">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small mb-1">{{ __('บริษัทขนส่ง / ไปรษณีย์') }}</label>
                                <input type="text" name="postal_carrier" class="form-control form-control-sm" value="{{ $contract->postal_carrier }}">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small mb-1">{{ __('เลขพัสดุ') }}</label>
                                <input type="text" name="postal_tracking_no" class="form-control form-control-sm" value="{{ $contract->postal_tracking_no }}">
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small mb-1">{{ __('วันที่ส่ง') }}</label>
                                    <input type="date" name="sent_date" class="form-control form-control-sm" value="{{ optional($contract->sent_date)->format('Y-m-d') }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">{{ __('วันที่รับคืน') }}</label>
                                    <input type="date" name="signed_received_date" class="form-control form-control-sm" value="{{ optional($contract->signed_received_date)->format('Y-m-d') }}">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="ti ti-truck me-1"></i> {{ __('บันทึกข้อมูลจัดส่ง') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if (!$isCeoOnly && Gate::check('create security employment contract'))
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-copy me-1"></i> {{ __('คัดลอก / ต่ออายุสัญญา') }}</h5></div>
                <div class="card-body d-grid gap-2">
                    <form action="{{ route('security-employment-contract.renew', encrypt($contract->id)) }}" method="POST" class="d-grid">
                        @csrf
                        <button type="submit" class="btn btn-success">
                            <i class="ti ti-refresh me-1"></i> {{ __('ต่ออายุสัญญา') }}
                        </button>
                    </form>
                    <form action="{{ route('security-employment-contract.copy-master', encrypt($contract->id)) }}" method="POST" class="border-top pt-2 mt-1">
                        @csrf
                        <label class="form-label small mb-1">{{ __('คัดลอกให้ลูกค้ารายอื่น') }}</label>
                        <select name="client_id" class="form-control form-control-sm basic-select mb-2" data-placeholder="{{ __('เลือกลูกค้า') }}">
                            <option value="">{{ __('ใช้ลูกค้าเดิม') }}</option>
                            @foreach (($copyClients ?? []) as $c)
                                <option value="{{ $c->id }}">{{ $c->users->name ?? (__('ลูกค้า') . ' #' . $c->id) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-primary w-100 btn-sm">
                            <i class="ti ti-copy me-1"></i> {{ __('คัดลอกเป็นสัญญาฉบับใหม่') }}
                        </button>
                    </form>
                </div>
            </div>
            @endif

            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-menu-2 me-1"></i> {{ __('ดำเนินการ') }}</h5></div>
                <div class="card-body d-grid gap-2">
                    <a href="{{ route('security-employment-contract.print', encrypt($contract->id)) }}" target="_blank" class="btn btn-primary">
                        <i class="ti ti-printer me-1"></i> {{ __('ดูแบบพิมพ์') }}
                    </a>
                    @if (!$isCeoOnly && $contract->canOpenSite() && $contract->status === 'draft' && Gate::check('edit security employment contract') && \Illuminate\Support\Facades\Route::has('security-employment-contract.confirm-open-site'))
                        <form action="{{ route('security-employment-contract.confirm-open-site', $contract->id) }}" method="POST" class="d-grid">
                            @csrf
                            <button type="submit" class="btn btn-success" onclick="return confirm('{{ __('ยืนยันสัญญาและสร้างใบขอกำลังพลพร้อมแจ้งเตือน OP/HR ใช่หรือไม่?') }}');">
                                <i class="ti ti-check me-1"></i> {{ __('ยืนยันสัญญาและเปิดหน่วยงาน') }}
                            </button>
                        </form>
                    @endif
                    @if ($canEditContract)
                        <a href="{{ route('security-employment-contract.edit', encrypt($contract->id)) }}" class="btn btn-outline-secondary">
                            <i class="ti ti-edit me-1"></i> {{ __('แก้ไข') }}
                        </a>
                    @endif
                    @if (!$isCeoOnly && $contract->status === 'published' && Gate::check('edit security employment contract'))
                        @if (!$isApprovalLocked && \Illuminate\Support\Facades\Route::has('marketing.revisions.revise'))
                            <form action="{{ route('marketing.revisions.revise', ['docType' => 'security_employment_contract', 'id' => $contract->id]) }}" method="POST" class="border-top pt-2 mt-1 d-grid gap-2">
                                @csrf
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="{{ __('เหตุผลการออกฉบับแก้ไข') }}">
                                <button type="submit" class="btn btn-outline-warning btn-sm">
                                    <i class="ti ti-file-diff me-1"></i> {{ __('ออกฉบับแก้ไข') }}
                                </button>
                            </form>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('marketing.revisions.void'))
                            <form action="{{ route('marketing.revisions.void', ['docType' => 'security_employment_contract', 'id' => $contract->id]) }}" method="POST" class="d-grid gap-2">
                                @csrf
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="{{ __('เหตุผลการยกเลิกเอกสาร') }}">
                                <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('{{ __('ยืนยันการยกเลิกเอกสารฉบับนี้ใช่หรือไม่?') }}');">
                                    <i class="ti ti-ban me-1"></i> {{ __('ยกเลิกเอกสาร') }}
                                </button>
                            </form>
                        @endif
                    @endif
                    @if ($canDeleteContract)
                        {!! Form::open(['method' => 'DELETE', 'route' => ['security-employment-contract.destroy', encrypt($contract->id)], 'class' => 'd-grid js-void-form']) !!}
                        <a href="#" class="btn btn-outline-danger confirm_dialog">
                            <i class="ti ti-trash me-1"></i> {{ __('ลบ') }}
                        </a>
                        {!! Form::close() !!}
                    @endif
                    <a href="{{ route('security-employment-contract.index') }}" class="btn btn-light">
                        <i class="ti ti-arrow-left me-1"></i> {{ __('กลับ') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
