@extends('layouts.app')

@section('page-title')
    {{ __('รายละเอียดลูกค้าเป้าหมาย') }} #{{ $lead->id }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('แดชบอร์ด') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.pipeline.index') }}">{{ __('ติดตามลูกค้าเป้าหมาย') }}</a></li>
    <li class="breadcrumb-item active">#{{ $lead->id }}</li>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ $lead->company_name }}</h5>
                    <span class="badge bg-primary">{{ __($statusOptions[$lead->status ?? 'new'] ?? ($lead->status ?? 'new')) }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-2 small">
                        <div class="col-md-6"><strong>{{ __('หัวข้อ') }}:</strong> {{ $lead->subject }}</div>
                        <div class="col-md-6"><strong>{{ __('ประเภทสถานที่') }}:</strong> {{ filled($lead->place_type) ? __($lead->place_type) : '-' }}</div>
                        <div class="col-md-6"><strong>{{ __('ชื่อผู้ติดต่อ') }}:</strong> {{ $lead->name }}</div>
                        <div class="col-md-6"><strong>{{ __('เบอร์โทรศัพท์') }}:</strong> {{ $lead->phone }}</div>
                        <div class="col-md-6"><strong>{{ __('ช่องทางรับลูกค้า') }}:</strong> {{ \App\Support\LeadChannelCatalog::label($lead->lead_channel ?? 'website') }}</div>
                        <div class="col-md-6"><strong>{{ __('ติดต่อล่าสุด') }}:</strong> {{ btDate($lead->last_contacted_at, 'd/m/Y H:i') ?: '-' }}</div>
                        <div class="col-12 mt-2">
                            <strong>{{ __('ข้อความ') }}:</strong>
                            <p class="mb-0 text-muted">{{ $lead->message ?: '-' }}</p>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex flex-wrap gap-2">
                        @if ($lead->converted_client_id)
                            <a href="{{ route('client.show', $lead->converted_client_id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-user me-1"></i>{{ __('เปิดข้อมูลลูกค้า') }} #{{ $lead->converted_client_id }}
                            </a>
                        @endif
                        @if ($lead->converted_quotation_id && \Illuminate\Support\Facades\Route::has('quotation.show'))
                            <a href="{{ route('quotation.show', $lead->converted_quotation_id) }}" class="btn btn-sm btn-outline-info">
                                <i class="ti ti-file-text me-1"></i>{{ __('เปิดใบเสนอราคา') }} #{{ $lead->converted_quotation_id }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('สถานะการวางบิล (ฝ่ายบัญชี)') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-2 text-center mb-3">
                        <div class="col-md-3">
                            <div class="text-muted small">{{ __('สถานะ') }}</div>
                            <div class="fw-semibold">{{ __($billingSummary['billing_status_label']) }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">{{ __('ใบวางบิล') }}</div>
                            <div class="fw-semibold">{{ $billingSummary['invoice_count'] }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">{{ __('ใบเสร็จรับเงิน') }}</div>
                            <div class="fw-semibold">{{ $billingSummary['receipt_count'] }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">{{ __('ยอดรับชำระแล้ว') }}</div>
                            <div class="fw-semibold text-success">{{ number_format((float) $billingSummary['received_amount'], 2) }}</div>
                        </div>
                    </div>
                    @if (!$billingSummary['has_client'])
                        <div class="text-muted small">{{ __('ผูกข้อมูลลูกค้าด้านล่างเพื่อดูสถานะใบวางบิลและใบเสร็จรับเงินจากฝ่ายบัญชี') }}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('ประวัติการติดตาม') }} ({{ $followUpLogs->count() }})</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('marketing.pipeline.follow-up.store', $lead->id) }}" class="mb-4">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="followup_channel">{{ __('ช่องทาง') }}</label>
                                <select name="channel" id="followup_channel" class="form-control basic-select" required>
                                    @foreach ($channelOptions as $key => $label)
                                        <option value="{{ $key }}">{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="followup_contacted_at">{{ __('วันเวลาที่ติดต่อ') }}</label>
                                <input type="datetime-local" name="contacted_at" id="followup_contacted_at" class="form-control"
                                    value="{{ now()->format('Y-m-d\TH:i') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="followup_next_date">{{ __('วันนัดติดตามครั้งถัดไป') }}</label>
                                <input type="date" name="next_follow_up_date" id="followup_next_date" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="followup_outcome">{{ __('ผลการติดต่อ') }}</label>
                                <textarea name="outcome" id="followup_outcome" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="followup_next_action">{{ __('ขั้นตอนถัดไป') }}</label>
                                <input type="text" name="next_action" id="followup_next_action" class="form-control">
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-success">
                                    <i class="ti ti-plus me-1"></i>{{ __('บันทึกการติดตาม') }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle advance-datatable-logs">
                            <thead>
                                <tr>
                                    <th>{{ __('วันเวลา') }}</th>
                                    <th>{{ __('ช่องทาง') }}</th>
                                    <th>{{ __('ผลการติดต่อ') }}</th>
                                    <th>{{ __('นัดติดตามครั้งถัดไป') }}</th>
                                    <th>{{ __('ผู้บันทึก') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($followUpLogs as $log)
                                    <tr>
                                        <td>{{ btDate($log->contacted_at, 'd/m/Y H:i') ?? btDate($log->created_at, 'd/m/Y H:i') }}</td>
                                        <td>{{ \App\Support\LeadChannelCatalog::label($log->channel ?? null) }}</td>
                                        <td>
                                            <div>{{ $log->outcome }}</div>
                                            @if ($log->next_action)
                                                <div class="text-muted small">{{ __('ถัดไป') }}: {{ $log->next_action }}</div>
                                            @endif
                                        </td>
                                        <td>{{ btDate($log->next_follow_up_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ $log->contactedByUser?->name ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('อัปเดตสถานะและผู้รับผิดชอบ') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('marketing.pipeline.update-stage', $lead->id) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="stage_channel">{{ __('ช่องทางรับลูกค้า') }}</label>
                            <select name="lead_channel" id="stage_channel" class="form-control basic-select">
                                @foreach ($channelOptions as $key => $label)
                                    <option value="{{ $key }}" {{ ($lead->lead_channel ?? 'website') === $key ? 'selected' : '' }}>
                                        {{ __($label) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_status">{{ __('สถานะการติดตาม') }}</label>
                            <select name="status" id="stage_status" class="form-control basic-select">
                                @foreach ($statusOptions as $key => $label)
                                    <option value="{{ $key }}" {{ ($lead->status ?? 'new') === $key ? 'selected' : '' }}>
                                        {{ __($label) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_deal_stage">{{ __('ขั้นตอนการขาย') }}</label>
                            <select name="deal_stage" id="stage_deal_stage" class="form-control basic-select">
                                <option value="">{{ __('เลือกขั้นตอน') }}</option>
                                @foreach ($stageOptions as $key => $label)
                                    <option value="{{ $key }}" {{ ($lead->deal_stage ?? '') === $key ? 'selected' : '' }}>
                                        {{ __($label) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_assigned_to">{{ __('ผู้รับผิดชอบ') }}</label>
                            <select name="assigned_to" id="stage_assigned_to" class="form-control basic-select">
                                <option value="">{{ __('ยังไม่ระบุผู้รับผิดชอบ') }}</option>
                                @foreach ($staffUsers as $staff)
                                    <option value="{{ $staff->id }}" {{ (int) ($lead->assigned_to ?? 0) === (int) $staff->id ? 'selected' : '' }}>
                                        {{ $staff->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="stage_follow_up_date">{{ __('วันนัดติดตาม') }}</label>
                                <input type="date" name="follow_up_date" id="stage_follow_up_date" class="form-control"
                                    value="{{ $lead->follow_up_date?->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="stage_visit_date">{{ __('วันเข้าพบลูกค้า') }}</label>
                                <input type="date" name="visit_date" id="stage_visit_date" class="form-control"
                                    value="{{ $lead->visit_date?->format('Y-m-d') }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_converted_client_id">{{ __('ลูกค้าที่แปลงแล้ว') }}</label>
                            <select name="converted_client_id" id="stage_converted_client_id" class="form-control basic-select">
                                <option value="">{{ __('ไม่มี') }}</option>
                                @foreach ($clients as $client)
                                    <option value="{{ $client->id }}" {{ (int) ($lead->converted_client_id ?? 0) === (int) $client->id ? 'selected' : '' }}>
                                        #{{ $client->id }} - {{ $client->users?->name ?? $client->contact_person ?? (__('ลูกค้า') . ' #' . $client->id) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_converted_quotation_id">{{ __('ใบเสนอราคาที่เกี่ยวข้อง') }}</label>
                            <select name="converted_quotation_id" id="stage_converted_quotation_id" class="form-control basic-select">
                                <option value="">{{ __('ไม่มี') }}</option>
                                @foreach ($quotations as $qt)
                                    <option value="{{ $qt->id }}" {{ (int) ($lead->converted_quotation_id ?? 0) === (int) $qt->id ? 'selected' : '' }}>
                                        #{{ $qt->id }} {{ $qt->quotation_id ?? '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_lost_reason">{{ __('เหตุผลที่ปิดการขายไม่สำเร็จ') }} <span class="text-danger d-none" id="stage_lost_required">*</span></label>
                            <textarea name="lost_reason" id="stage_lost_reason" class="form-control @error('lost_reason') is-invalid @enderror" rows="2" maxlength="2000">{{ old('lost_reason', $lead->lost_reason) }}</textarea>
                            @error('lost_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">{{ __('ต้องกรอกเมื่อเลือกปิดการขายไม่สำเร็จ') }}</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_response_note">{{ __('บันทึกการตอบกลับ') }}</label>
                            <textarea name="response_note" id="stage_response_note" class="form-control" rows="2">{{ $lead->response_note }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="ti ti-device-floppy me-1"></i>{{ __('บันทึกการอัปเดต') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
<script>
    $(function () {
        var fields = $('#stage_status, #stage_deal_stage');
        function requireReason() {
            var lost = fields.toArray().some(function (field) { return $(field).val() === 'lost'; });
            $('#stage_lost_reason').prop({ required: lost, minLength: lost ? 5 : 0 });
            $('#stage_lost_required').toggleClass('d-none', !lost);
        }
        fields.on('change', requireReason);
        requireReason();
    });
</script>
@endpush
