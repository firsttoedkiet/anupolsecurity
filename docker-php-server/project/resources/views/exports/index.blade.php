@extends('layouts.app')

@section('page-title')
    {{ __('รายการส่งออกเบื้องหลัง') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รายการส่งออก') }}</li>
    </ul>
@endsection

@section('content')
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0">{{ __('ไฟล์ที่ส่งออกล่าสุด') }}</h5>
                <div class="d-flex gap-2 flex-wrap">
                    @foreach ($modules as $key => $module)
                        @if (\Illuminate\Support\Facades\Gate::check($module['permission']))
                            <form method="POST" action="{{ route('exports.start', $key) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-success">
                                    <i class="ti ti-loader align-text-bottom"></i> {{ $module['label'] }}
                                </button>
                            </form>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="card-body table-responsive">
                @if ($records->isEmpty())
                    <p class="text-muted mb-0">{{ __('ยังไม่มีรายการส่งออก — กดปุ่ม Export เบื้องหลังในหน้ารายงาน') }}</p>
                @else
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('รายงาน') }}</th>
                                <th>{{ __('ผู้สร้าง') }}</th>
                                <th>{{ __('สถานะ') }}</th>
                                <th>{{ __('เวลาเริ่ม') }}</th>
                                <th>{{ __('เสร็จ/ผิดพลาด') }}</th>
                                <th class="text-end">{{ __('ไฟล์') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                @php
                                    $badge = match ($record->status) {
                                        \App\Models\ExportJob::STATUS_DONE => 'bg-success',
                                        \App\Models\ExportJob::STATUS_FAILED => 'bg-danger',
                                        \App\Models\ExportJob::STATUS_PROCESSING => 'bg-warning text-dark',
                                        default => 'bg-secondary',
                                    };
                                    $statusLabel = match ($record->status) {
                                        \App\Models\ExportJob::STATUS_DONE => 'สร้างเสร็จ',
                                        \App\Models\ExportJob::STATUS_FAILED => 'ล้มเหลว',
                                        \App\Models\ExportJob::STATUS_PROCESSING => 'กำลังสร้าง',
                                        default => 'รอคิว',
                                    };
                                @endphp
                                <tr>
                                    <td>{{ \App\Services\Export\ExportRegistry::get($record->module)['label'] ?? $record->module }}</td>
                                    <td>{{ $record->user->name ?? $record->user_id }}</td>
                                    <td><span class="badge {{ $badge }}">{{ $statusLabel }}</span></td>
                                    <td>{{ optional($record->created_at)->format('d/m/Y H:i') }}</td>
                                    <td>
                                        @if ($record->status === \App\Models\ExportJob::STATUS_FAILED && $record->error)
                                            <span class="text-danger" title="{{ $record->error }}">{{ Str::limit($record->error, 60) }}</span>
                                        @else
                                            {{ optional($record->finished_at)->format('d/m/Y H:i') }}
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if ($record->isDownloadable())
                                            <a href="{{ route('exports.download', $record->id) }}" class="btn btn-sm btn-primary">
                                                <i class="ti ti-download align-text-bottom"></i> {{ $record->file_name }}
                                            </a>
                                            @if ($record->expires_at)
                                                <div class="text-muted f-12">{{ __('หมดอายุ') }} {{ $record->expires_at->format('d/m/Y') }}</div>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
