@extends('layouts.app')

@section('page-title')
    {{ __('Notifications') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Notifications') }}</li>
    </ul>
@endsection

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex gap-2">
                <a href="{{ route('marketing.notifications.all') }}" class="btn btn-sm {{ $unreadOnly ? 'btn-outline-secondary' : 'btn-primary' }}">{{ __('ทั้งหมด') }}</a>
                <a href="{{ route('marketing.notifications.all', ['filter' => 'unread']) }}" class="btn btn-sm {{ $unreadOnly ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('ยังไม่อ่าน') }}</a>
            </div>
            @include('notifications.partials.actions', ['hasUnread' => app(\App\Services\Marketing\UserNotificationService::class)->unreadCountForUser(auth()->user()) > 0])
        </div>
        <div class="card-body p-0">
            @forelse ($notifications as $notif)
                @include('notifications.partials.item', ['notif' => $notif, 'isRead' => $notif->isReadBy((int) auth()->id())])
            @empty
                <div class="text-muted text-center py-5">{{ __('ไม่มีการแจ้งเตือน') }}</div>
            @endforelse
        </div>
        @if ($notifications->hasPages())
            <div class="card-footer">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
