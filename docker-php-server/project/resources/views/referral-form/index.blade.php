@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('ใบส่งตัวพนักงาน') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบส่งตัวพนักงาน') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบส่งตัวพนักงาน') }}</h5>
                            <p class="small text-muted mb-0">{{ __('พิมพ์ได้ 3 ใบ: หนังสือ / บัญชีรายชื่อ / ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน') }}</p>
                        </div>
                        @if (Gate::check('create referral form'))
                        <div class="col-auto">
                            <a href="{{ route('referral-form.create') }}" class="btn btn-secondary">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('Create') }}
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('เรื่อง') }}</th>
                                    <th>{{ __('พนักงาน') }}</th>
                                    <th>{{ __('วันที่เอกสาร') }}</th>
                                    <th width="300">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($forms as $f)
                                    <tr>
                                        <td>{{ $f->document_no }}</td>
                                        <td class="small">{{ \Illuminate\Support\Str::limit($f->subject_line ?? '-', 48) }}</td>
                                        <td class="small">
                                            @if ($f->employees->isNotEmpty())
                                                {{ $f->employees->first()->full_name }}
                                                @if ($f->employees->count() > 1)
                                                    <span class="text-muted">(+{{ $f->employees->count() - 1 }})</span>
                                                @endif
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $f->document_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>
                                            <div class="cart-action">
                                                <a href="{{ route('referral-form.show', encrypt($f->id)) }}"
                                                    class="avtar avtar-xs btn-link bg-light-success text-success rounded-3 text-decoration-none"
                                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('View') }}"
                                                    title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('referral-form.print-letter', encrypt($f->id)) }}"
                                                    target="_blank" class="avtar avtar-xs btn-link-secondary text-info"
                                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('เอกสารที่ 1 หนังสือ') }}"
                                                    title="{{ __('เอกสารที่ 1 หนังสือ') }}"><i data-feather="mail"></i></a>
                                                <a href="{{ route('referral-form.print-roster', encrypt($f->id)) }}"
                                                    target="_blank" class="avtar avtar-xs btn-link-secondary text-info"
                                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('เอกสารที่ 2 บัญชีรายชื่อ') }}"
                                                    title="{{ __('เอกสารที่ 2 บัญชีรายชื่อ') }}"><i data-feather="clipboard"></i></a>
                                                <a href="{{ route('referral-form.print-permission-request', encrypt($f->id)) }}"
                                                    target="_blank" class="avtar avtar-xs btn-link-secondary text-info"
                                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('เอกสารที่ 3 ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน') }}"
                                                    title="{{ __('เอกสารที่ 3 ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน') }}"><i data-feather="shield"></i></a>
                                                @if (Gate::check('edit referral form'))
                                                <a href="{{ route('referral-form.edit', encrypt($f->id)) }}"
                                                    class="avtar avtar-xs btn-link-secondary text-info"
                                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                    title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                @endif
                                                @if (Gate::check('delete referral form'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['referral-form.destroy', encrypt($f->id)], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}"
                                                    title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($forms->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $forms->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        });
    </script>
@endpush
