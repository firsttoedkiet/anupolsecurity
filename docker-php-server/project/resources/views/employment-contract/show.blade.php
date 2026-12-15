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
    <div class="row">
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
                                    <th class="text-center">{{ __('TOTAL') }}</th>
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
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('วันที่ทำสัญญา') }}</span>
                            <span>{{ $contract->contract_date?->format('d/m/Y') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('วันเริ่มสัญญา') }}</span>
                            <span>{{ $contract->contract_start_date?->format('d/m/Y') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">{{ __('วันสิ้นสุดสัญญา') }}</span>
                            <span>{{ $contract->contract_end_date?->format('d/m/Y') }}</span>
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
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-menu-2 me-1"></i> {{ __('ดำเนินการ') }}</h5></div>
                <div class="card-body d-grid gap-2">
                    <a href="{{ route('security-employment-contract.print', encrypt($contract->id)) }}" target="_blank" class="btn btn-primary">
                        <i class="ti ti-printer me-1"></i> {{ __('ดูแบบพิมพ์ (Print)') }}
                    </a>
                    @if (Gate::check('edit security employment contract'))
                        <a href="{{ route('security-employment-contract.edit', encrypt($contract->id)) }}" class="btn btn-outline-secondary">
                            <i class="ti ti-edit me-1"></i> {{ __('แก้ไข (Edit)') }}
                        </a>
                    @endif
                    @if ($contract->status === 'draft' && Gate::check('delete security employment contract'))
                        {!! Form::open(['method' => 'DELETE', 'route' => ['security-employment-contract.destroy', encrypt($contract->id)], 'class' => 'd-grid']) !!}
                        <a href="#" class="btn btn-outline-danger confirm_dialog">
                            <i class="ti ti-trash me-1"></i> {{ __('ลบ (Delete)') }}
                        </a>
                        {!! Form::close() !!}
                    @endif
                    <a href="{{ route('security-employment-contract.index') }}" class="btn btn-light">
                        <i class="ti ti-arrow-left me-1"></i> {{ __('กลับ (Back)') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
