@extends('layouts.app')

@section('page-title')
    {{ __('Line Budget') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Line Budget') }}</li>
    </ul>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        {{ __('การใช้ LINE เดือนนี้') }}
                        @if ($isGlobal)
                            <span class="badge bg-secondary">{{ __('ค่ากลางทั้งระบบ') }}</span>
                        @endif
                    </h5>
                    @if (!$isGlobal && \Auth::user()->type === 'super admin')
                        <a href="{{ route('line-budget.index', ['global' => 1]) }}" class="btn btn-sm btn-outline-secondary">
                            {{ __('ดูค่ากลางทั้งระบบ') }}
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    @if ($limit === null)
                        <div class="alert alert-info py-2">{{ __('ไม่ตั้งค่าเพดาน — ส่งได้ตามปกติ (แนะนำให้ตั้งเพดานรายเดือน)') }}</div>
                    @else
                        <div class="d-flex justify-content-between mb-1">
                            <span>{{ number_format($used) }} / {{ number_format($limit) }} {{ __('ข้อความ') }}</span>
                            <span class="fw-semibold">{{ $percent }}%</span>
                        </div>
                        <div class="progress mb-3" style="height: 12px;">
                            <div class="progress-bar {{ $percent >= 100 ? 'bg-danger' : ($percent >= $warnPercent ? 'bg-warning' : 'bg-success') }}"
                                 style="width: {{ $percent }}%"></div>
                        </div>
                        <p class="text-muted small mb-0">
                            {{ __('เตือนที่') }} {{ $warnPercent }}% · {{ __('หยุดส่งอัตโนมัติเมื่อครบ 100%') }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0">{{ __('ย้อนหลัง 3 เดือน') }}</h5></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('เดือน') }}</th>
                                <th class="text-end">{{ __('ส่งแล้ว (ข้อความ)') }}</th>
                                <th class="text-end">{{ __('ถูกบล็อก') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stats as $stat)
                                <tr>
                                    <td>{{ $stat['month'] }}</td>
                                    <td class="text-end">{{ number_format($stat['used']) }}</td>
                                    <td class="text-end">
                                        @if ($stat['blocked'] > 0)
                                            <span class="badge bg-danger">{{ $stat['blocked'] }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if (!$isGlobal)
                <div class="card mb-3">
                    <div class="card-header"><h5 class="mb-0">{{ __('แจ้งเตือนผู้บริหารผ่าน LINE') }}</h5></div>
                    <div class="card-body">
                        <p class="text-muted small">{{ __('ส่งเฉพาะเรื่องที่ผู้บริหารต้องตัดสินใจ กระดิ่งในระบบยังแจ้งทุกครั้งแม้ LINE ถูกปิดหรือโควตาเต็ม') }}</p>
                        @unless ($lineReady)
                            <div class="alert alert-warning py-2">{{ __('ระบบนี้ยังไม่ได้ตั้งค่าโทเคน LINE OA จึงยังส่งข้อความไม่ได้') }}</div>
                        @endunless
                        <form method="POST" action="{{ route('line-budget.executive') }}">
                            @csrf
                            <fieldset class="mb-3">
                                <legend class="form-label fs-6">{{ __('เรื่องที่แจ้ง') }}</legend>
                                @foreach ($executiveConfig['events'] as $event => $enabled)
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="checkbox" name="events[]" value="{{ $event }}" id="event-{{ $event }}" @checked($enabled)>
                                        <label class="form-check-label" for="event-{{ $event }}">{{ __($alertCategories[$event]['label']) }}</label>
                                    </div>
                                @endforeach
                            </fieldset>
                            <fieldset class="mb-3">
                                <legend class="form-label fs-6">{{ __('ผู้บริหารที่รับแจ้งเตือน') }}</legend>
                                @forelse ($executives as $executive)
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="checkbox" name="recipients[]" value="{{ $executive->id }}" id="recipient-{{ $executive->id }}"
                                            @checked($executiveConfig['recipient_user_ids'] === null || in_array((int) $executive->id, $executiveConfig['recipient_user_ids'], true))>
                                        <label class="form-check-label" for="recipient-{{ $executive->id }}">
                                            {{ $executive->name }}
                                            <span class="badge {{ $executive->line_user_id ? 'bg-success' : 'bg-warning' }}">{{ $executive->line_user_id ? __('เชื่อมต่อ LINE แล้ว') : __('ยังไม่เชื่อมต่อ LINE') }}</span>
                                        </label>
                                    </div>
                                @empty
                                    <p class="text-muted mb-0">{{ __('ยังไม่มีบัญชีผู้บริหารในบริษัทนี้') }}</p>
                                @endforelse
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="include_delegates" value="1" id="include-delegates" @checked($executiveConfig['include_delegates'])>
                                    <label class="form-check-label" for="include-delegates">{{ __('ส่งถึงผู้รับมอบบทบาทผู้บริหารชั่วคราวด้วย') }}</label>
                                </div>
                                <div class="form-text">{{ __('ผู้รับ 1 คนนับเป็น 1 ข้อความ เลือกครบทุกคนจะรวมผู้บริหารที่เพิ่มภายหลังด้วย') }}</div>
                            </fieldset>
                            <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                        </form>
                        <form method="POST" action="{{ route('line-budget.test') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('ส่งข้อความทดสอบถึงฉัน') }}</button>
                            <span class="form-text">{{ __('ใช้โควตา 1 ข้อความ') }}</span>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('ประวัติการส่งล่าสุด') }}</h5></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('เวลา') }}</th>
                                <th>{{ __('เรื่อง') }}</th>
                                <th>{{ __('ช่อง') }}</th>
                                <th class="text-end">{{ __('ผู้รับ') }}</th>
                                <th>{{ __('ผล') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentLogs as $log)
                                @php
                                    [$statusLabel, $statusClass] = [
                                        'sent' => [__('ส่งแล้ว'), 'bg-success'],
                                        'blocked_budget' => [__('หยุดส่ง โควตาเต็ม'), 'bg-danger'],
                                        'blocked_level' => [__('หยุดส่ง ต่ำกว่าระดับที่ตั้งไว้'), 'bg-secondary'],
                                        'failed' => [__('ส่งไม่สำเร็จ'), 'bg-danger'],
                                    ][$log->status] ?? [$log->status, 'bg-secondary'];
                                @endphp
                                <tr>
                                    <td class="small text-nowrap">{{ btDate($log->created_at, 'd/m/Y H:i') }}</td>
                                    <td>{{ isset($alertCategories[$log->category]) ? __($alertCategories[$log->category]['label']) : ($log->source ?? '—') }}</td>
                                    <td class="text-nowrap">{{ $log->channel === 'main_oa' ? 'Main OA' : 'Guard Bot' }}</td>
                                    <td class="text-end">{{ $log->recipients }}</td>
                                    <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">{{ __('ยังไม่มีการส่ง LINE') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('ตั้งค่าเพดาน') }}</h5></div>
                <div class="card-body">
                    <div class="alert alert-warning py-2 small">{{ __('โควตานี้ใช้ร่วมกับข้อความอื่นในบัญชี LINE OA เดียวกัน กรุณาตรวจยอดคงเหลือจริงใน LINE OA Manager ด้วย ระบบไม่อัปเกรดแพ็กเกจให้อัตโนมัติ') }}</div>
                    <form method="POST" action="{{ route('line-budget.update') }}">
                        @csrf
                        @if ($isGlobal)
                            <input type="hidden" name="global" value="1">
                        @endif
                        <div class="mb-3">
                            <label class="form-label">{{ __('โควตารายเดือน (จำนวนข้อความ/ผู้รับ)') }}</label>
                            <input type="number" name="monthly_limit" class="form-control" min="1" max="100000000"
                                   value="{{ $row->monthly_limit ?? '' }}" placeholder="{{ __('เว้นว่าง = ไม่จำกัด (ตามค่า env)') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('เปอร์เซ็นต์เตือน') }}</label>
                            <input type="number" name="warn_percent" class="form-control" min="1" max="99"
                                   value="{{ $row->warn_percent ?? $warnPercent }}">
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                        @if (!$isGlobal)
                            <a href="{{ route('line-budget.index', ['global' => 1]) }}" class="btn btn-link d-inline-block mt-2">
                                {{ __('ตั้งเป็นค่ากลางทั้งระบบ (super admin)') }}
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            @if (!$isGlobal)
                <div class="card mt-3">
                    <div class="card-header"><h5 class="mb-0">{{ __('โหมดประหยัด 300 ข้อความ/เดือน') }}</h5></div>
                    <div class="card-body">
                        <p class="small">{{ __('ตั้งโควตาเป็น 300 ข้อความ และส่ง LINE เฉพาะเรื่องผู้บริหารกับเหตุฉุกเฉิน หมวดอื่นแจ้งที่กระดิ่งในระบบ ค่าระดับขั้นต่ำที่ตั้งไว้เดิมจะถูกแทนที่') }}</p>
                        <form method="POST" action="{{ route('line-budget.saving-mode') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary">{{ __('ใช้โหมดประหยัด') }}</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card mt-3">
                <div class="card-header"><h5 class="mb-0">{{ __('ระดับขั้นต่ำของการแจ้งเตือนต่อประเภทงาน') }}</h5></div>
                <div class="card-body p-0 table-responsive">
                    <form method="POST" action="{{ route('line-budget.alert-levels') }}">
                        @csrf
                        @if ($isGlobal)
                            <input type="hidden" name="global" value="1">
                        @endif
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('ประเภทงาน') }}</th>
                                    <th>{{ __('ระดับของข้อความ') }}</th>
                                    <th style="min-width: 220px;">{{ __('รับขั้นต่ำ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($alertCategories as $key => $meta)
                                    @php $levelBadge = [1 => 'bg-secondary', 2 => 'bg-warning', 3 => 'bg-danger'][$meta['severity']]; @endphp
                                    <tr>
                                        <td>{{ __($meta['label']) }}</td>
                                        <td><span class="badge {{ $levelBadge }}">{{ __(['ต่ำ', 'ปานกลาง', 'สูง'][$meta['severity'] - 1]) }}</span></td>
                                        <td>
                                            <select name="levels[{{ $key }}]" class="form-select form-select-sm">
                                                @foreach ($alertLevelLabels as $value => $label)
                                                    <option value="{{ $value }}" @selected(($alertMinimums[$key] ?? 1) === $value)>
                                                        {{ __($label) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="p-3">
                            <p class="text-muted small">{{ __('ตัวอย่าง: ตั้ง "มาสาย/ขาดงาน" เป็นสูง = ระบบจะหยุดส่งข้อความระดับปานกลางของหมวดนี้ และบันทึกไว้ในประวัติการส่งล่าสุด') }}</p>
                            <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
