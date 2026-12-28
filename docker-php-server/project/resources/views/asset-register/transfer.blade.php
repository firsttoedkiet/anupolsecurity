@extends('layouts.app')
@section('page-title')
    {{ __('ย้าย / ถอน / สับเปลี่ยนอุปกรณ์หน้างาน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('unit-asset-register.index') }}">{{ __('ทะเบียนทรัพย์สินหน่วยงาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ย้าย/ถอนอุปกรณ์') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('บันทึกการเคลื่อนย้าย') }} - {{ $register->unit_name }}</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        <strong>{{ __('ไซต์ปัจจุบัน:') }}</strong>
                        {{ $register->clientLocation ? $register->clientLocation->mainSiteShortLabel() : __('ยังไม่ผูกไซต์งาน') }}
                    </p>
                    <form method="POST" action="{{ route('unit-asset-register.transfer', $register->id) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">{{ __('ประเภทการดำเนินการ') }}</label>
                            <select name="transfer_type" id="transfer_type" class="form-select basic-select" required>
                                @foreach (\App\Models\AssetTransfer::$types as $k => $label)
                                    <option value="{{ $k }}">{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3" id="to-location-group">
                            <label class="form-label">{{ __('ไซต์ปลายทาง') }}</label>
                            <select name="to_client_location_id" id="to_client_location_id" class="form-select basic-select">
                                <option value="">{{ __('-- เลือกไซต์ปลายทาง --') }}</option>
                                @foreach ($locations as $locId => $label)
                                    <option value="{{ $locId }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('วันที่ดำเนินการ') }}</label>
                            <input type="date" name="transfer_date" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('เหตุผล / หมายเหตุ') }}</label>
                            <textarea name="reason" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                            <a href="{{ route('unit-asset-register.show', $register->id) }}" class="btn btn-light">{{ __('Back') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('ประวัติการย้าย / ถอน / สับเปลี่ยน') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('วันที่') }}</th>
                                    <th>{{ __('ประเภท') }}</th>
                                    <th>{{ __('จากไซต์') }}</th>
                                    <th>{{ __('ไปไซต์') }}</th>
                                    <th>{{ __('ผู้ทำรายการ') }}</th>
                                    <th>{{ __('เหตุผล') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($register->transfers as $t)
                                    <tr>
                                        <td>{{ $t->transfer_date?->format('Y-m-d') }}</td>
                                        <td>{{ __(\App\Models\AssetTransfer::$types[$t->transfer_type] ?? $t->transfer_type) }}</td>
                                        <td>{{ $t->fromLocation ? $t->fromLocation->mainSiteShortLabel() : '-' }}</td>
                                        <td>{{ $t->toLocation ? $t->toLocation->mainSiteShortLabel() : '-' }}</td>
                                        <td>{{ $t->transferredByUser?->name ?? '-' }}</td>
                                        <td>{{ $t->reason ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">{{ __('ยังไม่มีประวัติการเคลื่อนย้าย') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
        $(function () {
            function toggleDest() {
                var isWithdraw = $('#transfer_type').val() === 'withdraw';
                $('#to-location-group').toggle(!isWithdraw);
                $('#to_client_location_id').prop('required', !isWithdraw);
            }
            $('#transfer_type').on('change', toggleDest);
            toggleDest();
        });
    </script>
    @endpush
@endsection
