@php
    $severity = in_array($notif->severity ?? '', ['warn', 'critical'], true) ? $notif->severity : 'info';
    $accent = ['info' => '', 'warn' => 'notif-warn', 'critical' => 'notif-critical'][$severity];
    $icon = ['info' => 'ti-info-circle text-muted', 'warn' => 'ti-alert-triangle text-warning', 'critical' => 'ti-alert-octagon text-danger'][$severity];
@endphp
<div class="notif-item text-wrap px-3 py-2 border-bottom {{ $accent }} {{ $isRead ? '' : 'is-unread' }}" data-notif-id="{{ $notif->id }}">
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
            <a href="{{ route('marketing.notifications.open', $notif->id) }}" class="notif-title text-body text-decoration-none d-block">
                <span class="notif-dot" aria-label="{{ __('ยังไม่อ่าน') }}"></span>
                <i class="ti {{ $icon }}"></i>
                {{ $notif->title }}
            </a>
            @if (!empty($notif->body))
                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($notif->body, 80) }}</div>
            @endif
            <div class="small text-muted">{{ btDate($notif->created_at, 'd/m/Y H:i') }}</div>
        </div>
        <form method="POST" action="{{ route('marketing.notifications.read', $notif->id) }}" class="notif-mark m-0 flex-shrink-0" data-notif-action="read">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-1" title="{{ __('Mark read') }}" aria-label="{{ __('Mark read') }}">
                <i class="ti ti-check"></i>
            </button>
        </form>
    </div>
</div>
