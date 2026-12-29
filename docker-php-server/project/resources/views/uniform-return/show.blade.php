@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดรับคืนชุดมือสอง') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('uniform-return.index') }}">{{ __('รับคืนชุดมือสอง') }}</a></li>
        <li class="breadcrumb-item active">{{ $uniformReturn->return_no }}</li>
    </ul>
@endsection

@section('content')
    @php
        $urUser = Auth::user();
        $isMaker = in_array((int) Auth::id(), [(int) $uniformReturn->created_by, (int) $uniformReturn->proposed_by, (int) $uniformReturn->revised_by], true);
        $canApproveBuyback = $urUser && $urUser->can('approve uniform buyback') && !$isMaker;
        $canWarehouse = $urUser && $urUser->can('manage stock');
        $canEmployeeAgree = $urUser && ((int) $uniformReturn->guard_user_id === (int) Auth::id()
            || ($canWarehouse && !$isMaker));
        $agreesOnBehalf = $urUser && (int) $uniformReturn->guard_user_id !== (int) Auth::id();
        $canFinance = $urUser && ($urUser->can('verify 3way match') || $urUser->can('manage expense') || $urUser->can('manage purchase tax report'));

        $empAgreed = $uniformReturn->employee_agreed;
        $approvalStatus = $uniformReturn->approval_status ?? 'pending';
        $intakeStatus = $uniformReturn->warehouse_intake_status ?? 'pending_intake';
        $financeStatus = $uniformReturn->finance_review_status ?? 'pending';
        $financeProofUrl = $uniformReturn->finance_payment_proof && \Illuminate\Support\Facades\Storage::disk('public')->exists($uniformReturn->finance_payment_proof)
            ? asset('storage/' . ltrim($uniformReturn->finance_payment_proof, '/'))
            : null;

        $stage = 1;
        if ($empAgreed === true) {
            $stage = 3;
        } elseif ($approvalStatus !== 'requested' && $empAgreed === null && ($uniformReturn->condition_status ?? 'usable') === 'usable') {
            $stage = 2;
        }
        if ($approvalStatus === 'approved') {
            $stage = $intakeStatus === 'received' ? 5 : 4;
        }
        if ($financeStatus === 'paid' || $uniformReturn->accounting_status === 'settled') {
            $stage = 6;
        }
    @endphp
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h5 class="mb-0">{{ $uniformReturn->return_no }}</h5>
                        @php
                            $approvalBadge = match ($approvalStatus) {
                                'approved' => ['success', __('อนุมัติแล้ว')],
                                'sent_back' => ['warning text-dark', __('ส่งกลับแก้ไข')],
                                'rejected' => ['danger', __('ไม่อนุมัติ')],
                                'cancelled' => ['secondary', __('ยกเลิก (พนักงานไม่ตกลง)')],
                                'requested' => ['info text-dark', __('รอคลังตรวจสภาพ')],
                                default => ['warning text-dark', __('รออนุมัติ')],
                            };
                        @endphp
                        <span class="badge bg-{{ $approvalBadge[0] }}">{{ $approvalBadge[1] }}</span>
                        @if (!in_array($approvalStatus, ['cancelled', 'rejected'], true))
                            <span class="badge bg-{{ $uniformReturn->accounting_status === 'settled' ? 'success' : 'light text-dark border' }}">
                                {{ __(\App\Models\UniformReturn::$accountingStatuses[$uniformReturn->accounting_status] ?? $uniformReturn->accounting_status) }}
                            </span>
                        @endif
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('uniform-return.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('กลับ') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    {{-- 5-Stage Lifecycle Stepper --}}
                    <div class="wh-stepper mb-3">
                        <div class="wh-step {{ $approvalStatus === 'requested' ? 'is-active' : 'is-done' }}">
                            <span class="wh-step-dot">1</span>{{ __('ประเมินราคา') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $empAgreed === true ? 'is-done' : ($empAgreed === false ? 'is-alert' : ($stage === 2 ? 'is-active' : '')) }}">
                            <span class="wh-step-dot">2</span>{{ __('พนักงานตกลง') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $approvalStatus === 'approved' ? 'is-done' : (in_array($approvalStatus, ['rejected', 'sent_back', 'cancelled'], true) ? 'is-alert' : ($stage === 3 ? 'is-active' : '')) }}">
                            <span class="wh-step-dot">3</span>{{ __('ผู้อนุมัติ') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $intakeStatus === 'received' ? 'is-done' : ($intakeStatus === 'discrepancy' ? 'is-alert' : ($stage === 4 ? 'is-active' : '')) }}">
                            <span class="wh-step-dot">4</span>{{ __('คลังรับเข้ามือสอง') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $stage >= 6 ? 'is-done' : ($financeStatus === 'fix_required' ? 'is-alert' : ($stage === 5 ? 'is-active' : '')) }}">
                            <span class="wh-step-dot">5</span>{{ __('การเงินจ่ายเงิน') }}
                        </div>
                    </div>

                    <div class="wh-kv-grid mb-3">
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('พนักงาน') }}</div>
                            <div class="wh-kv-value">{{ $uniformReturn->guardUser?->name ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('วันที่รับคืน') }}</div>
                            <div class="wh-kv-value wh-num">{{ btDate($uniformReturn->returned_at, 'd/m/Y') ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('สินค้าต้นทาง') }}</div>
                            <div class="wh-kv-value">{{ $uniformReturn->stockItem?->equipment_code }} - {{ $uniformReturn->stockItem?->name }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('รหัสสต็อกมือสอง') }}</div>
                            <div class="wh-kv-value">{{ $uniformReturn->secondHandStockItem?->equipment_code ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('จำนวนที่คืน') }}</div>
                            <div class="wh-kv-value wh-num">{{ $uniformReturn->quantity }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('อายุงาน') }}</div>
                            <div class="wh-kv-value wh-num">{{ $uniformReturn->months_worked }} {{ __('เดือน') }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('อัตราคืนเงิน') }}</div>
                            <div class="wh-kv-value wh-num">{{ number_format((float) $uniformReturn->refund_rate * 100, 0) }}%</div>
                        </div>
                    </div>

                    <div class="wh-summary-strip mb-3">
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ราคาเต็มตั้งต้น') }}</div>
                            <div class="wh-kv-value wh-num">{{ number_format((float) $uniformReturn->original_price, 2) }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ยอดคืนเงินพนักงาน') }}</div>
                            <div class="wh-kv-value wh-num fs-5 text-primary">{{ number_format((float) $uniformReturn->refund_amount, 2) }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ราคาขายมือสอง') }}</div>
                            <div class="wh-kv-value wh-num">{{ number_format((float) $uniformReturn->resale_price, 2) }}</div>
                        </div>
                    </div>

                    @if ($uniformReturn->notes)
                        <div class="mb-3 pt-2 border-top">
                            <div class="wh-kv-label">{{ __('หมายเหตุ') }}</div>
                            <div class="fw-medium" style="white-space: pre-line;">{{ $uniformReturn->notes }}</div>
                        </div>
                    @endif

                    @if (is_array($uniformReturn->photo_paths) && count($uniformReturn->photo_paths) > 0)
                        <div class="mb-3 pt-2 border-top">
                            <div class="wh-kv-label mb-2">{{ __('รูปภาพชุดที่แนบ') }} ({{ count($uniformReturn->photo_paths) }})</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($uniformReturn->photo_paths as $photoPath)
                                    <a href="{{ asset('storage/' . ltrim($photoPath, '/')) }}" target="_blank" rel="noopener">
                                        <img src="{{ asset('storage/' . ltrim($photoPath, '/')) }}" alt="{{ __('รูปชุด') }}" class="rounded border" style="width: 96px; height: 96px; object-fit: cover;">
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($uniformReturn->rejection_reason || $uniformReturn->disposition_notes)
                        <div class="alert alert-danger mb-3">
                            <strong>{{ __('เหตุผล/วิธีจัดการ') }}:</strong> {{ $uniformReturn->rejection_reason }} {{ $uniformReturn->disposition_notes ? '— ' . $uniformReturn->disposition_notes : '' }}
                        </div>
                    @endif

                    @if ($approvalStatus === 'requested')
                        <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <span>{{ __('พนักงานส่งคำขอแล้ว รอคลังรับชุดและตรวจสภาพ') }}</span>
                            @if ($canWarehouse && (int) $uniformReturn->guard_user_id !== (int) Auth::id())
                                <a href="{{ route('uniform-return.create', ['request' => $uniformReturn->id]) }}" class="btn btn-primary btn-sm">{{ __('ตรวจสภาพและเสนอราคา') }}</a>
                            @endif
                        </div>
                    @endif

                    {{-- Stage 2: Employee Agreement --}}
                    @if ($empAgreed === null && $approvalStatus === 'pending' && ($uniformReturn->condition_status ?? 'usable') === 'usable')
                        @if ($canEmployeeAgree)
                            <div class="wh-3way-form-box mb-3">
                                <h6 class="fw-bold mb-2">{{ __('การยินยอมขายคืนของพนักงาน') }}</h6>
                                <p class="text-muted small mb-3">{{ __('ยืนยันว่าพนักงานยอมรับราคาประเมินรับซื้อคืนก่อนส่งต่อผู้อนุมัติ') }}</p>
                                <form method="POST" action="{{ route('uniform-return.employee-agreement', $uniformReturn->id) }}" enctype="multipart/form-data">
                                    @csrf
                                    @if ($agreesOnBehalf)
                                        <div class="mb-3">
                                            <label for="agreement_proof" class="form-label">{{ __('หลักฐานการตัดสินใจของพนักงาน') }} <span class="text-danger">*</span></label>
                                            <input type="file" class="form-control" id="agreement_proof" name="agreement_proof" accept=".jpg,.jpeg,.png,.pdf,.webp" required>
                                        </div>
                                    @endif
                                    <div class="mb-3">
                                        <label for="agreement_notes" class="form-label">{{ __('หมายเหตุการตกลง (ถ้ามี)') }}</label>
                                        <input type="text" class="form-control" id="agreement_notes" name="notes" placeholder="{{ __('ระบุหมายเหตุเพิ่มเติม') }}">
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" name="agreed" value="1" class="btn btn-primary btn-sm">
                                            <i class="ti ti-check me-1"></i>{{ __('ตกลงขายคืน') }}
                                        </button>
                                        <button type="submit" name="agreed" value="0" class="btn btn-outline-danger btn-sm">
                                            <i class="ti ti-x me-1"></i>{{ __('ไม่ตกลงขายคืน') }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div class="alert alert-light border mb-3 text-muted small">
                                <i class="ti ti-lock me-1"></i>{{ __('รอพนักงานเจ้าของชุดตกลงขายคืน หรือให้เจ้าหน้าที่คลังที่ไม่ใช่ผู้ประเมินราคาบันทึกแทนพร้อมหลักฐาน') }}
                            </div>
                        @endif
                    @elseif ($empAgreed === false)
                        <div class="alert alert-secondary mb-3">
                            <strong>{{ __('พนักงานไม่ตกลงขายคืน') }}</strong>
                        </div>
                    @endif

                    {{-- Flow 03.2: คืนชุด -> พนักงานรับทราบ -> ปิดคำขอ --}}
                    @if ($uniformReturn->item_return_status)
                        <div class="wh-3way-form-box mb-3">
                            <h6 class="fw-bold mb-2">{{ __('คืนชุดให้พนักงาน') }}: {{ __($uniformReturn->stageLabel()) }}</h6>
                            @if ($uniformReturn->item_returned_at)
                                <p class="small mb-2">{{ __('คลังคืนชุดเมื่อ') }} <span class="wh-num">{{ $uniformReturn->item_returned_at->format('d/m/Y H:i') }}</span> {{ $uniformReturn->item_return_note }}</p>
                            @endif
                            @if ($uniformReturn->item_return_ack_at)
                                <p class="small mb-0">{{ __('พนักงานรับทราบเมื่อ') }} <span class="wh-num">{{ $uniformReturn->item_return_ack_at->format('d/m/Y H:i') }}</span></p>
                            @endif
                            @if ($uniformReturn->item_return_status === 'pending' && $canWarehouse && $agreesOnBehalf)
                                <form method="POST" action="{{ route('uniform-return.return-item', $uniformReturn->id) }}">
                                    @csrf
                                    <label for="item_return_note" class="form-label">{{ __('หมายเหตุการคืนชุด (ถ้ามี)') }}</label>
                                    <input type="text" class="form-control mb-3" id="item_return_note" name="item_return_note" maxlength="2000">
                                    <button type="submit" class="btn btn-primary btn-sm">{{ __('บันทึกคืนชุดให้พนักงานแล้ว') }}</button>
                                </form>
                            @elseif ($uniformReturn->item_return_status === 'returned' && (!$agreesOnBehalf || ($canWarehouse && (int) $uniformReturn->item_returned_by !== (int) Auth::id())))
                                <form method="POST" action="{{ route('uniform-return.acknowledge-return', $uniformReturn->id) }}" enctype="multipart/form-data">
                                    @csrf
                                    @if ($agreesOnBehalf)
                                        <label for="item_return_proof" class="form-label">{{ __('หลักฐานที่พนักงานรับชุดคืน') }} <span class="text-danger">*</span></label>
                                        <input type="file" class="form-control mb-3" id="item_return_proof" name="item_return_proof" accept=".jpg,.jpeg,.png,.pdf,.webp" required>
                                    @endif
                                    <button type="submit" class="btn btn-success btn-sm">{{ __('ได้รับชุดคืนและรับทราบเหตุผลแล้ว') }}</button>
                                </form>
                            @endif
                        </div>
                    @endif

                    {{-- Stage 3: Approver Review or Sent-Back Resubmit (shown only after Employee agrees) --}}
                    @if ($approvalStatus === 'pending' && $empAgreed === true && ($uniformReturn->condition_status ?? 'usable') === 'usable')
                        @if ($canApproveBuyback)
                            <div class="wh-3way-form-box mb-3">
                                <h6 class="fw-bold mb-2">{{ __('การพิจารณาอนุมัติเครดิตรับซื้อคืน') }}</h6>
                                <form method="POST" action="{{ route('uniform-return.approve-buyback', $uniformReturn->id) }}" class="mb-2">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="approval_signature" class="form-label">{{ __('ลงชื่อผู้อนุมัติ (ถ้ามี)') }}</label>
                                        <input type="text" class="form-control" id="approval_signature" name="approval_signature" value="{{ old('approval_signature', Auth::user()?->name) }}" placeholder="{{ __('ระบุชื่อหรือลายเซ็นผู้อนุมัติ') }}">
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="ti ti-check me-1"></i>{{ __('อนุมัติเครดิตซื้อคืน') }}
                                        </button>
                                        <button type="button" class="btn btn-outline-warning btn-sm text-dark" data-bs-toggle="modal" data-bs-target="#sendBackBuybackModal">
                                            <i class="ti ti-arrow-back-up me-1"></i>{{ __('ส่งกลับแก้ไข') }}
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectBuybackModal">
                                            <i class="ti ti-x me-1"></i>{{ __('ไม่อนุมัติเครดิต') }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div class="alert alert-light border mb-3 text-muted small">
                                <i class="ti ti-lock me-1"></i>{{ __('รอผู้อนุมัติที่มีสิทธิ์ (ไม่ใช่ผู้สร้างรายการ) พิจารณาอนุมัติเครดิตซื้อคืน') }}
                            </div>
                        @endif
                    @elseif ($approvalStatus === 'sent_back')
                        <div class="alert alert-warning mb-3">
                            <strong><i class="ti ti-arrow-back-up me-1"></i>{{ __('ส่งกลับเพื่อแก้ไขคำขอ') }}:</strong>
                            {{ $uniformReturn->sendback_reason ?? '-' }}
                            @if ($uniformReturn->intake_condition)
                                <div class="small">{{ __('ผลตรวจนับ') }}: {{ $uniformReturn->intake_counted_qty }} {{ __('ชิ้น') }}, {{ __(\App\Models\UniformReturn::$intakeConditions[$uniformReturn->intake_condition] ?? '-') }}</div>
                            @endif
                        </div>
                        @if ((int) $uniformReturn->guard_user_id === (int) Auth::id())
                            <div class="wh-3way-form-box mb-3">
                                <h6 class="fw-bold mb-3">{{ __('แก้ไขและส่งคำขอขายคืนใหม่ (คลังจะตรวจสภาพและตีราคาใหม่)') }}</h6>
                                <form method="POST" action="{{ route('uniform-return.resubmit', $uniformReturn->id) }}" enctype="multipart/form-data">
                                    @csrf
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="resubmit_quantity" class="form-label">{{ __('จำนวนที่คืน') }} <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control wh-num" id="resubmit_quantity" name="quantity" min="1" value="{{ old('quantity', $uniformReturn->intake_counted_qty ?: $uniformReturn->quantity) }}" required>
                                        </div>
                                        <div class="col-md-8">
                                            <label for="resubmit_notes" class="form-label">{{ __('หมายเหตุการแก้ไข') }}</label>
                                            <input type="text" class="form-control" id="resubmit_notes" name="notes" value="{{ old('notes') }}" placeholder="{{ __('ระบุรายละเอียดที่แก้ไข (ถ้ามี)') }}">
                                        </div>
                                        <div class="col-12">
                                            <label for="resubmit_photos" class="form-label">{{ __('แนบรูปชุดเพิ่มเติม (ไม่บังคับ รวมไม่เกิน 5 รูป)') }}</label>
                                            <input type="file" class="form-control" id="resubmit_photos" name="photos[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="ti ti-send me-1"></i>{{ __('ส่งคำขอใหม่ให้คลังตรวจ') }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div class="alert alert-light border mb-3 text-muted small">
                                <i class="ti ti-lock me-1"></i>{{ __('รอพนักงานเจ้าของคำขอแก้ไขและส่งคำขอขายคืนใหม่') }}
                            </div>
                        @endif
                    @endif

                    {{-- Stage 4: Warehouse Intake into Second-Hand (-2ND) Stock --}}
                    @if ($approvalStatus === 'approved' && $intakeStatus !== 'received')
                        @if ($financeStatus === 'fix_required')
                            <div class="alert alert-warning mb-3">
                                <strong><i class="ti ti-alert-triangle me-1"></i>{{ __('การเงินพักจ่ายและส่งกลับฝ่ายคลังตรวจสอบ') }}:</strong>
                                {{ $uniformReturn->finance_payment_info ?? '-' }}
                            </div>
                        @endif
                        @if ($canWarehouse)
                            <div class="wh-3way-form-box mb-3">
                                <h6 class="fw-bold mb-2">{{ __('คลังตรวจนับและรับเข้าสต็อกมือสอง') }}</h6>
                                <p class="text-muted small mb-3">{{ __('ตรวจสอบจำนวนและสภาพชุดให้ตรงตามรายการที่อนุมัติ แล้วกดรับเข้าสต็อกมือสอง หรือแจ้งตรวจนับไม่ตรงเพื่อส่งกลับแก้ไข') }}</p>
                                <form method="POST" action="{{ route('uniform-return.warehouse-intake', $uniformReturn->id) }}">
                                    @csrf
                                    <div class="row g-3 mb-3">
                                        @include('uniform-return.partials.intake-fields', ['prefix' => 'intake'])
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="ti ti-package-import me-1"></i>{{ __('ตรวจนับตรงตามอนุมัติ & รับเข้าสต็อกมือสอง') }}
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#warehouseDiscrepancyModal">
                                            <i class="ti ti-alert-triangle me-1"></i>{{ __('ตรวจนับไม่ตรง / ส่งกลับแก้ไข') }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div class="alert alert-light border mb-3 text-muted small">
                                <i class="ti ti-lock me-1"></i>{{ __('รอฝ่ายคลังตรวจนับและรับเข้าสต็อกมือสอง') }}
                            </div>
                        @endif
                    @elseif ($intakeStatus === 'received')
                        <div class="alert alert-success mb-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <i class="ti ti-check me-1"></i>
                                <strong>{{ __('คลังรับเข้าสต็อกมือสองแล้ว') }}</strong>
                                @if ($uniformReturn->warehouse_verified_at)
                                    <span class="ms-2 small wh-num">({{ \Carbon\Carbon::parse($uniformReturn->warehouse_verified_at)->format('d/m/Y H:i') }})</span>
                                @endif
                                @if ($uniformReturn->intake_condition)
                                    <div class="small">{{ __('นับได้จริง') }} {{ $uniformReturn->intake_counted_qty }} {{ __('ชิ้น') }}, {{ __(\App\Models\UniformReturn::$intakeConditions[$uniformReturn->intake_condition] ?? '-') }}</div>
                                @endif
                            </div>
                            @if ($approvalStatus === 'approved' && $financeStatus === 'fix_required' && $canWarehouse && !$uniformReturn->credit_applied_to_payroll)
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#warehouseDiscrepancyModal">
                                    <i class="ti ti-arrow-back-up me-1"></i>{{ __('แจ้งตรวจนับไม่ตรง / กลับรายการสต็อกมือสอง') }}
                                </button>
                            @endif
                        </div>
                    @elseif ($intakeStatus === 'discrepancy')
                        <div class="alert alert-danger mb-3 py-2">
                            <i class="ti ti-alert-triangle me-1"></i>
                            <strong>{{ __('คลังแจ้งตรวจนับไม่ตรงและส่งกลับแก้ไขแล้ว') }}</strong>
                        </div>
                    @endif

                    {{-- Stage 5: Finance Payout Panel --}}
                    @if ($intakeStatus === 'received' || $approvalStatus === 'approved')
                        <div class="wh-3way-card">
                            <div class="wh-3way-header">
                                <h5 class="wh-3way-title">
                                    <i class="ti ti-cash text-success"></i>
                                    {{ __('ขั้นที่ 5: การตรวจสอบและจ่ายเงินคืนพนักงาน (การเงิน)') }}
                                </h5>
                                @php
                                    $finBadge = match ($financeStatus) {
                                        'paid' => 'success',
                                        'payment_pending' => 'info text-dark',
                                        'fix_required', 'failed' => 'danger',
                                        default => 'secondary',
                                    };
                                @endphp
                                <span class="badge bg-{{ $finBadge }}">{{ __(\App\Models\UniformReturn::$financeReviewStatuses[$financeStatus] ?? $financeStatus) }}</span>
                            </div>
                            <div class="wh-3way-body">
                                @if ($financeStatus === 'paid')
                                    <div class="wh-3way-settled-box">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <div>
                                                <div class="fw-bold text-success mb-1">
                                                    <i class="ti ti-circle-check me-1"></i>{{ __('จ่ายเงินคืนพนักงานเรียบร้อยแล้ว') }}
                                                </div>
                                                <div class="small text-dark">
                                                    <span>{{ __('วันที่จ่ายเงิน') }}: <strong class="wh-num">{{ $uniformReturn->finance_paid_at ? \Carbon\Carbon::parse($uniformReturn->finance_paid_at)->format('d/m/Y H:i') : '-' }}</strong></span>
                                                    @if ($uniformReturn->finance_payment_info)
                                                        <div class="mt-1 text-muted">{{ __('รายละเอียดการจ่ายเงิน') }}: {{ $uniformReturn->finance_payment_info }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                            @if ($financeProofUrl)
                                                <a href="{{ $financeProofUrl }}" target="_blank" class="btn btn-outline-success btn-sm">
                                                    <i class="ti ti-download me-1"></i>{{ __('ดูหลักฐานการจ่ายเงิน') }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @elseif ($intakeStatus !== 'received')
                                    <div class="alert alert-light border mb-0 text-muted small">
                                        <i class="ti ti-clock me-1"></i>{{ __('รอฝ่ายคลังตรวจนับและรับเข้าสต็อกมือสองให้เรียบร้อยก่อน จึงจะดำเนินการจ่ายเงินได้') }}
                                        @if ($financeStatus === 'fix_required' && $uniformReturn->finance_payment_info)
                                            <div class="mt-1 text-danger">{{ __('หมายเหตุแจ้งแก้ไขจากการเงิน') }}: {{ $uniformReturn->finance_payment_info }}</div>
                                        @endif
                                    </div>
                                @elseif ($canFinance)
                                    @if ($uniformReturn->credit_applied_to_payroll)
                                        <div class="alert alert-warning mb-3">
                                            {{ __('รายการนี้เคยกดหักกลบเครดิต แต่ยอดหักเงินเดือนไม่ได้ลดลง กรุณาตรวจว่าพนักงานได้รับเงินแล้วหรือยังก่อนจ่าย') }}
                                        </div>
                                    @endif
                                    @if ($financeStatus === 'fix_required' && $uniformReturn->finance_payment_info)
                                        <div class="alert alert-danger mb-3">
                                            <strong>{{ __('หมายเหตุแจ้งแก้ไขจากการเงิน') }}:</strong> {{ $uniformReturn->finance_payment_info }}
                                        </div>
                                    @elseif ($financeStatus === 'failed')
                                        <div class="alert alert-danger mb-3">
                                            <strong>{{ __('จ่ายไม่สำเร็จ') }}:</strong> {{ $uniformReturn->finance_payment_info }} {{ __('แก้ข้อมูลแล้วจ่ายใหม่ได้') }}
                                        </div>
                                    @elseif ($financeStatus === 'payment_pending')
                                        <div class="alert alert-info mb-3">
                                            {{ __('ส่งจ่ายแล้ว ยังไม่ทราบผล กรุณาตรวจกับธนาคาร แล้วบันทึกว่าจ่ายแล้วหรือจ่ายไม่สำเร็จ') }}
                                        </div>
                                    @endif
                                    <form method="POST" action="{{ route('uniform-return.finance-payout', $uniformReturn->id) }}" enctype="multipart/form-data">
                                        @csrf
                                        @php
                                            // รปภ. เก็บบัญชีไว้ในประวัติ รปภ. พนักงานอื่นเก็บที่บัญชีผู้ใช้
                                            $payee = $uniformReturn->guardUser?->guards?->bank_account_number ? $uniformReturn->guardUser->guards : $uniformReturn->guardUser;
                                        @endphp
                                        <div class="wh-kv-grid mb-3">
                                            <div class="wh-kv-item">
                                                <div class="wh-kv-label">{{ __('ผู้รับเงิน') }}</div>
                                                <div class="wh-kv-value">{{ $payee?->bank_account_holder ?: ($uniformReturn->guardUser?->name ?? '-') }}</div>
                                            </div>
                                            <div class="wh-kv-item">
                                                <div class="wh-kv-label">{{ __('บัญชีรับเงิน') }}</div>
                                                <div class="wh-kv-value wh-num">{{ $payee?->bank_account_number ? trim($payee->bank_name . ' ' . $payee->bank_account_number) : __('ยังไม่มีเลขบัญชีในประวัติพนักงาน') }}</div>
                                            </div>
                                            <div class="wh-kv-item">
                                                <div class="wh-kv-label">{{ __('ยอดที่อนุมัติ') }}</div>
                                                <div class="wh-kv-value wh-num">{{ number_format((float) $uniformReturn->credit_amount, 2) }} {{ __('บาท') }}</div>
                                            </div>
                                        </div>
                                        <div class="row g-3">
                                            @if ($financeStatus !== 'payment_pending')
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="1" id="payee_checked" name="payee_checked" @checked(old('payee_checked'))>
                                                    <label class="form-check-label" for="payee_checked">{{ __('ตรวจผู้รับเงิน บัญชี และยอดจ่ายแล้ว ข้อมูลถูกต้อง') }}</label>
                                                </div>
                                            </div>
                                            @endif
                                            <div class="col-md-6">
                                                <label for="finance_payment_info" class="form-label">{{ __('ข้อมูลการจ่ายเงิน / หมายเหตุการเงิน') }}</label>
                                                <input type="text" class="form-control" id="finance_payment_info" name="finance_payment_info" value="{{ old('finance_payment_info', $uniformReturn->finance_payment_info) }}" placeholder="{{ __('ระบุเลขบัญชี โอนเข้าบัญชี หรือรอบจ่ายเงิน') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="finance_paid_amount" class="form-label">{{ __('ยอดที่จ่ายจริง') }}</label>
                                                <input type="number" class="form-control wh-num" id="finance_paid_amount" name="finance_paid_amount" step="0.01" min="0" value="{{ old('finance_paid_amount') }}" placeholder="{{ number_format((float) $uniformReturn->credit_amount, 2) }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="finance_payment_proof" class="form-label">{{ __('หลักฐานการจ่ายเงิน') }}</label>
                                                <input type="file" class="form-control" id="finance_payment_proof" name="finance_payment_proof" accept=".jpg,.jpeg,.png,.pdf,.webp">
                                            </div>
                                            @if ($financeStatus !== 'payment_pending')
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="1" id="return_to_warehouse" name="return_to_warehouse">
                                                    <label class="form-check-label small" for="return_to_warehouse">
                                                        {{ __('พักจ่ายและส่งกลับฝ่ายคลังตรวจสอบ/แก้ไข (ใช้ร่วมกับปุ่มส่งกลับแก้ไขข้อมูล)') }}
                                                    </label>
                                                </div>
                                            </div>
                                            @endif
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 mt-3">
                                            @if ($financeStatus !== 'payment_pending')
                                                <button type="submit" name="action" value="payment_pending" class="btn btn-outline-primary btn-sm">
                                                    <i class="ti ti-clock me-1"></i>{{ __('ส่งจ่ายแล้ว รอยืนยันผล') }}
                                                </button>
                                            @endif
                                            <button type="submit" name="action" value="paid" class="btn btn-success btn-sm">
                                                <i class="ti ti-circle-check me-1"></i>{{ __('ยืนยันจ่ายเงินแล้ว') }}
                                            </button>
                                            <button type="submit" name="action" value="failed" class="btn btn-outline-danger btn-sm">
                                                <i class="ti ti-circle-x me-1"></i>{{ __('จ่ายไม่สำเร็จ') }}
                                            </button>
                                            @if ($financeStatus !== 'payment_pending')
                                                <button type="submit" name="action" value="fix_required" class="btn btn-outline-danger btn-sm">
                                                    <i class="ti ti-alert-circle me-1"></i>{{ __('ส่งกลับแก้ไขข้อมูล') }}
                                                </button>
                                            @endif
                                        </div>
                                    </form>
                                @else
                                    <div class="alert alert-light border mb-0 text-muted small">
                                        <i class="ti ti-lock me-1"></i>{{ __('รอฝ่ายการเงินตรวจสอบและบันทึกการจ่ายเงินคืนพนักงาน') }}
                                        @if ($uniformReturn->finance_payment_info)
                                            <div class="mt-1 text-dark">{{ __('หมายเหตุการเงิน') }}: {{ $uniformReturn->finance_payment_info }}</div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($approvalStatus === 'pending' && $canApproveBuyback)
        <div class="modal fade wh-modal-safe" id="sendBackBuybackModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('uniform-return.send-back', $uniformReturn->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('ส่งกลับแก้ไขข้อมูลการรับซื้อคืน') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label for="sendback_reason" class="form-label">{{ __('เหตุผลที่ส่งกลับแก้ไข') }} <span class="text-danger">*</span></label>
                            <textarea name="sendback_reason" id="sendback_reason" rows="3" class="form-control" required placeholder="{{ __('ระบุสิ่งที่ต้องแก้ไข เช่น ปรับอัตราคืนเงินหรือราคาขายมือสอง') }}"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-warning text-dark">{{ __('ยืนยันส่งกลับแก้ไข') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade wh-modal-safe" id="rejectBuybackModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('uniform-return.reject-buyback', $uniformReturn->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('ไม่อนุมัติยอดเครดิตรับซื้อคืน') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label">{{ __('เหตุผลการไม่อนุมัติ') }} <span class="text-danger">*</span></label>
                            <textarea name="rejection_reason" rows="3" class="form-control" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('ยืนยันไม่อนุมัติ') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($approvalStatus === 'approved' && $canWarehouse && $financeStatus !== 'paid' && !$uniformReturn->credit_applied_to_payroll)
        <div class="modal fade wh-modal-safe" id="warehouseDiscrepancyModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('uniform-return.warehouse-discrepancy') ? route('uniform-return.warehouse-discrepancy', $uniformReturn->id) : url('uniform-return/' . $uniformReturn->id . '/warehouse-discrepancy') }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('แจ้งผลตรวจนับไม่ตรง / ส่งกลับแก้ไข') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <fieldset class="mb-3">
                                <legend class="form-label fs-6">{{ __('ต้องแก้รายการหรือมูลค่าที่อนุมัติหรือไม่') }} <span class="text-danger">*</span></legend>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="return_to_sent_back" id="discrepancy_keep" value="0" required>
                                    <label class="form-check-label" for="discrepancy_keep">{{ __('ไม่เปลี่ยน: แก้ผลต่างแล้ว ให้ตรวจนับอีกครั้ง') }}</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="return_to_sent_back" id="discrepancy_change" value="1" required>
                                    <label class="form-check-label" for="discrepancy_change">{{ __('เปลี่ยน: กลับยอดที่รับเข้าไว้ และส่งกลับไปแก้คำขอ') }}</label>
                                </div>
                            </fieldset>
                            <div class="row g-3 mb-3">
                                @include('uniform-return.partials.intake-fields', ['prefix' => 'discrepancy'])
                            </div>
                            <label for="discrepancy_reason" class="form-label">{{ __('สิ่งที่ไม่ตรงและวิธีแก้') }} <span class="text-danger">*</span></label>
                            <textarea name="discrepancy_reason" id="discrepancy_reason" rows="3" class="form-control" required placeholder="{{ __('ระบุเหตุผล เช่น จำนวนจริงไม่ตรงกับที่อนุมัติ หรือสภาพชุดชำรุด') }}"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('ยืนยันแจ้งตรวจนับไม่ตรง') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
