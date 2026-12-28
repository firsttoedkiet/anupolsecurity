@php
    $rd = $roleDashboard ?? [];
    $rdCards = $rd['cards'] ?? [];
    $rdItems = $rd['items'] ?? [];
    $rdActions = $rd['quick_actions'] ?? [];
    $rdPendingExec = (int) ($rd['pending_exec_total'] ?? 0);
    $rdMode = $rd['mode'] ?? 'default';
@endphp

<div class="col-12 mb-3">
    <div class="card border-0 shadow-sm mb-0" style="border-radius:12px;border-left:4px solid #0f2b46 !important;">
        <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    @if (!empty($rd['role_badge']))
                        <span class="badge rounded-pill" style="background:#0f2b46;color:#fff;font-weight:600;padding:5px 10px;">
                            {{ __($rd['role_badge']) }}
                        </span>
                    @endif
                    @if (in_array($rdMode, ['ceo', 'owner'], true) && $rdPendingExec > 0)
                        <span class="mkt-notif-dot" style="display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 6px;border-radius:999px;background:#dc2626;color:#fff;font-size:.75rem;font-weight:700;line-height:1;" title="{{ __('รออนุมัติ') }}">{{ $rdPendingExec }}</span>
                    @endif
                </div>
                <h5 class="mb-1 fw-bold" style="color:#0f2b46;">{{ __($rd['heading'] ?? 'Dashboard') }}</h5>
                @if (!empty($rd['subheading']))
                    <p class="text-muted mb-0" style="font-size:.875rem;">{{ __($rd['subheading']) }}</p>
                @endif
            </div>
            @if (!empty($rdActions))
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($rdActions as $act)
                        <a href="{{ $act['url'] }}"
                           class="btn btn-sm {{ !empty($act['primary']) ? 'btn-primary' : 'btn-outline-secondary' }} d-inline-flex align-items-center gap-1"
                           style="{{ !empty($act['primary']) ? 'background:#0f2b46;border-color:#0f2b46;' : '' }}">
                            @if (!empty($act['icon']))
                                <i class="ti {{ $act['icon'] }}"></i>
                            @endif
                            <span>{{ __($act['label']) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

@if (!empty($rdCards))
    @foreach ($rdCards as $card)
        @php
            $tone = $card['tone'] ?? 'primary';
            $bgMap = [
                'danger' => 'bg-light-danger text-danger',
                'warning' => 'bg-light-warning text-warning',
                'success' => 'bg-light-success text-success',
                'info' => 'bg-light-info text-info',
                'primary' => 'bg-light-primary text-primary',
            ];
            $iconCls = $bgMap[$tone] ?? 'bg-light-primary text-primary';
        @endphp
        <div class="col-lg-3 col-md-6">
            @if (!empty($card['url']))
                <a href="{{ $card['url'] }}" class="text-decoration-none d-block">
            @endif
            <div class="card position-relative h-100" style="border-radius:12px;transition:transform .12s ease, box-shadow .12s ease;">
                @if (!empty($card['notify']))
                    <span class="mkt-notif-dot position-absolute"
                          style="top:10px;right:10px;display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 6px;border-radius:999px;background:#dc2626;color:#fff;font-size:.75rem;font-weight:700;line-height:1;box-shadow:0 2px 6px rgba(220,38,38,.35);"
                          title="{{ __('มีงานรอดำเนินการ') }}">{{ $card['value'] }}</span>
                @endif
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar {{ $iconCls }}">
                                <i class="ti {{ $card['icon'] ?? 'ti-file' }} f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="mb-1 text-muted" style="font-size:.82rem;">{{ __($card['label']) }}</p>
                            <h4 class="mb-0 fw-bold" style="color:#0f2b46;font-variant-numeric:tabular-nums;">{{ $card['value'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            @if (!empty($card['url']))
                </a>
            @endif
        </div>
    @endforeach
@endif

@if (!empty($rd['list_title']))
    <div class="col-12 mt-2">
        <div class="card" style="border-radius:12px;">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="mb-0 fw-bold" style="color:#0f2b46;">{{ __($rd['list_title']) }}</h5>
                    @if (count($rdItems) > 0)
                        <span class="badge bg-light-secondary text-secondary rounded-pill">{{ count($rdItems) }}</span>
                    @endif
                </div>
                @if (!empty($rd['list_more_url']))
                    <a href="{{ $rd['list_more_url'] }}" class="btn btn-sm btn-outline-primary">
                        {{ __($rd['list_more_label'] ?? 'ดูทั้งหมด') }} <i class="ti ti-arrow-right ms-1"></i>
                    </a>
                @endif
            </div>
            <div class="card-body p-0">
                @if (count($rdItems) === 0)
                    <div class="text-center py-5 text-muted">
                        <i class="ti ti-circle-check f-32 d-block mb-2 text-success opacity-75"></i>
                        <p class="mb-0">{{ __($rd['list_empty'] ?? 'ไม่มีรายการค้างดำเนินการ') }}</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 mkt-table-compact">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="white-space:nowrap;">{{ __('เลขที่เอกสาร') }}</th>
                                    <th>{{ __('รายการ / หน่วยงาน') }}</th>
                                    <th style="white-space:nowrap;">{{ __('สถานะ') }}</th>
                                    <th style="white-space:nowrap;">{{ __('อัปเดตล่าสุด') }}</th>
                                    <th class="text-end pe-4" style="white-space:nowrap;">{{ __('ดำเนินการ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rdItems as $item)
                                    @php
                                        $pillMap = [
                                            'danger' => 'mkt-pill mkt-pill-danger',
                                            'warning' => 'mkt-pill mkt-pill-warning',
                                            'success' => 'mkt-pill mkt-pill-success',
                                            'info' => 'mkt-pill mkt-pill-info',
                                            'primary' => 'mkt-pill mkt-pill-info',
                                        ];
                                        $pillCls = $pillMap[$item['status_tone'] ?? 'secondary'] ?? 'mkt-pill mkt-pill-neutral';
                                    @endphp
                                    <tr>
                                        <td class="ps-4 fw-semibold" style="white-space:nowrap;color:#0f2b46;">
                                            {{ $item['code'] }}
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $item['title'] }}</div>
                                            @if (!empty($item['subtitle']))
                                                <div class="text-muted" style="font-size:.8rem;">{{ $item['subtitle'] }}</div>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <span class="{{ $pillCls }}">{{ __($item['status_label']) }}</span>
                                        </td>
                                        <td class="text-muted" style="white-space:nowrap;font-size:.82rem;">
                                            {{ $item['updated_at'] ?: '-' }}
                                        </td>
                                        <td class="text-end pe-4" style="white-space:nowrap;">
                                            <a href="{{ $item['url'] }}" class="btn btn-sm btn-outline-primary">
                                                {{ __($item['action_label'] ?? 'เปิดดู') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
