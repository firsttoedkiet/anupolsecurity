@extends('layouts.app')

@section('page-title')
    {{ __('unit asset register menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('unit-asset-register.index') }}">{{ __('unit asset register menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;
        $uarImages = is_array($register->images) ? $register->images : [];
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('unit asset register document title') }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2">
                            <a href="{{ route('unit-asset-register.print', $register->id) }}" target="_blank" class="btn btn-sm btn-primary">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                            @if (Gate::check('edit unit asset register'))
                                <a href="{{ route('unit-asset-register.edit', $register->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('unit asset register field company') }}</dt>
                        <dd class="col-sm-9">{{ $register->company_name }}</dd>
                        <dt class="col-sm-3">{{ __('unit asset register field unit') }}</dt>
                        <dd class="col-sm-9">{{ $register->unit_name }}</dd>
                        <dt class="col-sm-3">{{ __('unit asset register field check date') }}</dt>
                        <dd class="col-sm-9">{{ $register->check_date?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('unit asset register field inspector') }}</dt>
                        <dd class="col-sm-9">{{ $register->inspector_name ?: '—' }}</dd>
                    </dl>
                    @if (count($uarImages) > 0)
                        <hr>
                        <h6 class="mb-2">{{ __('unit asset register field attachments') }}</h6>
                        <div class="row g-2">
                            @foreach ($uarImages as $path)
                                @if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path))
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <a href="{{ Storage::disk('public')->url($path) }}" target="_blank" rel="noopener">
                                            <img src="{{ Storage::disk('public')->url($path) }}" alt="" class="img-fluid rounded border w-100" style="max-height: 160px; object-fit: contain;">
                                        </a>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <hr>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('unit asset register col no') }}</th>
                                    <th>{{ __('unit asset register col item') }}</th>
                                    <th>{{ __('unit asset register col quantity') }}</th>
                                    <th>{{ __('unit asset register col normal') }}</th>
                                    <th>{{ __('unit asset register col damaged') }}</th>
                                    <th>{{ __('unit asset register col lost') }}</th>
                                    <th>{{ __('unit asset register col remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($register->lines as $ln)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $ln->item_name }}</td>
                                        <td>{{ $ln->quantity }}</td>
                                        <td>{{ $ln->qty_normal }}</td>
                                        <td>{{ $ln->qty_damaged }}</td>
                                        <td>{{ $ln->qty_lost }}</td>
                                        <td>{{ $ln->remarks ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Flow 04: OP Asset Return & Transfer Workflow --}}
            @php
                $whCondLabels = ['available' => __('พร้อมใช้งาน'), 'repair' => __('รอซ่อม')];
                $latestTransfer = collect($transfers ?? [])->first();
                $trStage = match ($latestTransfer?->status) {
                    'requested', 'scheduled' => 1,
                    'handed_over' => 2,
                    'exception' => 3,
                    'completed' => 4,
                    default => 0,
                };
            @endphp
            <div class="card mt-3 {{ config('warehouse.asset_transfer_enabled') || collect($transfers ?? [])->isNotEmpty() ? '' : 'd-none' }}">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('การคืนและย้ายอุปกรณ์ประจำหน้างาน') }}</h5>
                    @if (config('warehouse.asset_transfer_enabled') && Gate::check('edit unit asset register'))
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createTransferRequestModal">
                        + {{ __('สร้างคำขอคืน/ย้ายอุปกรณ์') }}
                    </button>
                    @endif
                </div>
                <div class="card-body">
                    <div class="wh-stepper">
                        <div class="wh-step {{ $trStage > 1 ? 'is-done' : ($trStage === 1 ? 'is-active' : '') }}"><span class="wh-step-dot">1</span>{{ __('สร้างคำขอและนัดหมาย') }}</div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $trStage > 2 ? 'is-done' : ($trStage === 2 ? 'is-active' : '') }}"><span class="wh-step-dot">2</span>{{ __('หน้างานส่งมอบ') }}</div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $trStage === 4 ? 'is-done' : ($trStage === 3 ? 'is-alert' : '') }}"><span class="wh-step-dot">3</span>{{ __('คลังตรวจรับ/พิจารณา') }}</div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $trStage === 4 ? 'is-done' : '' }}"><span class="wh-step-dot">4</span>{{ __('อัปเดตทะเบียนและปิดรายการ') }}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่คำขอ') }}</th>
                                    <th>{{ __('ปลายทาง') }}</th>
                                    <th>{{ __('วันนัด') }}</th>
                                    <th>{{ __('เลขอุปกรณ์ / สภาพ') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th>{{ __('ดำเนินการ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($transfers ?? [] as $tr)
                                    <tr>
                                        <td class="wh-num">{{ $tr->request_no ?: ('#' . $tr->id) }}</td>
                                        <td>
                                            @if ($tr->destination_type === 'warehouse')
                                                {{ __('รับเข้าคลัง') }}
                                                @if ($tr->warehouse_condition)
                                                    <span class="badge bg-light text-dark border ms-1">{{ $whCondLabels[$tr->warehouse_condition] ?? $tr->warehouse_condition }}</span>
                                                @endif
                                            @else
                                                {{ $tr->toLocation?->site_name ?: ($tr->toLocation?->location ?: __('ย้ายจุดปฏิบัติงาน')) }}
                                            @endif
                                        </td>
                                        <td>{{ $tr->scheduled_date?->format('d/m/Y') ?? $tr->transfer_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>
                                            <div>{{ $tr->serial_numbers ?: '—' }}</div>
                                            @if ($tr->condition_notes)<small class="text-muted">{{ $tr->condition_notes }}</small>@endif
                                            @if ($tr->exception_notes)<div class="text-danger small">{{ __('ผิดปกติ') }}: {{ $tr->exception_notes }}</div>@endif
                                            @if ($tr->exception_resolution)<div class="text-success small">{{ __('ผลพิจารณา') }}: {{ $tr->exception_resolution }}</div>@endif
                                        </td>
                                        <td><span class="badge bg-{{ $tr->status === 'completed' ? 'success' : ($tr->status === 'exception' ? 'danger' : 'warning') }}">{{ __(\App\Models\AssetTransfer::$statuses[$tr->status] ?? $tr->status) }}</span></td>
                                        <td class="d-flex flex-wrap gap-1">
                                            @php
                                                $canReceiveTransfer = Gate::check($tr->destination_type === 'warehouse' ? 'manage stock' : 'edit unit asset register')
                                                    && (int) $tr->handed_over_by !== (int) Auth::id();
                                            @endphp
                                            @if (in_array($tr->status, ['requested', 'scheduled'], true) && Gate::check('edit unit asset register'))
                                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#handoverModal{{ $tr->id }}">{{ __('OP ส่งมอบ') }}</button>
                                            @elseif ($tr->status === 'handed_over' && $canReceiveTransfer)
                                                <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#verifyReceiveModal{{ $tr->id }}">{{ __('คลังตรวจรับ') }}</button>
                                            @elseif ($tr->status === 'exception' && $canReceiveTransfer)
                                                <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#resolveExceptionModal{{ $tr->id }}">{{ __('บันทึกผลพิจารณา') }}</button>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">{{ __('ยังไม่มีคำขอคืนหรือย้ายอุปกรณ์') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Create Transfer/Return Request --}}
    <div class="modal fade" id="createTransferRequestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('unit-asset-register.transfer-request', $register->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('สร้างคำขอคืนหรือย้ายอุปกรณ์หน้างาน') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('ปลายทาง') }}</label>
                            <select name="destination_type" id="transferDestType" class="form-select" required>
                                <option value="warehouse">{{ __('คืนเข้าคลังสินค้า') }}</option>
                                <option value="site">{{ __('ย้ายไปจุดปฏิบัติงานใหม่') }}</option>
                            </select>
                        </div>
                        <div class="mb-3" id="transferToSiteWrap" style="display:none;">
                            <label class="form-label">{{ __('จุดปฏิบัติงานปลายทาง') }}</label>
                            <select name="to_client_location_id" class="form-select basic-select">
                                <option value="">{{ __('-- เลือกหน่วยงาน --') }}</option>
                                @foreach ($locations ?? [] as $locId => $locName)
                                    <option value="{{ $locId }}">{{ $locName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('วันนัดรับส่งอุปกรณ์') }}</label>
                            <input type="date" name="scheduled_date" class="form-control" value="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('เหตุผล') }}</label>
                            <textarea name="reason" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('ส่งคำขอ') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($transfers ?? [] as $tr)
        @if (in_array($tr->status, ['requested', 'scheduled'], true))
        <div class="modal fade" id="handoverModal{{ $tr->id }}" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('asset-transfer.handover', $tr->id) }}">
                        @csrf
                        <div class="modal-header"><h5 class="modal-title">{{ __('OP บันทึกการส่งมอบอุปกรณ์') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="mb-3"><label class="form-label">{{ __('เลขประจำอุปกรณ์ (Serial No.)') }}</label><input type="text" name="serial_numbers" class="form-control" required></div>
                            <div class="mb-3"><label class="form-label">{{ __('สภาพอุปกรณ์ตอนส่งมอบ') }}</label><textarea name="condition_notes" rows="2" class="form-control" required></textarea></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button type="submit" class="btn btn-primary">{{ __('ยืนยันส่งมอบ') }}</button></div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        @if ($tr->status === 'handed_over')
        <div class="modal fade" id="verifyReceiveModal{{ $tr->id }}" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('asset-transfer.verify-receive', $tr->id) }}">
                        @csrf
                        <div class="modal-header"><h5 class="modal-title">{{ __('คลังตรวจรับเลขอุปกรณ์และสภาพ') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">{{ __('ผลการตรวจเทียบรายการและสภาพ') }}</label>
                                <select name="is_matched" class="form-select" required>
                                    <option value="1">{{ __('ตรงตามรายการและสภาพที่แจ้ง') }}</option>
                                    <option value="0">{{ __('ไม่ตรง / ขาด / ชำรุด (เปิดเคสพิจารณา)') }}</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('สถานะเข้าคลัง (กรณีคืนคลัง)') }}</label>
                                <select name="warehouse_condition" class="form-select">
                                    <option value="available">{{ __('พร้อมใช้งาน') }}</option>
                                    <option value="repair">{{ __('รอซ่อม') }}</option>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label">{{ __('รายละเอียดอุปกรณ์ขาด/ชำรุด (กรณีไม่ตรง)') }}</label><textarea name="exception_notes" rows="2" class="form-control"></textarea></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button type="submit" class="btn btn-success">{{ __('บันทึกผลตรวจรับ') }}</button></div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        @if ($tr->status === 'exception')
        <div class="modal fade" id="resolveExceptionModal{{ $tr->id }}" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('asset-transfer.resolve-exception', $tr->id) }}">
                        @csrf
                        <div class="modal-header"><h5 class="modal-title">{{ __('บันทึกผลพิจารณาอุปกรณ์ขาด/ชำรุด') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <div class="mb-3"><label class="form-label">{{ __('ผลการพิจารณาจัดการ') }}</label><textarea name="exception_resolution" rows="3" class="form-control" required></textarea></div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('สถานะเข้าคลัง') }}</label>
                                <select name="warehouse_condition" class="form-select">
                                    <option value="available">{{ __('พร้อมใช้งาน') }}</option>
                                    <option value="repair">{{ __('รอซ่อม') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button type="submit" class="btn btn-warning">{{ __('บันทึกและปิดรายการ') }}</button></div>
                    </form>
                </div>
            </div>
        </div>
        @endif
    @endforeach
    <script>
        (function () {
            const destSel = document.getElementById('transferDestType');
            const siteWrap = document.getElementById('transferToSiteWrap');
            function syncDest() {
                if (!destSel || !siteWrap) return;
                siteWrap.style.display = destSel.value === 'site' ? '' : 'none';
            }
            destSel?.addEventListener('change', syncDest);
            syncDest();
        })();
    </script>
@endsection
