<div class="d-flex align-items-center gap-3">
    <form method="POST" action="{{ route('marketing.notifications.read-all') }}" class="m-0 {{ $hasUnread ? '' : 'd-none' }}" data-notif-action="read-all">
        @csrf
        <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">{{ __('Mark all read') }}</button>
    </form>
    @if ($withClear ?? false)
        <form method="POST" action="{{ route('marketing.notifications.clear-read') }}" class="m-0" data-notif-action="clear">
            @csrf
            <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none text-muted">{{ __('ล้างที่อ่านแล้ว') }}</button>
        </form>
    @endif
</div>
