@php
    $users = \Auth::user();
    $languages = \App\Models\Custom::languages();
    $userLang = \Auth::user()->lang;
    $headerProfileImageUrl = userProfilePublicUrl($users->profile ?? null);
    $globalSearchReady = \Illuminate\Support\Facades\View::exists('partials.global-search-header')
        && class_exists(\App\Http\Controllers\GlobalSearchController::class)
        && class_exists(\App\Services\GlobalSearchService::class)
        && \Illuminate\Support\Facades\Route::has('global-search.index')
        && \Illuminate\Support\Facades\Route::has('global-search.json');
    $headerUnreadNotifications = collect();
    $headerUnreadCount = 0;
    if ($users && \Illuminate\Support\Facades\Schema::hasTable('user_notifications') && class_exists(\App\Services\Marketing\UserNotificationService::class)) {
        try {
            $headerNotifService = app(\App\Services\Marketing\UserNotificationService::class);
            $headerUnreadNotifications = $headerNotifService->unreadForUser($users, 8);
            $headerUnreadCount = $headerNotifService->unreadCountForUser($users);
        } catch (\Throwable $e) {
            $headerUnreadNotifications = collect();
            $headerUnreadCount = 0;
        }
    }
@endphp

<header class="pc-header">
    <div class="header-wrapper d-flex align-items-center flex-wrap gap-2 w-100"><!-- [Mobile Media Block] start -->
        <div class="me-auto pc-mob-drp">
            <ul class="list-unstyled">
                <li class="pc-h-item header-mobile-collapse">
                    <a href="#" class="pc-head-link head-link-secondary ms-0" id="sidebar-hide">
                        <i class="ti ti-menu-2"></i>
                    </a>
                </li>
                <li class="pc-h-item pc-sidebar-popup">
                    <a href="#" class="pc-head-link head-link-secondary ms-0" id="mobile-collapse">
                        <i class="ti ti-menu-2"></i>
                    </a>
                </li>
                <li class="pc-h-item d-flex align-items-center ms-1 ms-md-2">
                    <a href="https://musion.co.th/" target="_blank" rel="noopener noreferrer"
                        class="text-secondary text-decoration-none small fw-semibold">
                        {{ __('About the program') }}
                    </a>
                </li>
                @if ($globalSearchReady)
                    <li class="pc-h-item d-md-none">
                        <a href="{{ route('global-search.index') }}" class="pc-head-link head-link-secondary ms-0"
                            title="{{ __('global_search.page_title') }}">
                            <i class="ti ti-search"></i>
                        </a>
                    </li>
                @endif

            </ul>
        </div>
        <!-- [Mobile Media Block end] -->
        @if ($globalSearchReady)
            <div class="flex-grow-1 d-none d-md-flex justify-content-center px-2" style="min-width: 0; max-width: 26rem">
                @include('partials.global-search-header')
            </div>
        @endif
        <div class="ms-auto">
            <ul class="list-unstyled">

                @if (\Auth::user()->type == 'owner')
                <li class="pc-h-item" data-bs-toggle="tooltip" data-bs-original-title="{{ __('User Manual') }}" data-bs-placement="bottom">
                    <a class="pc-head-link head-link-primary me-0" href="{{ asset(Storage::url('upload/manual/คู่มือการใช้งาน.pdf')) }}" download="คู่มือการใช้งาน.pdf" target="_blank" rel="noopener noreferrer">
                        <i class="ti ti-book"></i>
                    </a>
                </li>
                <li class="pc-h-item" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Video tutorials') }}" data-bs-placement="bottom">
                    <a class="pc-head-link head-link-primary me-0"
                        href="{{ config('help.admin_manual_video_url') }}"
                        target="_blank" rel="noopener noreferrer">
                        <i class="ti ti-video"></i>
                    </a>
                </li>
                @endif
                @if (\Illuminate\Support\Facades\Schema::hasTable('user_notifications') && \Illuminate\Support\Facades\Route::has('marketing.notifications.read-all'))
                <li class="dropdown pc-h-item" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Notifications') }}" data-bs-placement="bottom">
                    <a class="pc-head-link head-link-primary dropdown-toggle arrow-none me-0 position-relative" data-bs-toggle="dropdown"
                        href="#" role="button" aria-haspopup="false" aria-expanded="false">
                        <i class="ti ti-bell"></i>
                        @if ($headerUnreadCount > 0)
                            <span class="badge bg-danger rounded-pill position-absolute top-0 start-100 translate-middle" style="font-size: 0.65rem;">
                                {{ $headerUnreadCount > 99 ? '99+' : $headerUnreadCount }}
                            </span>
                        @endif
                    </a>
                    <div class="dropdown-menu dropdown-menu-end pc-h-dropdown" style="min-width: 300px; max-width: 360px;">
                        <div class="dropdown-header d-flex align-items-center justify-content-between py-2">
                            <span class="fw-semibold">{{ __('Notifications') }}</span>
                            @if ($headerUnreadCount > 0)
                                <form method="POST" action="{{ route('marketing.notifications.read-all') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">
                                        {{ __('Mark all read') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                        <div class="dropdown-divider my-0"></div>
                        <div style="max-height: 300px; overflow-y: auto;">
                            @forelse ($headerUnreadNotifications as $notif)
                                @php
                                    $notifSeverity = in_array($notif->severity ?? '', ['warn', 'critical'], true) ? $notif->severity : 'info';
                                    $notifBorder = ['info' => '', 'warn' => 'border-start border-warning border-3', 'critical' => 'border-start border-danger border-3'][$notifSeverity];
                                    $notifIcon = ['info' => 'ti-info-circle', 'warn' => 'ti-alert-triangle', 'critical' => 'ti-alert-octagon'][$notifSeverity];
                                @endphp
                                <div class="dropdown-item text-wrap py-2 border-bottom {{ $notifBorder }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            @if (!empty($notif->action_url))
                                                <a href="{{ $notif->action_url }}" class="text-body fw-semibold text-decoration-none d-block">
                                                    <i class="ti {{ $notifIcon }} {{ $notifSeverity === 'critical' ? 'text-danger' : ($notifSeverity === 'warn' ? 'text-warning' : 'text-muted') }}"></i>
                                                    {{ $notif->title }}
                                                </a>
                                            @else
                                                <div class="fw-semibold">
                                                    <i class="ti {{ $notifIcon }} {{ $notifSeverity === 'critical' ? 'text-danger' : ($notifSeverity === 'warn' ? 'text-warning' : 'text-muted') }}"></i>
                                                    {{ $notif->title }}
                                                </div>
                                            @endif
                                            @if (!empty($notif->body))
                                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($notif->body, 80) }}</div>
                                            @endif
                                        </div>
                                        @if (\Illuminate\Support\Facades\Route::has('marketing.notifications.read'))
                                            <form method="POST" action="{{ route('marketing.notifications.read', $notif->id) }}" class="m-0 flex-shrink-0">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-1" title="{{ __('Mark read') }}">
                                                    <i class="ti ti-check"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="dropdown-item text-muted text-center py-3 small">
                                    {{ __('No unread notifications') }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                </li>
                @endif
                <li class="dropdown pc-h-item" data-bs-toggle="tooltip" data-bs-original-title="{{__('Language')}}" data-bs-placement="bottom">
                    <a class="pc-head-link head-link-primary dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown"
                        href="#" role="button" aria-haspopup="false" aria-expanded="false" >
                        <i class="ti ti-language"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end pc-h-dropdown">
                        @php
                            $allowedLanguages = ['thai', 'english'];
                        @endphp
                        @foreach($allowedLanguages as $language)
                            <a href="{{route('language.change',$language)}}" class="dropdown-item {{ $userLang==$language?'active':'' }}">
                                <span class="align-middle">{{ucfirst( $language)}}</span>
                            </a>
                        @endforeach
                    </div>
                </li>
                @if (\Auth::user()->type == 'super admin' || \Auth::user()->type == 'owner')
                    <li class="dropdown pc-h-item pc-mega-menu" data-bs-toggle="tooltip" data-bs-original-title="{{__('Theme Settings')}}" data-bs-placement="bottom">
                        <a href="#" class="pc-head-link head-link-secondary dropdown-toggle arrow-none me-0"
                            data-bs-toggle="offcanvas" data-bs-target="#offcanvas_pc_layout">
                            <i class="ti ti-settings"></i>
                        </a>
                    </li>
                @endif
                <li class="dropdown pc-h-item header-user-profile">
                    <a class="pc-head-link head-link-primary dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown"
                        href="#" role="button" aria-haspopup="false" aria-expanded="false">
                        @php
                            $profileFile = trim((string) ($users->profile ?? ''));
                            $hasRealAvatar = $profileFile !== ''
                                && $profileFile !== 'avatar.jpg'
                                && file_exists(storage_path('app/public/upload/profile/' . $profileFile));
                            $avatarInitial = mb_strtoupper(mb_substr(trim((string) ($users->name ?? 'U')), 0, 1));
                        @endphp
                        <span class="user-avtar overflow-hidden rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #0f2942; color: #ffffff; font-weight: 700; font-size: 0.95rem;">
                            @if ($hasRealAvatar)
                                <img src="{{ $headerProfileImageUrl }}" alt="user-image" class="w-100 h-100" style="object-fit: cover; object-position: center;" />
                            @else
                                {{ $avatarInitial ?: 'U' }}
                            @endif
                        </span>
                        <span>
                            <i class="ti ti-user-check"></i>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
                        <div class="dropdown-header">
                            <h4>
                                {{ __('Good Morning') }},
                                <span class="small text-muted">{{\Auth::user()->name}}</span>
                            </h4>
                            <p class="text-muted">{{\Auth::user()->type}}</p>

                            <div class="profile-notification-scroll position-relative"
                                style="max-height: calc(100vh - 280px)">
                                <!-- <hr />
                                {!! Form::open(['method' => 'DELETE', 'route' => ['setting.account.delete']]) !!}
                                <a href="#" class="dropdown-item common_confirm_dialog" data-actions="Account">
                                    <i class="ti ti-user-x"></i>
                                    <span>{{ __('Account Delete') }}</span>
                                </a>
                                {!! Form::close() !!} -->
                                @impersonating()
                                <a href="{{ route('impersonate.leave') }}" class="dropdown-item" data-actions="Account">
                                    <i class="ti ti-transfer-out"></i>
                                    <span>{{ __('Leave') }}</span>
                                </a>
                                @endImpersonating
                                @if (\Auth::user()->type !== 'client')
                                    <a href="{{ route('profile.signature.edit') }}" class="dropdown-item">
                                        <i class="ti ti-writing-sign"></i>
                                        <span>{{ __('ลายเซ็นของฉัน') }}</span>
                                    </a>
                                @endif
                                <a href="{{ route('logout') }}" class="dropdown-item"  onclick="event.preventDefault(); document.getElementById('frm-logout').submit();">
                                    <i class="ti ti-logout"></i>
                                    <span>{{ __('Logout') }}</span>
                                    <form id="frm-logout" action="{{ route('logout') }}" method="POST" class="d-none">
                                        {{ csrf_field() }}
                                    </form>
                                </a>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</header>
