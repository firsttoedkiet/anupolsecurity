@extends('layouts.app')

@section('page-title')
    {{ __('ใบส่งตัวพนักงาน') }} — {{ $form->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('referral-form.index') }}">{{ __('ใบส่งตัวพนักงาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-11">
            @include('partials.print-company-letterhead-settings', [
                'letterheadLogoMaxHeight' => '115px',
                'letterheadCertMaxHeight' => '58px',
            ])
            <div class="card mt-3">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ $form->document_no }}</h5>
                            <p class="small text-muted mb-0">{{ __('ชุดเอกสาร 3 ใบ: หนังสือ / บัญชีรายชื่อ / ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน') }}</p>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            <a href="{{ route('referral-form.print-letter', encrypt($form->id)) }}" target="_blank" class="btn btn-secondary btn-sm" title="{{ __('เอกสารที่ 1 หนังสือ') }}"><i class="ti ti-mail"></i> {{ __('เอกสารที่ 1 หนังสือ') }}</a>
                            <a href="{{ route('referral-form.print-roster', encrypt($form->id)) }}" target="_blank" class="btn btn-secondary btn-sm" title="{{ __('เอกสารที่ 2 บัญชีรายชื่อ') }}"><i class="ti ti-list-details"></i> {{ __('เอกสารที่ 2 บัญชีรายชื่อ') }}</a>
                            <a href="{{ route('referral-form.print-permission-request', encrypt($form->id)) }}" target="_blank" class="btn btn-secondary btn-sm" title="{{ __('เอกสารที่ 3 ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน') }}"><i class="ti ti-shield-check"></i> {{ __('เอกสารที่ 3 ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน') }}</a>
                            @if (Gate::check('edit referral form'))
                            <a href="{{ route('referral-form.edit', encrypt($form->id)) }}" class="btn btn-outline-secondary btn-sm">{{ __('Edit') }}</a>
                            @endif
                            <a href="{{ route('referral-form.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <h6 class="text-primary">{{ __('หนังสือ') }}</h6>
                            <p class="mb-1"><strong>{{ __('เรื่อง') }}</strong> {{ $form->subject_line }}</p>
                            <p class="mb-0 small" style="white-space: pre-wrap;"><strong>{{ __('เรียน') }}</strong><br>{{ $form->recipientClient?->name ?? $form->recipient_line }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <p class="mb-1"><strong>{{ __('วันที่เอกสาร') }}</strong> {{ $form->document_date?->format('d/m/Y') ?? '-' }}</p>
                            <p class="mb-1"><strong>{{ __('วันมีผล') }}</strong> {{ $form->effective_date?->format('d/m/Y') ?? '-' }}</p>
                            @if ($form->attachments->isNotEmpty())
                                <p class="mb-0 small"><strong>{{ __('สิ่งที่ส่งมาด้วย') }}</strong></p>
                                <ol class="small mb-0 ps-3">
                                    @foreach ($form->attachments as $att)
                                        <li>{{ $att->item_name }} {{ __('จำนวน') }} {{ $att->quantity }} {{ $att->unit }}</li>
                                    @endforeach
                                </ol>
                            @elseif (trim((string) ($form->attachment_description ?? '')) !== '')
                                <p class="mb-0 small"><strong>{{ __('สิ่งที่ส่งมาด้วย') }}</strong><br>{!! nl2br(e($form->attachment_description)) !!}</p>
                            @endif
                        </div>
                        <div class="col-12 mb-3">
                            <strong>{{ __('เนื้อหาหนังสือ') }}</strong>
                            <div class="border rounded p-3 small mt-1" style="white-space: pre-wrap;">{{ $form->body_letter }}</div>
                        </div>
                        @if ($form->contacts->isNotEmpty())
                            <div class="col-12 mb-3">
                                <strong>{{ __('ผู้ติดต่อ') }}</strong>
                                <ol class="small mb-0 ps-3 mt-1">
                                    @foreach ($form->contacts as $c)
                                        <li>{{ $c->contact_name }} — {{ __('เบอร์โทร') }} {{ $c->contact_phone }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                        <div class="col-md-12 mb-3">
                            <strong>{{ __('รายชื่อพนักงาน') }} ({{ $form->employees->count() }} {{ __('คน') }})</strong>
                            <div class="table-responsive mt-2">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>{{ __('ชื่อ-สกุล') }}</th>
                                            <th>{{ __('ตำแหน่ง') }}</th>
                                            <th>{{ __('เบอร์โทร') }}</th>
                                            <th>{{ __('หมายเหตุ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($form->employees as $e)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $e->full_name }}</td>
                                                <td>{{ $e->position ?: '-' }}</td>
                                                <td>{{ $e->phone ?: '-' }}</td>
                                                <td>{{ $e->remark ?: '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @php
                            $rosterHeadline = trim((string) ($form->recipientClient?->name ?? $form->recipient_line ?? $form->roster_org_title ?? ''));
                        @endphp
                        @if ($rosterHeadline !== '')
                            <div class="col-12 mb-2">
                                <strong>{{ __('หัวบัญชีรายชื่อ') }}</strong> {{ $rosterHeadline }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
