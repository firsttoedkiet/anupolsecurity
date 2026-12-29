@php
    $admin_logo = getSettingsValByName('company_logo');
    $theme_mode = getSettingsValByName('theme_mode');
    $light_logo = getSettingsValByName('light_logo');
    if (auth()->user()->type != 'super admin') {
        $light_logo = getSettingsValByName('company_light_logo');
    }
    $ids = parentId();
    $authUser = \App\Models\User::find($ids);
    $subscription = ($authUser && $authUser->subscription)
        ? \App\Models\Subscription::find($authUser->subscription)
        : null;
    $routeName = optional(\Request::route())->getName() ?? '';
    $pricing_feature_settings = getSettingsValByIdName(1, 'pricing_feature');
@endphp
<style>
    header.pc-header, nav.pc-sidebar .m-header {
        box-shadow: 0 2px 5px rgba(23, 43, 68, .10), 0 1px 0 rgba(23, 43, 68, .06);
    }
    nav.pc-sidebar .m-header { position: relative; z-index: 1; }
    /* Shared list filters. Use .list-filter for custom search toolbars. */
    .pc-container :is(form[method="get" i], .list-filter, .dataTables_filter, .dt-search) {
        --list-control-height: 45px;
    }
    .pc-container :is(form[method="get" i], .list-filter, .dataTables_filter, .dt-search)
    :is(input.form-control:not([type="file"]), select.form-select:not([multiple]), select.form-control:not([multiple]), .select2-selection--single, .btn:not(.dropdown-item, .d-none)) {
        min-height: var(--list-control-height) !important;
        box-sizing: border-box;
    }
    .pc-container :is(form[method="get" i], .list-filter) :is(.btn:not(.d-none, .dropdown-item), .select2-selection--single) {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
    }
    .pc-container :is(form[method="get" i], .list-filter) .select2-selection--single {
        display: flex;
        justify-content: flex-start;
    }
    .pc-container :is(form[method="get" i], .list-filter) .select2-selection__arrow { height: 100%; }
    .pc-container :is(form[method="get" i].row, form[method="get" i] > .row, .list-filter.row) {
        align-items: end;
    }
    .pc-container form.row:has(#list-search) {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin: 0 0 20px !important;
        padding-top: 4px;
    }
    .pc-container form.row:has(#list-search) > div {
        margin: 0;
        padding: 0;
        width: auto;
    }
    .pc-container form.row > div:has(> #list-search) {
        flex: 0 1 42%;
        min-width: min(100%, 260px);
    }
    .pc-container form.row:has(#list-search) .btn { padding-inline: 16px; }
    @media (max-width: 767px) {
        .pc-container form.row > div:has(> #list-search) { flex-basis: 100%; }
    }
    .pc-container :is(form[method="get" i], .list-filter) .form-label {
        font-size: 13.6px;
        font-weight: 600;
        color: var(--bs-secondary-color);
    }
    .pc-container :is(form[method="get" i], .list-filter) :is(input.form-control, select.form-select, .select2-selection--single) {
        font-size: 15px;
        padding-inline-start: 12px;
    }
    .pc-container :is(form[method="get" i], .list-filter) .btn-sm {
        font-size: 14.4px;
        padding-inline: 16px;
        border-radius: 6px;
    }
    .pc-container :is(form[method="get" i], .list-filter) .select2-container:has(.select2-selection--single),
    .pc-container :is(form[method="get" i], .list-filter) .select2-container .selection:has(.select2-selection--single) {
        display: block;
        width: 100% !important;
        min-width: 0;
    }
    .pc-container :is(form[method="get" i], .list-filter) .select2-selection--single {
        position: relative;
        width: 100%;
        border: 1px solid var(--bs-border-color);
        border-radius: 8px;
    }
    .pc-container :is(form[method="get" i], .list-filter) .select2-selection--single .select2-selection__rendered {
        width: 100%;
        padding-inline: 0 36px;
        color: var(--bs-body-color);
        font-size: 15px;
    }
    .pc-container :is(form[method="get" i], .list-filter) .select2-selection__placeholder { color: inherit; }
    .pc-container :is(form[method="get" i], .list-filter) .select2-selection--single .select2-selection__arrow {
        top: 0;
        right: 8px;
        height: 100%;
    }
    .pc-container form[method="get" i] > .row:has(#guard_index_search) {
        --bs-gutter-x: 16px;
        --bs-gutter-y: 16px;
        padding-top: 16px;
    }
    @media (min-width: 1025px) and (max-width: 1279px) {
        .pc-container .row:has(> div > #guard_index_search) > .col-lg-2 { width: 25%; }
    }
    /* The theme removes desktop padding on edge-to-edge table cards. */
    .pc-container :is(.table-card > .card-body, .card-body.table-body)
    > .table-responsive > form.row:has(#list-search) {
        padding-top: 16px;
    }
    @media (min-width: 576px) {
        .pc-container :is(.table-card > .card-body, .card-body.table-body)
        > :is(form[method="get" i], .list-filter),
        .pc-container :is(.table-card > .card-body, .card-body.table-body)
        > .table-responsive > :is(form[method="get" i], .list-filter) {
            padding-inline: var(--bs-card-spacer-x, 25px);
        }
    }
    nav.pc-sidebar {
        --pc-sidebar-background: #1b2e48;
        --pc-sidebar-color: #bccade;
        --pc-sidebar-color-rgb: 188, 202, 222;
        --pc-sidebar-caption-color: #a9c2de;
        --pc-sidebar-active-color: #fff;
        --pc-sidebar-active-color-rgb: 255, 255, 255;
        --pc-sidebar-submenu-border-color: #38516d;
        background: linear-gradient(180deg, #1b2d46, #233c5e);
    }
    nav.pc-sidebar .m-header { background: #fff; }
    .pc-sidebar #pc-navbar .pc-caption label { color: var(--pc-sidebar-caption-color); }
    .pc-sidebar #pc-navbar .pc-submenu { background: #192d46; }
    .pc-sidebar #pc-navbar .pc-link { color: var(--pc-sidebar-color); }
    .pc-sidebar #pc-navbar .pc-link :is(.pc-micon, .pc-mtext, .pc-arrow, .pc-micon i, .pc-arrow i) {
        color: inherit !important;
    }
    .pc-sidebar #pc-navbar .pc-item.active > .pc-link .pc-micon i {
        color: #fff !important;
    }
    .pc-sidebar #pc-navbar .pc-link:is(:hover, :focus-visible) {
        background: #2b496e;
        color: #fff;
    }
    .pc-sidebar #pc-navbar .pc-item.active > .pc-link,
    .pc-sidebar #pc-navbar .pc-link.active {
        background: linear-gradient(100deg, #3679c5, #30598d);
        border-radius: 12px;
        color: #fff;
    }
    .pc-sidebar #pc-navbar .pc-link:focus-visible {
        outline: 2px solid #b6dcff;
        outline-offset: -2px;
    }
    .pc-sidebar #pc-navbar-menu-filter {
        background: #162a42;
        border-color: #526b87;
        color: #fff;
    }
    .pc-sidebar #pc-navbar-menu-filter::placeholder,
    .pc-sidebar .pc-sidebar-search { color: #bdcee2; }
    nav.pc-sidebar .navbar-wrapper {
        height: 100%;
        display: flex !important;
        flex-direction: column;
    }
    nav.pc-sidebar .navbar-wrapper > .navbar-content {
        flex: 1 1 0;
        height: 0;
        min-height: 0;
        overflow: hidden;
    }
    nav.pc-sidebar .navbar-content .simplebar-content-wrapper {
        overflow-y: auto !important;
        overscroll-behavior-y: contain;
    }
    nav.pc-sidebar .navbar-content:not([data-simplebar]) { overflow-y: auto; }
    .pc-sidebar .menu-footer {
        position: relative;
        z-index: 1;
        display: flex;
        flex: none;
        align-items: center;
        gap: 10px;
        padding: 6px 12px calc(6px + env(safe-area-inset-bottom));
        border-top: 1px solid #ffffff24;
        color: #c3d4e8;
        font-size: 13px;
    }
    .pc-sidebar .menu-footer button {
        margin-inline-start: auto;
        display: grid;
        place-items: center;
        width: 44px;
        height: 44px;
        border: 0;
        border-radius: 9px;
        color: inherit;
        background: transparent;
    }
    .pc-sidebar .menu-footer button:is(:hover, :focus-visible) {
        color: #fff;
        background: #315990;
    }
    .pc-sidebar-menu-caption-search .pc-sidebar-caption-row { align-items: center; }
    #pc-navbar-menu-filter { font-size: 0.8125rem; }
    #pc-navbar li.pc-item.menu-filter-hide { display: none !important; }
    #pc-navbar li.pc-hasmenu.menu-search-force-open > ul.pc-submenu { display: block !important; }
    @media (min-width: 1025px) {
        nav.pc-sidebar.pc-sidebar-hide { width: 72px; }
        nav.pc-sidebar.pc-sidebar-hide ~ .pc-header { left: 72px; }
        nav.pc-sidebar.pc-sidebar-hide ~ :is(.pc-container, .pc-footer) { margin-left: 72px; }
        nav.pc-sidebar.pc-sidebar-hide .navbar-wrapper { width: 72px; }
        nav.pc-sidebar.pc-sidebar-hide .navbar-content { width: 72px; }
        nav.pc-sidebar.pc-sidebar-hide .m-header { width: 72px; padding: 0; justify-content: center; }
        .pc-sidebar-hide .m-header .b-brand { width: 40px; overflow: hidden; }
        .pc-sidebar-hide .m-header img.logo { display: block; width: 162px !important; max-width: none !important; transform: translateX(-16px); }
        .pc-sidebar-hide #pc-navbar { width: 72px; padding: 8px; }
        .pc-sidebar-hide #pc-navbar :is(.pc-caption, .pc-arrow, .pc-submenu, .pc-mtext, .badge) { display: none !important; }
        .pc-sidebar-hide #pc-navbar > li.pc-item { padding: 0; margin: 0; }
        .pc-sidebar-hide #pc-navbar > li > .pc-link {
            width: 56px;
            display: grid;
            place-items: center;
            height: 44px;
            padding: 0;
            margin: 2px 0;
            font-size: 0;
        }
        .pc-sidebar-hide #pc-navbar .pc-micon { margin: 0; font-size: 20px; }
        .pc-sidebar-hide .menu-footer { flex-direction: column; gap: 0; font-size: 0; }
        nav.pc-sidebar-hide .menu-footer button { margin: 0; }
        .pc-sidebar-hide #sidebar-fold svg { transform: scaleX(-1); }
    }
    .pc-container :is(a,button)[data-row-action] {
        align-self: center;
        justify-self: center;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        vertical-align: middle;
        width: 32px !important;
        min-width: 32px !important;
        height: 32px !important;
        min-height: 32px !important;
        padding: 0 !important;
        gap: 0 !important;
        font-size: 0 !important;
        color: var(--action-color) !important;
        border-radius: 10px !important;
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
    }
    [data-row-action="view"] { --action-color: #f59e0b; }
    .pc-container td:has([data-row-action]) .avtar.avtar-xs:not([data-row-action]) {
        vertical-align: middle;
        border-radius: 10px;
    }
    [data-row-action="document"] { --action-color: #102a49; }
    [data-row-action="manage"] { --action-color: #24598f; }
    [data-row-action="print"], [data-row-action="edit"] { --action-color: #00a98f; }
    [data-row-action="approve"] { --action-color: #15965a; }
    [data-row-action="delete"], [data-row-action="reject"] { --action-color: #f04438; }
    .pc-container [data-row-action] > span:not([data-feather]) { display: none !important; }
    .pc-container [data-row-action] :is(svg,i) {
        width: 18px !important;
        height: 18px !important;
        font-size: 18px !important;
        margin: 0 !important;
        pointer-events: none;
    }
    .pc-container [data-row-action]:is(:hover,:focus-visible) {
        outline: 1px solid currentColor;
        outline-offset: -2px;
    }
</style>
<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="{{ route('home') }}" class="b-brand text-primary d-block">
                <img src="{{ asset('upload/logo/landing_logo.png') }}" alt="" class="logo logo-lg" />
            </a>
        </div>
        <div class="navbar-content">
            <ul class="pc-navbar" id="pc-navbar">
                <li class="pc-item pc-caption pc-sidebar-menu-caption-search">
                    <div class="pc-sidebar-caption-row d-flex w-100 gap-2">
                        <label class="mb-0 flex-shrink-0">{{ __('Home') }}</label>
                        <div class="pc-sidebar-search flex-grow-1 position-relative" style="min-width:0">
                            <i class="ti ti-search position-absolute"
                                style="left:0.45rem;top:50%;transform:translateY(-50%);font-size:0.9rem;opacity:0.5;pointer-events:none;z-index:1"></i>
                            <input type="search" id="pc-navbar-menu-filter" class="form-control form-control-sm ps-4"
                                placeholder="{{ __('Search') }}" autocomplete="off"
                                aria-label="{{ __('Search') }}" />
                        </div>
                    </div>
                    <i class="ti ti-dashboard"></i>
                </li>
                <li class="pc-item {{ in_array($routeName, ['dashboard', 'home', '']) ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                        <span class="pc-mtext">{{ __('Dashboard') }}</span>
                    </a>
                </li>
                @if (\Auth::user()->type == 'super admin')
                    @if (Gate::check('manage user'))
                        <li class="pc-item {{ in_array($routeName, ['users.index', 'users.show']) ? 'active' : '' }}">
                            <a href="{{ route('users.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-user-plus"></i></span>
                                <span class="pc-mtext">{{ __('Customers') }}</span>
                            </a>
                        </li>
                    @endif
                @else
                    @php
                        $menuUser = \Auth::user();
                        $menuUserType = strtolower(trim((string) ($menuUser->type ?? '')));
                        $isPatrolOnlyMenu = ($menuUserType === 'patrol' || ($menuUser && ($menuUser->hasRole('Patrol') || $menuUser->hasRole('Test - Patrol'))))
                            && !in_array($menuUserType, ['super admin', 'owner', 'manager', 'operations'], true)
                            && !Gate::check('manage user')
                            && !Gate::check('manage op site survey');

                        $navPendingOpSurveys = 0;
                        $navPendingPatrolSurveys = 0;
                        $navPendingMkWorkspace = 0;
                        try {
                            $navParentId = (int) parentId();
                            if (Gate::check('manage op site survey') || in_array($menuUserType, ['super admin', 'owner'], true)) {
                                $navPendingOpSurveys = \App\Models\SiteSurveyInfo::where('parent_id', $navParentId)
                                    ->whereIn('status', ['requested', 'patrol_completed'])
                                    ->count();
                            }
                            if (Gate::check('manage patrol site survey')) {
                                $patrolQ = \App\Models\SiteSurveyInfo::where('parent_id', $navParentId)
                                    ->whereIn('status', ['patrol_assigned', 'in_progress', 'patrol_returned']);
                                if ($isPatrolOnlyMenu && $menuUser) {
                                    $patrolQ->where('patrol_user_id', (int) $menuUser->id);
                                }
                                $navPendingPatrolSurveys = $patrolQ->count();
                            }
                            if (Gate::check('manage marketing workspace') || in_array($menuUserType, ['super admin', 'owner'], true)) {
                                $isNavMkMgr = \App\Services\Marketing\MarketingWorkflowLogService::isMarketingManager($menuUser);
                                $isNavExec = \App\Services\Marketing\MarketingWorkflowLogService::isExecutive($menuUser);
                                if ($isNavExec) {
                                    $navPendingMkWorkspace = \App\Models\Quotation::where('parent_id', $navParentId)->where('approval_status', 'pending_executive')->count()
                                        + \App\Models\SecurityEmploymentContract::where('parent_id', $navParentId)->where('executive_approval_status', 'pending_executive')->count();
                                } elseif ($isNavMkMgr) {
                                    $navPendingMkWorkspace = \App\Models\Quotation::where('parent_id', $navParentId)->where('approval_status', 'pending_mk_manager')->count()
                                        + \App\Models\SecurityEmploymentContract::where('parent_id', $navParentId)->where('executive_approval_status', 'pending_mk_manager')->count();
                                } else {
                                    $navPendingMkWorkspace = \App\Models\SiteSurveyInfo::where('parent_id', $navParentId)->where('status', 'returned')->whereNull('quotation_id')->count()
                                        + \App\Models\Quotation::where('parent_id', $navParentId)->whereIn('approval_status', ['mk_manager_rejected', 'rejected'])->count()
                                        + \App\Models\SecurityEmploymentContract::where('parent_id', $navParentId)->whereIn('executive_approval_status', ['mk_manager_rejected', 'rejected'])->count();
                                }
                            }
                        } catch (\Throwable $e) {
                        }
                    @endphp
                    @if (Gate::check('manage user') || Gate::check('manage role') || Gate::check('manage logged history') || (!$isPatrolOnlyMenu && (Gate::check('manage patrol work') || Gate::check('show patrol work'))))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['users.index', 'logged.history', 'role.index', 'role.create', 'role.edit', 'patrol-user-history.index', 'patrol-user-history.show']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon">
                                    <i class="ti ti-users"></i>
                                </span>
                                <span class="pc-mtext">{{ __('Staff Management') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['users.index', 'logged.history', 'role.index', 'role.create', 'role.edit', 'patrol-user-history.index', 'patrol-user-history.show']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage user'))
                                    <li class="pc-item {{ in_array($routeName, ['users.index']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('users.index') }}">{{ __('Users') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage role'))
                                    <li
                                        class="pc-item  {{ in_array($routeName, ['role.index', 'role.create', 'role.edit']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('role.index') }}">{{ __('Roles') }} </a>
                                    </li>
                                @endif
                                @if (!$isPatrolOnlyMenu && (Gate::check('manage patrol work') || Gate::check('show patrol work') || Gate::check('manage user')))
                                    <li class="pc-item {{ in_array($routeName, ['patrol-user-history.index', 'patrol-user-history.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('patrol-user-history.index') }}">{{ __('Patrol user history') }}</a>
                                    </li>
                                @endif
                                @if ($pricing_feature_settings == 'off' || ($subscription && $subscription->enabled_logged_history == 1))
                                    @if (Gate::check('manage logged history'))
                                        <li class="pc-item  {{ in_array($routeName, ['logged.history']) ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('logged.history') }}">{{ __('Logged History') }}</a>
                                        </li>
                                    @endif
                                @endif
                            </ul>
                        </li>
                    @endif
                @endif
                @if (
                        Gate::check('manage guard') ||
                        Gate::check('manage contact') ||
                        Gate::check('manage note') ||
                        Gate::check('manage incident') ||
                        Gate::check('manage duty time') ||
                        Gate::check('manage day off') ||
                        Gate::check('manage leave') ||
                        Gate::check('manage scheduling') ||
                        Gate::check('manage client user assignment') ||
                        Gate::check('manage user payroll') ||
                        Gate::check('manage user time attendance') ||
                        Gate::check('manage expense') ||
                        Gate::check('manage complainant') ||
                        Gate::check('genarate payroll') ||
                        Gate::check('manage withdraw money') ||
                        Gate::check('manage contract') ||
                        Gate::check('manage invoice') ||
                        Gate::check('manage stock') ||
                        Gate::check('manage stock category') ||
                        Gate::check('manage warehouse') ||
                        Gate::check('manage stock movement') ||
                        Gate::check('manage purchase request') ||
                        Gate::check('manage purchase order') ||
                        Gate::check('manage goods receipt') ||
                        Gate::check('manage client') || Gate::check('manage contact') || Gate::check('manage note') ||
                        Gate::check('manage spot check') || Gate::check('show spot check') ||
                        Gate::check('manage patrol work') || Gate::check('show patrol work') ||
                        Gate::check('create patrol work') || Gate::check('edit patrol work') ||
                        Gate::check('manage performance assessment') ||
                        Gate::any(['show training', 'create training', 'edit training', 'delete training'])
                    )
                    <li class="pc-item pc-caption">
                        <label>{{ __('Business Management') }}</label>
                        <i class="ti ti-chart-arcs"></i>
                    </li>

                    @if (Gate::check('manage guard'))
                        <li
                            class="pc-item {{ in_array($routeName, ['guard.index', 'guard.create', 'guard.edit', 'guard.show']) ? 'active' : '' }}">
                            <a href="{{ route('guard.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-user-check"></i></span>
                                <span class="pc-mtext">{{ __('Guard') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage client'))
                        <li
                            class="pc-item {{ in_array($routeName, ['client.index', 'client.create', 'client.edit', 'client.show']) ? 'active' : '' }}">
                            <a href="{{ route('client.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-user-plus"></i></span>
                                <span class="pc-mtext">{{ __('Client') }}</span>
                            </a>
                        </li>
                        @if (Gate::check('manage parameter zone'))
                            <li
                                class="pc-item {{ in_array($routeName, ['parameter-zone.browse', 'parameter-zone.show']) ? 'active' : '' }}">
                                <a href="{{ route('parameter-zone.browse') }}" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-map-pin"></i></span>
                                    <span class="pc-mtext">{{ __('Zone detail overview') }}</span>
                                </a>
                            </li>
                        @endif
                        <li class="pc-item {{ $routeName === 'overview-map.index' ? 'active' : '' }}">
                            <a href="{{ route('overview-map.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-map-2"></i></span>
                                <span class="pc-mtext">{{ __('Client locations map overview') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage contract'))
                        @php
                            $contractMenuRoutes = ['contract.index', 'contract.client.index', 'contract.staff.index'];
                            $contractMenuOpen = in_array($routeName, $contractMenuRoutes, true);
                        @endphp
                        <li
                            class="pc-item pc-hasmenu {{ $contractMenuOpen ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-text"></i></span>
                                <span class="pc-mtext">{{ __('Contract') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ $contractMenuOpen ? 'block' : 'none' }}">
                                <li class="pc-item {{ $routeName === 'contract.index' ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('contract.index') }}">{{ __('ภาพรวมสัญญา') }}</a>
                                </li>
                                <li class="pc-item {{ $routeName === 'contract.client.index' ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('contract.client.index') }}">{{ __('สัญญาลูกค้า') }}</a>
                                </li>
                                <li class="pc-item {{ $routeName === 'contract.staff.index' ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('contract.staff.index') }}">{{ __('สัญญาเจ้าหน้าที่') }}</a>
                                </li>
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage incident'))
                        <li
                            class="pc-item {{ in_array($routeName, ['incident.index', 'incident.create', 'incident.edit', 'incident.show']) ? 'active' : '' }}">
                            <a href="{{ route('incident.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-shield"></i></span>
                                <span class="pc-mtext">{{ __('Incident') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage duty time'))
                        <li
                            class="pc-item {{ in_array($routeName, ['duty-time.index', 'duty-time.create', 'duty-time.edit', 'duty-time.show']) ? 'active' : '' }}">
                            <a href="{{ route('duty-time.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clock"></i></span>
                                <span class="pc-mtext">{{ __('Duty Times') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage day off'))
                        @php
                            $dayOffActive = isset($routeName) && str_starts_with((string) $routeName, 'day-off.');
                        @endphp
                        <li class="pc-item {{ $dayOffActive ? 'active' : '' }}">
                            <a href="{{ route('day-off.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-calendar-off"></i></span>
                                <span class="pc-mtext">{{ __('Days off') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage guard') || Gate::check('manage scheduling'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['today.scheduling', 'scheduling.index', 'scheduling.create', 'scheduling.edit', 'scheduling.show']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon">
                                    <i class="ti ti-shape-2"></i>
                                </span>
                                <span class="pc-mtext">{{ __('Scheduling') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['today.scheduling', 'scheduling.index', 'scheduling.create', 'scheduling.edit', 'scheduling.show']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage scheduling'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['scheduling.index', 'scheduling.create', 'scheduling.edit', 'scheduling.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('scheduling.index') }}">{{ __('All') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage guard'))
                                    <li class="pc-item {{ in_array($routeName, ['today.scheduling']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('today.scheduling') }}">
                                            {{ __('Today') }}
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage client user assignment') || Gate::check('manage user time attendance'))
                        @php
                            $clientUserAssignRoutes = [
                                'client-user-assignment.index',
                                'client-user-assignment.create',
                                'client-user-assignment.edit',
                                'client-user-assignment.show',
                                'assignment-attendance-tracking.index',
                            ];
                            $userTimeAttendanceRoutes = [
                                'user-time-attendance.index',
                                'user-time-attendance.create',
                                'user-time-attendance.edit',
                                'user-time-attendance.show',
                            ];
                            $userAssignmentSectionActive = in_array($routeName, array_merge($clientUserAssignRoutes, $userTimeAttendanceRoutes));
                        @endphp
                        <li class="pc-item pc-hasmenu {{ $userAssignmentSectionActive ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-users"></i></span>
                                <span class="pc-mtext">{{ __('User assignment') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu" style="display: {{ $userAssignmentSectionActive ? 'block' : 'none' }}">
                                @if (Gate::check('manage client user assignment'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['client-user-assignment.index', 'client-user-assignment.create', 'client-user-assignment.edit', 'client-user-assignment.show']) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('client-user-assignment.index') }}">{{ __('Assign client to user') }}</a>
                                    </li>
                                    <li class="pc-item {{ $routeName === 'assignment-attendance-tracking.index' ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('assignment-attendance-tracking.index') }}">{{ __('Assignment attendance tracking') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage user time attendance'))
                                    <li class="pc-item {{ in_array($routeName, $userTimeAttendanceRoutes) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('user-time-attendance.index') }}">{{ __('User time attendance') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage attendance') || Gate::check('show attendance missing checkin') || Gate::check('show attendance late absent report'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['attendance.index', 'attendance.create', 'attendance.edit', 'attendance.show', 'attendance.missing-checkin', 'attendance.late-absent-report']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-checkbox"></i></span>
                                <span class="pc-mtext">{{ __('Attendance') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['attendance.index', 'attendance.create', 'attendance.edit', 'attendance.show', 'attendance.missing-checkin', 'attendance.late-absent-report']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage attendance'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['attendance.index', 'attendance.create', 'attendance.edit', 'attendance.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('attendance.index') }}">{{ __('All') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('show attendance missing checkin'))
                                    <li class="pc-item {{ in_array($routeName, ['attendance.missing-checkin']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('attendance.missing-checkin') }}">
                                            {{ __('Missing Check-in') }}
                                        </a>
                                    </li>
                                @endif
                                @if (Gate::check('show attendance late absent report'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['attendance.late-absent-report']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('attendance.late-absent-report') }}">
                                            {{ __('Late / Absent Report') }}
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage spot check') || Gate::check('show spot check'))
                        <li class="pc-item {{ in_array($routeName, ['spot-check.index']) ? 'active' : '' }}">
                            <a href="{{ route('spot-check.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-point"></i></span>
                                <span class="pc-mtext">{{ __('Spot Check') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage patrol work') || Gate::check('show patrol work') || Gate::check('create patrol work') || Gate::check('edit patrol work'))
                        @php
                            $patrolWorkRoutes = [
                                'patrol-work.index',
                                'patrol-work.create',
                                'patrol-work.edit',
                                'patrol-work.show',
                                'patrol-work.day.show',
                                'patrol-work.assignments.index',
                                'patrol-work.assignments.create',
                                'patrol-work.assignments.edit',
                                'operations.v24.surveys.index',
                                'operations.v24.surveys.show',
                                'marketing.workflow.patrol.inbox',
                                'marketing.v24.patrol.survey',
                            ];
                            $patrolWorkMenuOpen = in_array($routeName, $patrolWorkRoutes, true);
                        @endphp
                        <li class="pc-item pc-hasmenu {{ $patrolWorkMenuOpen ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-route"></i></span>
                                <span class="pc-mtext">{{ __('Patrol work') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu" style="display: {{ $patrolWorkMenuOpen ? 'block' : 'none' }}">
                                @if (\Illuminate\Support\Facades\Route::has('operations.v24.surveys.index') && (Gate::check('manage op site survey') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ in_array($routeName, ['operations.v24.surveys.index', 'operations.v24.surveys.show'], true) ? 'active' : '' }}">
                                        <a class="pc-link d-flex justify-content-between align-items-center" href="{{ route('operations.v24.surveys.index') }}">
                                            <span>{{ __('คำขอสำรวจหน้างาน (OP)') }}</span>
                                            @if ($navPendingOpSurveys > 0)
                                                <span class="badge bg-danger rounded-pill ms-1">{{ $navPendingOpSurveys }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.workflow.patrol.inbox') && (Gate::check('manage patrol site survey') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ in_array($routeName, ['marketing.workflow.patrol.inbox', 'marketing.v24.patrol.survey'], true) ? 'active' : '' }}">
                                        <a class="pc-link d-flex justify-content-between align-items-center" href="{{ route('marketing.workflow.patrol.inbox') }}">
                                            <span>{{ __('งานสำรวจสายตรวจ') }}</span>
                                            @if ($navPendingPatrolSurveys > 0)
                                                <span class="badge bg-warning text-dark rounded-pill ms-1">{{ $navPendingPatrolSurveys }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif
                                @if (!$isPatrolOnlyMenu)
                                    <li
                                        class="pc-item {{ in_array($routeName, ['patrol-work.assignments.index', 'patrol-work.assignments.create', 'patrol-work.assignments.edit'], true) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('patrol-work.assignments.index') }}">{{ __('Patrol site assignments') }}</a>
                                    </li>
                                @endif
                                <li
                                    class="pc-item {{ in_array($routeName, ['patrol-work.index', 'patrol-work.create', 'patrol-work.edit', 'patrol-work.show', 'patrol-work.day.show'], true) ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('patrol-work.index') }}">{{ $isPatrolOnlyMenu ? __('ประวัติลงพื้นที่ของฉัน') : __('Patrol visits') }}</a>
                                </li>
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage check-in location') || Gate::check('check-in at location'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['check-in.index', 'check-in.records', 'check-in-location.index', 'check-in-location.create', 'check-in-location.edit']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-map-pin"></i></span>
                                <span class="pc-mtext">{{ __('Check-in (ร่วมแถว)') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['check-in.index', 'check-in.records', 'check-in-location.index', 'check-in-location.create', 'check-in-location.edit']) ? 'block' : 'none' }}">
                                <li class="pc-item {{ in_array($routeName, ['check-in.index']) ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('check-in.index') }}">{{ __('Check-in') }}</a>
                                </li>
                                @if (Gate::check('manage check-in location'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['check-in-location.index', 'check-in-location.create', 'check-in-location.edit']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('check-in-location.index') }}">{{ __('Locations') }}</a>
                                    </li>
                                    <li class="pc-item {{ in_array($routeName, ['check-in.records']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('check-in.records') }}">{{ __('Records') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage performance assessment'))
                        <li
                            class="pc-item {{ in_array($routeName, ['performance-assessment.index', 'performance-assessment.create', 'performance-assessment.edit', 'performance-assessment.show', 'performance-assessment.print']) ? 'active' : '' }}">
                            <a href="{{ route('performance-assessment.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clipboard-check"></i></span>
                                <span class="pc-mtext">{{ __('Performance Assessment (Menu)') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage leave'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['today.leave', 'leave.index', 'leave.create', 'leave.edit', 'leave.show']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-circle-off"></i></span>
                                <span class="pc-mtext">{{ __('Leave') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['today.leave', 'leave.index', 'leave.create', 'leave.edit', 'leave.show']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage leave'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['leave.index', 'leave.create', 'leave.edit', 'leave.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('leave.index') }}">{{ __('All') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage leave'))
                                    <li class="pc-item {{ in_array($routeName, ['today.leave']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('today.leave') }}">
                                            {{ __('Today') }}
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage expense'))
                        <li
                            class="pc-item {{ in_array($routeName, ['expense.index', 'expense.create', 'expense.edit', 'expense.show']) ? 'active' : '' }}">
                            <a href="{{ route('expense.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file"></i></span>
                                <span class="pc-text">{{ __('Expense') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage stock') || Gate::check('manage stock category') || Gate::check('manage warehouse') || Gate::check('manage stock movement') || Gate::check('manage purchase request') || Gate::check('manage purchase order') || Gate::check('manage goods receipt') || Gate::check('manage vendor selection') || Gate::check('count stock') || Gate::check('verify stock count') || Gate::check('manage unit asset register'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['stock.index', 'stock.create', 'stock.edit', 'stock.show', 'stock-category.index', 'stock-category.create', 'stock-category.edit', 'warehouse.index', 'warehouse.create', 'warehouse.edit', 'stock-movement.index', 'stock-movement.create', 'stock-movement.show', 'stock-movement.edit', 'purchase-request.index', 'purchase-request.create', 'purchase-request.edit', 'purchase-request.show', 'purchase-order.index', 'purchase-order.create', 'purchase-order.edit', 'purchase-order.show', 'goods-receipt.index', 'goods-receipt.create', 'goods-receipt.create-from-po', 'goods-receipt.edit', 'goods-receipt.show', 'vendor.index', 'vendor.create', 'vendor.edit', 'vendor.show', 'stock-reports.aging', 'stock-requisition.new-site-check', 'uniform-return.index', 'uniform-return.create', 'uniform-return.show', 'stock-count.index', 'stock-count.create', 'stock-count.count-form', 'stock-count.show', 'unit-asset-register.site-report', 'unit-asset-register.transfer-form', 'stock.barcodes.print', 'stock.scan']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-package"></i></span>
                                <span class="pc-mtext">{{ __('ระบบคลัง') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['stock.index', 'stock.create', 'stock.edit', 'stock.show', 'stock-category.index', 'stock-category.create', 'stock-category.edit', 'warehouse.index', 'warehouse.create', 'warehouse.edit', 'stock-movement.index', 'stock-movement.create', 'stock-movement.show', 'stock-movement.edit', 'purchase-request.index', 'purchase-request.create', 'purchase-request.edit', 'purchase-request.show', 'purchase-order.index', 'purchase-order.create', 'purchase-order.edit', 'purchase-order.show', 'goods-receipt.index', 'goods-receipt.create', 'goods-receipt.create-from-po', 'goods-receipt.edit', 'goods-receipt.show', 'vendor.index', 'vendor.create', 'vendor.edit', 'vendor.show', 'stock-reports.aging', 'stock-requisition.new-site-check', 'uniform-return.index', 'uniform-return.create', 'uniform-return.show', 'stock-count.index', 'stock-count.create', 'stock-count.count-form', 'stock-count.show', 'unit-asset-register.site-report', 'unit-asset-register.transfer-form', 'stock.barcodes.print', 'stock.scan']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage warehouse'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['warehouse.index', 'warehouse.create', 'warehouse.edit']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('warehouse.index') }}">{{ __('ข้อมูลคลัง') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock category'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['stock-category.index', 'stock-category.create', 'stock-category.edit']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('stock-category.index') }}">{{ __('หมวดหมู่') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['stock.index', 'stock.create', 'stock.edit', 'stock.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('stock.index') }}">{{ __('ข้อมูลอุปกรณ์') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage purchase request'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['purchase-request.index', 'purchase-request.create', 'purchase-request.edit', 'purchase-request.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('purchase-request.index') }}">{{ __('ใบขอสั่งซื้อ') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage purchase order'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['purchase-order.index', 'purchase-order.create', 'purchase-order.edit', 'purchase-order.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('purchase-order.index') }}">{{ __('ใบสั่งซื้อ') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage goods receipt'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['goods-receipt.index', 'goods-receipt.create', 'goods-receipt.create-from-po', 'goods-receipt.edit', 'goods-receipt.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('goods-receipt.index') }}">{{ __('ใบรับของ') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock movement'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['stock-movement.index', 'stock-movement.create', 'stock-movement.show', 'stock-movement.edit']) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('stock-movement.index') }}">{{ __('การเคลื่อนไหวสินค้า') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage vendor selection') || Gate::check('manage purchase order'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['vendor.index', 'vendor.create', 'vendor.edit', 'vendor.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('vendor.index') }}">{{ __('ข้อมูลผู้ขาย') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock'))
                                    <li
                                        class="pc-item {{ $routeName === 'stock-reports.aging' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('stock-reports.aging') }}">{{ __('รายงานอายุสต็อกและสินค้าค้างนาน') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock requisition') || Gate::check('manage stock'))
                                    <li
                                        class="pc-item {{ $routeName === 'stock-requisition.new-site-check' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('stock-requisition.new-site-check') }}">{{ __('ตรวจสต็อกเปิดหน่วยงานใหม่') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['uniform-return.index', 'uniform-return.create', 'uniform-return.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('uniform-return.index') }}">{{ __('รับคืนชุดมือสอง') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock') || Gate::check('count stock') || Gate::check('verify stock count'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['stock-count.index', 'stock-count.create', 'stock-count.count-form', 'stock-count.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('stock-count.index') }}">{{ __('ตรวจนับสินค้า') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage unit asset register'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['unit-asset-register.site-report', 'unit-asset-register.transfer-form']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('unit-asset-register.site-report') }}">{{ __('รายงานทรัพย์สินประจำหน้างาน') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock'))
                                    <li
                                        class="pc-item {{ $routeName === 'stock.barcodes.print' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('stock.barcodes.print') }}">{{ __('พิมพ์สติ๊กเกอร์ QR') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage stock') || Gate::check('create stock movement'))
                                    <li
                                        class="pc-item {{ $routeName === 'stock.scan' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('stock.scan') }}">{{ __('สแกน QR / Barcode') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage complainant'))
                        <li
                            class="pc-item {{ in_array($routeName, ['complainant.index', 'complainant.show']) ? 'active' : '' }}">
                            <a href="{{ route('complainant.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-git-compare"></i></span>
                                <span class="pc-text">{{ __('Complainant') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage payroll') || Gate::check('manage user payroll') || Gate::check('manage user time attendance'))
                        @php
                            $payrollAccountingRoutes = [
                                'payroll.index',
                                'payroll.show',
                                'payroll.edit',
                                'payroll.create',
                                'payroll-monthly-summary.index',
                                'payroll-monthly-summary.show',
                                'user-payroll.index',
                                'user-payroll.show',
                                'user-payroll.edit',
                            ];
                            $payrollAccountingActive = in_array($routeName, $payrollAccountingRoutes, true);
                        @endphp
                        <li class="pc-item pc-hasmenu {{ $payrollAccountingActive ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-receipt-2"></i></span>
                                <span class="pc-mtext">{{ __('Payroll accounting') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu" style="display: {{ $payrollAccountingActive ? 'block' : 'none' }}">
                                @if (Gate::check('manage payroll'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['payroll.index', 'payroll.show', 'payroll.edit', 'payroll.create'], true) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('payroll.index') }}">{{ __('Guard payroll accounting') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage user payroll') || Gate::check('manage user time attendance'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['user-payroll.index', 'user-payroll.show', 'user-payroll.edit'], true) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('user-payroll.index') }}">{{ __('User payroll accounting') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage payroll') || Gate::check('manage user payroll'))
                                    <li
                                        class="pc-item {{ in_array($routeName, ['payroll-monthly-summary.index', 'payroll-monthly-summary.show'], true) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('payroll-monthly-summary.index') }}">{{ __('payroll.monthly_summary.title') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage withdraw money'))
                        <li
                            class="pc-item {{ in_array($routeName, ['withdraw-money.index', 'withdraw-money.create', 'withdraw-money.show']) ? 'active' : '' }}">
                            <a href="{{ route('withdraw-money.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-cash"></i></span>
                                <span class="pc-text">{{ __('เบิกเงิน') }}</span>
                            </a>
                        </li>
                    @endif
                    <!-- @if (Gate::check('manage invoice'))
                            <li
                                class="pc-item {{ in_array($routeName, ['invoice.index','invoice.show','invoice.create','invoice.edit']) ? 'active' : '' }}">
                                <a href="{{ route('invoice.index') }}" class="pc-link">
                                    <span class="pc-micon"><i class="ti ti-receipt-2"></i></span>
                                    <span class="pc-text">{{ __('Invoice') }}</span>
                                </a>
                            </li>
                        @endif -->
                    @if (Gate::check('manage contact'))
                        <li class="pc-item {{ in_array($routeName, ['contact.index']) ? 'active' : '' }}">
                            <a href="{{ route('contact.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-phone-call"></i></span>
                                <span class="pc-mtext">{{ __('Contact Diary') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (Gate::check('manage note'))
                        <li class="pc-item {{ in_array($routeName, ['note.index']) ? 'active' : '' }} ">
                            <a href="{{ route('note.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-notebook"></i></span>
                                <span class="pc-mtext">{{ __('Notice Board') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::any(['show training', 'create training', 'edit training', 'delete training']))
                        <li class="pc-item {{ str_starts_with($routeName ?? '', 'training.') ? 'active' : '' }}">
                            <a href="{{ route('training.courses.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-school"></i></span>
                                <span class="pc-mtext">{{ __('Training') }}</span>
                            </a>
                        </li>
                    @endif
                @endif


                @if (
                        Gate::check('manage job description') ||
                        Gate::check('manage list of event participants') ||
                        Gate::check('manage list of internal auditors') ||
                        Gate::check('manage internal audit schedule') ||
                        Gate::check('manage basic customer information') ||
                        Gate::check('manage corrective action request document') ||
                        Gate::check('manage corrective action request log') ||
                        Gate::check('manage document registration') ||
                        Gate::check('manage register of purpose') ||
                        Gate::check('manage unit asset register') ||
                        Gate::check('manage permanent employee register') ||
                        Gate::check('manage knowledge register') ||
                        Gate::check('manage calibration history') ||
                        Gate::check('manage resignation form') ||
                        Gate::check('manage referral form') ||
                        Gate::check('manage external training request') ||
                        Gate::check('manage central vehicle request') ||
                        Gate::check('manage vendor selection') ||
                        Gate::check('manage vendor evaluation record') ||
                        Gate::check('manage quotation') ||
                        Gate::check('manage employee contract') ||
                        Gate::check('manage security employment contract') ||
                        Gate::check('manage employment confirmation') ||
                        Gate::check('manage asset handover') ||
                        Gate::check('manage audit checklist') ||
                        Gate::check('manage audit checklist question') ||
                        Gate::check('manage objective report') ||
                        Gate::check('manage document request') ||
                        Gate::check('manage asset inspection') ||
                        Gate::check('manage stock requisition') ||
                        Gate::check('manage purchase request') ||
                        Gate::check('manage purchase order') ||
                        Gate::check('manage job application') ||
                        Gate::check('manage employer meeting report') ||
                        Gate::check('manage guard inspection report') ||
                        Gate::check('manage safect stock report') ||
                        Gate::check('manage patrol operation plan') ||
                        Gate::check('manage patrol operation record') ||
                        Gate::check('manage asset incident report') ||
                        Gate::check('manage daily incident report') ||
                        Gate::check('create daily incident report') ||
                        Gate::check('manage third party record') ||
                        Gate::check('create third party record') ||
                        Gate::check('manage measure risk level') ||
                        Gate::check('create measure risk level') ||
                        Gate::check('manage pnd3') ||
                        Gate::check('manage payroll documents') ||
                        Gate::check('manage invoice-new') ||
                        Gate::check('manage document settings') ||
                        Gate::check('manage employee working summary') ||
                        Gate::check('manage accept the debt') || Gate::check('manage reserve money') ||
                        Gate::check('manage abnormal incident report') ||
                        Gate::check('manage personnel request') ||
                        Gate::check('manage website quote request') ||
                        Gate::check('manage satisfaction assessment') ||
                        Gate::check('create satisfaction assessment') ||
                        Gate::check('edit satisfaction assessment') ||
                        Gate::check('delete satisfaction assessment') ||
                        Gate::check('manage risk assessment register') ||
                        Gate::check('manage employee performance form') ||
                        Gate::check('manage personnel development plan') ||
                        Gate::check('manage customer satisfaction form') ||
                        Gate::check('manage site survey info') ||
                        Gate::check('manage personnel verification') ||
                        Gate::check('manage disciplinary action') ||
                        Gate::check('manage feedback record') ||
                        Gate::check('manage management plan document') ||
                        Gate::check('manage internal audit plan')
                    )
                    <li class="pc-item pc-caption">
                        <label>{{ __('เอกสาร') }}</label>
                        <i class="ti ti-file-text"></i>
                    </li>
                    @if (Gate::check('manage document settings'))
                        <li class="pc-item {{ in_array($routeName ?? '', ['document-settings.index', 'document-settings.layout.edit'], true) ? 'active' : '' }}">
                            <a href="{{ route('document-settings.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-settings"></i></span>
                                <span class="pc-mtext">{{ __('document_settings.menu_title') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage employee working summary'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['summary-of-working.report', 'summary-of-working.report-export-excel'], true) ? 'active' : '' }}">
                            <a href="{{ route('summary-of-working.report') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-table-export"></i></span>
                                <span class="pc-mtext">{{ __('employee_working_summary.menu_title') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage document registration'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['document-registration.index', 'document-registration.create', 'document-registration.edit', 'document-registration.show', 'document-registration.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('document-registration.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-list-check"></i></span>
                                <span class="pc-mtext">{{ __('Document registration') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage risk assessment register'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['risk-assessment-register.index', 'risk-assessment-register.create', 'risk-assessment-register.edit', 'risk-assessment-register.show', 'risk-assessment-register.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('risk-assessment-register.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-alert-triangle"></i></span>
                                <span class="pc-mtext">{{ __('risk assessment register menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage employee performance form'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['employee-performance-form.index', 'employee-performance-form.create', 'employee-performance-form.edit', 'employee-performance-form.show', 'employee-performance-form.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('employee-performance-form.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clipboard-list"></i></span>
                                <span class="pc-mtext">{{ __('employee performance form menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage personnel development plan'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['personnel-development-plan.index', 'personnel-development-plan.create', 'personnel-development-plan.edit', 'personnel-development-plan.show', 'personnel-development-plan.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('personnel-development-plan.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-school"></i></span>
                                <span class="pc-mtext">{{ __('personnel development plan menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage customer satisfaction form'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['customer-satisfaction-form.index', 'customer-satisfaction-form.create', 'customer-satisfaction-form.edit', 'customer-satisfaction-form.show', 'customer-satisfaction-form.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('customer-satisfaction-form.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clipboard-check"></i></span>
                                <span class="pc-mtext">{{ __('customer satisfaction form menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage site survey info'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['site-survey-info.index', 'site-survey-info.create', 'site-survey-info.edit', 'site-survey-info.show', 'site-survey-info.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('site-survey-info.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-map-2"></i></span>
                                <span class="pc-mtext">{{ __('site survey info menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage personnel verification'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['personnel-verification.index', 'personnel-verification.create', 'personnel-verification.edit', 'personnel-verification.show', 'personnel-verification.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('personnel-verification.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-certificate"></i></span>
                                <span class="pc-mtext">{{ __('personnel verification menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage disciplinary action'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['disciplinary-action.index', 'disciplinary-action.create', 'disciplinary-action.edit', 'disciplinary-action.show', 'disciplinary-action.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('disciplinary-action.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-alert"></i></span>
                                <span class="pc-mtext">{{ __('disciplinary action menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage feedback record'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['feedback-record.index', 'feedback-record.create', 'feedback-record.edit', 'feedback-record.show', 'feedback-record.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('feedback-record.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-message-dots"></i></span>
                                <span class="pc-mtext">{{ __('feedback record menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage management plan document'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['management-plan.index', 'management-plan.create', 'management-plan.edit', 'management-plan.show', 'management-plan.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('management-plan.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-chart-arrows-vertical"></i></span>
                                <span class="pc-mtext">{{ __('management plan document menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage register of purpose'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['register-of-purpose.index', 'register-of-purpose.create', 'register-of-purpose.edit', 'register-of-purpose.show', 'register-of-purpose.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('register-of-purpose.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-chart-bar"></i></span>
                                <span class="pc-mtext">{{ __('register of purpose title') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage list of event participants'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['list-of-event-participants.index', 'list-of-event-participants.create', 'list-of-event-participants.edit', 'list-of-event-participants.show', 'list-of-event-participants.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('list-of-event-participants.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-user-check"></i></span>
                                <span class="pc-mtext">{{ __('event participant list menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage list of internal auditors'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['list-of-internal-auditors.index', 'list-of-internal-auditors.create', 'list-of-internal-auditors.edit', 'list-of-internal-auditors.show', 'list-of-internal-auditors.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('list-of-internal-auditors.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clipboard-check"></i></span>
                                <span class="pc-mtext">{{ __('internal auditor list menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage internal audit schedule'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['internal-audit-schedule.index', 'internal-audit-schedule.create', 'internal-audit-schedule.edit', 'internal-audit-schedule.show', 'internal-audit-schedule.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('internal-audit-schedule.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-calendar-event"></i></span>
                                <span class="pc-mtext">{{ __('internal audit schedule menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage internal audit plan'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['internal-audit-plan.index', 'internal-audit-plan.create', 'internal-audit-plan.edit', 'internal-audit-plan.show', 'internal-audit-plan.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('internal-audit-plan.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-table"></i></span>
                                <span class="pc-mtext">{{ __('internal audit plan menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage basic customer information'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['customer-information.index', 'customer-information.create', 'customer-information.edit', 'customer-information.show', 'customer-information.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('customer-information.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-id"></i></span>
                                <span class="pc-mtext">{{ __('basic customer information menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage corrective action request document'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['corrective-action-request.index', 'corrective-action-request.create', 'corrective-action-request.edit', 'corrective-action-request.show', 'corrective-action-request.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('corrective-action-request.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-text"></i></span>
                                <span class="pc-mtext">{{ __('car request document menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage corrective action request log'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['register-of-application-forms.index', 'register-of-application-forms.create', 'register-of-application-forms.edit', 'register-of-application-forms.show', 'register-of-application-forms.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('register-of-application-forms.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-check"></i></span>
                                <span class="pc-mtext">{{ __('car corrective request log menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage unit asset register'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['unit-asset-register.index', 'unit-asset-register.create', 'unit-asset-register.edit', 'unit-asset-register.show', 'unit-asset-register.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('unit-asset-register.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-notebook"></i></span>
                                <span class="pc-mtext">{{ __('unit asset register menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage permanent employee register'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['register-of-employee.index', 'register-of-employee.create', 'register-of-employee.edit', 'register-of-employee.show', 'register-of-employee.print', 'register-of-employee.print.export-excel', 'register-of-employee.export-excel', 'register-of-employee.prefill'], true) ? 'active' : '' }}">
                            <a href="{{ route('register-of-employee.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-users"></i></span>
                                <span class="pc-mtext">{{ __('permanent employee register menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage knowledge register'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['register-of-knowledge.index', 'register-of-knowledge.create', 'register-of-knowledge.edit', 'register-of-knowledge.show', 'register-of-knowledge.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('register-of-knowledge.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-book"></i></span>
                                <span class="pc-mtext">{{ __('knowledge register menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage abnormal incident report'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['abnormal-incident.index', 'abnormal-incident.create', 'abnormal-incident.edit', 'abnormal-incident.show', 'abnormal-incident.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('abnormal-incident.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-alert-triangle"></i></span>
                                <span class="pc-mtext">{{ __('abnormal incident report menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage personnel request'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['personnel-request.index', 'personnel-request.create', 'personnel-request.edit', 'personnel-request.show', 'personnel-request.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('personnel-request.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-users"></i></span>
                                <span class="pc-mtext">{{ __('personnel request menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage calibration history'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['calibration-history.index', 'calibration-history.create', 'calibration-history.edit', 'calibration-history.show', 'calibration-history.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('calibration-history.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clipboard-list"></i></span>
                                <span class="pc-mtext">{{ __('Calibration history record') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage job description'))
                        <li
                            class="pc-item {{ in_array($routeName, ['job-description.index', 'job-description.create', 'job-description.edit', 'job-description.show', 'job-description.print']) ? 'active' : '' }}">
                            <a href="{{ route('job-description.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-text"></i></span>
                                <span class="pc-mtext">{{ __('ใบกำหนดหน้าที่งาน') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage resignation form'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['resignation-form.index', 'resignation-form.create', 'resignation-form.edit', 'resignation-form.edit-wage-slip', 'resignation-form.show', 'resignation-form.print', 'resignation-form.print-wage-slip'], true) ? 'active' : '' }}">
                            <a href="{{ route('resignation-form.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-export"></i></span>
                                <span class="pc-mtext">{{ __('ใบลาออก') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage referral form'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['referral-form.index', 'referral-form.create', 'referral-form.edit', 'referral-form.show', 'referral-form.print-letter', 'referral-form.print-permission-request', 'referral-form.print-roster'], true) ? 'active' : '' }}">
                            <a href="{{ route('referral-form.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-transfer-out"></i></span>
                                <span class="pc-mtext">{{ __('ใบส่งตัวพนักงาน') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage external training request'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['external-training-request.index', 'external-training-request.create', 'external-training-request.edit', 'external-training-request.show', 'external-training-request.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('external-training-request.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-certificate"></i></span>
                                <span class="pc-mtext">{{ __('ขออนุมัติอบรมภายนอก') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage central vehicle request'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['central-vehicle-request.index', 'central-vehicle-request.create', 'central-vehicle-request.edit', 'central-vehicle-request.show', 'central-vehicle-request.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('central-vehicle-request.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-car"></i></span>
                                <span class="pc-mtext">{{ __('cvr_document_menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage vendor selection'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['vendor-selection.index', 'vendor-selection.create', 'vendor-selection.edit', 'vendor-selection.show', 'vendor-selection.print', 'vendor-selection.report-avl'], true) ? 'active' : '' }}">
                            <a href="{{ route('vendor-selection.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-truck"></i></span>
                                <span class="pc-mtext">{{ __('vendor_selection_menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage vendor evaluation record'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['vendor-evaluation-record.index', 'vendor-evaluation-record.create', 'vendor-evaluation-record.edit', 'vendor-evaluation-record.show', 'vendor-evaluation-record.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('vendor-evaluation-record.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-report-analytics"></i></span>
                                <span class="pc-mtext">{{ __('vendor_eval_menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage quotation'))
                        <li
                            class="pc-item {{ in_array($routeName, ['quotation.index', 'quotation.create', 'quotation.edit', 'quotation.show']) ? 'active' : '' }}">
                            <a href="{{ route('quotation.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-invoice"></i></span>
                                <span class="pc-mtext">{{ __('ใบเสนอราคา') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage employee contract'))
                        <li
                            class="pc-item {{ in_array($routeName, ['contract-user.index', 'contract-user.create', 'contract-user.edit', 'contract-user.show']) ? 'active' : '' }}">
                            <a href="{{ route('contract-user.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-text"></i></span>
                                <span class="pc-mtext">{{ __('สัญญาจ้างพนักงาน') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage security employment contract'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['security-employment-contract.index', 'security-employment-contract.create', 'security-employment-contract.edit', 'security-employment-contract.show', 'security-employment-contract.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('security-employment-contract.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-shield-lock"></i></span>
                                <span class="pc-mtext">{{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage employment confirmation'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['employment-confirmation.index', 'employment-confirmation.create', 'employment-confirmation.edit', 'employment-confirmation.show', 'employment-confirmation.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('employment-confirmation.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-certificate"></i></span>
                                <span class="pc-mtext">{{ __('หนังสือยืนยันการว่าจ้าง') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage asset handover'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['asset-handover.index', 'asset-handover.create', 'asset-handover.edit', 'asset-handover.show', 'asset-handover.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('asset-handover.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-exchange"></i></span>
                                <span class="pc-mtext">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage audit checklist') || Gate::check('manage audit checklist question'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', [
                                'audit-checklist.index', 'audit-checklist.create', 'audit-checklist.edit', 'audit-checklist.show', 'audit-checklist.print',
                                'audit-checklist-question.index', 'audit-checklist-question.create', 'audit-checklist-question.edit',
                            ], true) ? 'active' : '' }}">
                            <a href="{{ Gate::check('manage audit checklist') ? route('audit-checklist.index') : route('audit-checklist-question.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-list-check"></i></span>
                                <span class="pc-mtext">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage objective report'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', [
                                'objective-report.index', 'objective-report.create', 'objective-report.edit', 'objective-report.show', 'objective-report.print',
                            ], true) ? 'active' : '' }}">
                            <a href="{{ route('objective-report.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-chart-bar"></i></span>
                                <span class="pc-mtext">{{ __('obj_report menu_title') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage document request'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', [
                                'document-request.index', 'document-request.create', 'document-request.edit', 'document-request.show', 'document-request.print',
                            ], true) ? 'active' : '' }}">
                            <a href="{{ route('document-request.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-text"></i></span>
                                <span class="pc-mtext">{{ __('dar_menu_title') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage asset inspection'))
                        <li
                            class="pc-item {{ in_array($routeName, ['asset-inspection.index', 'asset-inspection.create', 'asset-inspection.edit', 'asset-inspection.show']) ? 'active' : '' }}">
                            <a href="{{ route('asset-inspection.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clipboard-check"></i></span>
                                <span class="pc-mtext">{{ __('ใบตรวจอุปกรณ์') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage stock requisition'))
                        <li
                            class="pc-item {{ in_array($routeName, ['stock-requisition.index', 'stock-requisition.create', 'stock-requisition.edit', 'stock-requisition.show']) ? 'active' : '' }}">
                            <a href="{{ route('stock-requisition.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-package"></i></span>
                                <span class="pc-mtext">{{ __('ใบเบิกพัสดุ') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage job application'))
                        <li
                            class="pc-item {{ in_array($routeName, ['job-application.index', 'job-application.show', 'job-application.create', 'job-application.edit']) ? 'active' : '' }}">
                            <a href="{{ route('job-application.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-briefcase"></i></span>
                                <span class="pc-mtext">{{ __('Job Application') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage employer meeting report'))
                        <li
                            class="pc-item {{ in_array($routeName, ['employer-meeting-report.index', 'employer-meeting-report.create', 'employer-meeting-report.edit', 'employer-meeting-report.show', 'employer-meeting-report.print']) ? 'active' : '' }}">
                            <a href="{{ route('employer-meeting-report.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-users"></i></span>
                                <span class="pc-mtext">{{ __('รายงานการพบผู้ว่าจ้าง') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage guard inspection report'))
                        <li
                            class="pc-item {{ in_array($routeName, ['guard-inspection-report.index', 'guard-inspection-report.create', 'guard-inspection-report.edit', 'guard-inspection-report.show', 'guard-inspection-report.print']) ? 'active' : '' }}">
                            <a href="{{ route('guard-inspection-report.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clipboard-list"></i></span>
                                <span class="pc-mtext">{{ __('ใบรายงานการตรวจ') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage safect stock report'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['safect-stock.index', 'safect-stock.create', 'safect-stock.edit', 'safect-stock.show', 'safect-stock.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('safect-stock.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-shirt"></i></span>
                                <span class="pc-mtext">{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage patrol operation plan'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['patrol-operation-plan.index', 'patrol-operation-plan.create', 'patrol-operation-plan.edit', 'patrol-operation-plan.show', 'patrol-operation-plan.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('patrol-operation-plan.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-layout-grid"></i></span>
                                <span class="pc-mtext">{{ __('patrol operation plan menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage patrol operation record'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['patrol-operation-record.index', 'patrol-operation-record.create', 'patrol-operation-record.edit', 'patrol-operation-record.show', 'patrol-operation-record.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('patrol-operation-record.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-checkbox"></i></span>
                                <span class="pc-mtext">{{ __('patrol operation record menu') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage asset incident report'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['asset-incident-report.index', 'asset-incident-report.create', 'asset-incident-report.edit', 'asset-incident-report.show', 'asset-incident-report.print'], true) ? 'active' : '' }}">
                            <a href="{{ route('asset-incident-report.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-alert-triangle"></i></span>
                                <span class="pc-mtext">{{ __('รายงานแจ้งเหตุทรัพย์สิน') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage daily incident report') || Gate::check('create daily incident report'))
                        <li
                            class="pc-item {{ in_array($routeName, ['daily-incident-report.index', 'daily-incident-report.create', 'daily-incident-report.edit', 'daily-incident-report.show', 'daily-incident-report.print']) ? 'active' : '' }}">
                            <a href="{{ route('daily-incident-report.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-report"></i></span>
                                <span class="pc-mtext">{{ __('รายงานเหตุการณ์') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage third party record') || Gate::check('create third party record'))
                        <li
                            class="pc-item {{ in_array($routeName, ['third-party-record.index', 'third-party-record.create', 'third-party-record.edit', 'third-party-record.show', 'third-party-record.print', 'third-party-record.print-blank']) ? 'active' : '' }}">
                            <a href="{{ route('third-party-record.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-users"></i></span>
                                <span class="pc-mtext">{{ __('บันทึกบุคคลภายนอก') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage measure risk level') || Gate::check('create measure risk level'))
                        <li
                            class="pc-item {{ in_array($routeName, ['measure-risk-leve.index', 'measure-risk-leve.create', 'measure-risk-leve.edit', 'measure-risk-leve.show', 'measure-risk-leve.print', 'measure-risk-leve.print-blank']) ? 'active' : '' }}">
                            <a href="{{ route('measure-risk-leve.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-chart-arcs"></i></span>
                                <span class="pc-mtext">{{ __('วัดระดับความเสี่ยง') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage satisfaction assessment') || Gate::check('create satisfaction assessment') || Gate::check('edit satisfaction assessment') || Gate::check('delete satisfaction assessment'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['satisfaction-assessment.index', 'satisfaction-assessment.create', 'satisfaction-assessment.edit', 'satisfaction-assessment.show']) ? 'active' : '' }}">
                            <a href="{{ route('satisfaction-assessment.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-mood-smile"></i></span>
                                <span class="pc-mtext">{{ __('Satisfaction Assessment') }}</span>
                            </a>
                        </li>
                    @endif
                    @php
                        $marketingMenuRoutes = [
                            'marketing.dashboard',
                            'marketing.pipeline.index',
                            'marketing.handoff.index',
                            'marketing.v24.workspace',
                            'marketing.v24.survey.create',
                            'marketing.v24.survey.show',
                            'marketing.v24.patrol.survey',
                            'marketing.v24.quotation.create',
                            'marketing.v24.quotation.show',
                            'marketing.v24.contract.show',
                            'marketing.v24.contract.work.billing',
                            'marketing.reports.contract-billing',
                            'marketing.reports.expiring-contracts',
                            'marketing.wage-rates.index', 'marketing.wage-rates.create', 'marketing.wage-rates.edit',
                            'marketing.addendums.index', 'marketing.addendums.create', 'marketing.addendums.show',
                            'invoice-new.batch-create',
                            'website-quote-request.index', 'website-quote-request.create', 'website-quote-request.show', 'website-quote-request.edit',
                            'site-survey-info.index', 'site-survey-info.create', 'site-survey-info.edit', 'site-survey-info.show', 'site-survey-info.print',
                            'quotation.index', 'quotation.create', 'quotation.edit', 'quotation.show',
                            'security-employment-contract.index', 'security-employment-contract.create', 'security-employment-contract.edit', 'security-employment-contract.show', 'security-employment-contract.print',
                            'personnel-request.index', 'personnel-request.create', 'personnel-request.edit', 'personnel-request.show', 'personnel-request.print',
                            'marketing.handover.index',
                            'marketing.templates.index', 'marketing.templates.create', 'marketing.templates.edit', 'marketing.templates.show',
                        ];
                        $isMarketingMenuActive = in_array($routeName ?? '', $marketingMenuRoutes, true);
                        $canShowMarketingMenu = !$isPatrolOnlyMenu && (
                            Gate::check('manage marketing dashboard')
                            || Gate::check('manage marketing workspace')
                            || Gate::check('manage new site handoff')
                            || Gate::check('manage role handover')
                            || Gate::check('manage minimum wage rate')
                            || Gate::check('manage lead pipeline')
                            || Gate::check('view billing status')
                            || Gate::check('export marketing report')
                            || Gate::check('manage website quote request')
                            || Gate::check('manage site survey info')
                            || Gate::check('manage quotation')
                            || Gate::check('manage security employment contract')
                            || Gate::check('manage personnel request')
                            || Gate::check('manage document template')
                            || Gate::check('manage contract template')
                            || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)
                        );
                    @endphp
                    @if ($canShowMarketingMenu)
                        <li class="pc-item pc-hasmenu {{ $isMarketingMenuActive ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-speakerphone"></i></span>
                                <span class="pc-mtext">{{ __('ระบบการตลาด') }}</span>
                                @if ($navPendingMkWorkspace > 0)
                                    <span class="badge bg-danger rounded-pill me-2">{{ $navPendingMkWorkspace }}</span>
                                @endif
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu" style="display: {{ $isMarketingMenuActive ? 'block' : 'none' }}">
                                @if (\Illuminate\Support\Facades\Route::has('marketing.v24.workspace') && (Gate::check('manage marketing workspace') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ str_starts_with($routeName ?? '', 'marketing.v24.') ? 'active' : '' }}">
                                        <a class="pc-link d-flex justify-content-between align-items-center fw-semibold" href="{{ route('marketing.v24.workspace') }}">
                                            <span>{{ __('พื้นที่งานระหว่างแผนก') }}</span>
                                            @if ($navPendingMkWorkspace > 0)
                                                <span class="badge bg-danger rounded-pill ms-1">{{ $navPendingMkWorkspace }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.dashboard') && (Gate::check('manage marketing dashboard') || Gate::check('view billing status') || Gate::check('manage quotation') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ ($routeName ?? '') === 'marketing.dashboard' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.dashboard') }}">{{ __('Marketing Daily Dashboard') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.pipeline.index') && (Gate::check('manage lead pipeline') || Gate::check('manage marketing dashboard') || Gate::check('manage website quote request') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ ($routeName ?? '') === 'marketing.pipeline.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.pipeline.index') }}">{{ __('Lead Pipeline') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.handoff.index') && (Gate::check('manage new site handoff') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ ($routeName ?? '') === 'marketing.handoff.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.handoff.index') }}">{{ __('New-Site Handoff') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage website quote request'))
                                    <li class="pc-item {{ in_array($routeName ?? '', ['website-quote-request.index', 'website-quote-request.create', 'website-quote-request.show', 'website-quote-request.edit'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('website-quote-request.index') }}">{{ __('ลูกค้าขอใบเสนอราคา') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage site survey info'))
                                    <li class="pc-item {{ in_array($routeName ?? '', ['site-survey-info.index', 'site-survey-info.create', 'site-survey-info.edit', 'site-survey-info.show', 'site-survey-info.print'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('site-survey-info.index') }}">{{ __('site survey info menu') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage quotation'))
                                    <li class="pc-item {{ in_array($routeName ?? '', ['quotation.index', 'quotation.create', 'quotation.edit', 'quotation.show'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('quotation.index') }}">{{ __('ใบเสนอราคา') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage security employment contract'))
                                    <li class="pc-item {{ in_array($routeName ?? '', ['security-employment-contract.index', 'security-employment-contract.create', 'security-employment-contract.edit', 'security-employment-contract.show', 'security-employment-contract.print'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('security-employment-contract.index') }}">{{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage personnel request'))
                                    <li class="pc-item {{ in_array($routeName ?? '', ['personnel-request.index', 'personnel-request.create', 'personnel-request.edit', 'personnel-request.show', 'personnel-request.print'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('personnel-request.index') }}">{{ __('personnel request menu') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.reports.contract-billing') && (Gate::check('export marketing report') || Gate::check('view billing status') || Gate::check('manage marketing dashboard') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ ($routeName ?? '') === 'marketing.reports.contract-billing' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.reports.contract-billing') }}">{{ __('Contract vs Billing Report') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.reports.expiring-contracts') && (Gate::check('export marketing report') || Gate::check('view billing status') || Gate::check('manage marketing dashboard') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ ($routeName ?? '') === 'marketing.reports.expiring-contracts' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.reports.expiring-contracts') }}">{{ __('Expiring Contracts Report') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.handover.index') && (Gate::check('manage role handover') || Gate::check('manage marketing dashboard') || Gate::check('manage quotation') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ ($routeName ?? '') === 'marketing.handover.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.handover.index') }}">{{ __('Role Handover') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.templates.index') && (Gate::check('manage document template') || Gate::check('manage contract template')))
                                    <li class="pc-item {{ in_array($routeName ?? '', ['marketing.templates.index', 'marketing.templates.create', 'marketing.templates.edit', 'marketing.templates.show'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.templates.index') }}">{{ __('Document Templates') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.wage-rates.index') && (Gate::check('manage minimum wage rate') || Gate::check('manage quotation') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ in_array($routeName ?? '', ['marketing.wage-rates.index', 'marketing.wage-rates.create', 'marketing.wage-rates.edit'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.wage-rates.index') }}">{{ __('Minimum Wage Rates') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('marketing.addendums.index') && (Gate::check('manage contract addendum') || Gate::check('manage security employment contract') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ in_array($routeName ?? '', ['marketing.addendums.index', 'marketing.addendums.create', 'marketing.addendums.show'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('marketing.addendums.index') }}">{{ __('Contract Addendums') }}</a>
                                    </li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('invoice-new.batch-create') && (Gate::check('create invoice-new') || Gate::check('manage invoice-new') || in_array(\Auth::user()->type ?? '', ['super admin', 'owner'], true)))
                                    <li class="pc-item {{ ($routeName ?? '') === 'invoice-new.batch-create' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('invoice-new.batch-create') }}">{{ __('Batch Invoice Creation') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Gate::check('manage pnd3') || Gate::check('manage payroll documents') || Gate::check('manage payroll') || Gate::check('manage invoice-new') || Gate::check('report invoice-new') || Gate::check('profit loss report') || Gate::check('manage receipt') || Gate::check('manage credit note tax invoice') || Gate::check('manage accept the debt') || Gate::check('manage reserve money') || Gate::check('manage purchase tax report'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array(($routeName ?? ''), ['pnd3.index', 'social-security.index', 'payroll-report.documents', 'payroll-transfer.index', 'invoice-new.index', 'invoice-new.create', 'invoice-new.edit', 'invoice-new.show', 'receipt.index', 'receipt.create', 'receipt.edit', 'receipt.show', 'credit-note-tax-invoice.index', 'credit-note-tax-invoice.create', 'credit-note-tax-invoice.edit', 'credit-note-tax-invoice.show', 'credit-note-tax-invoice.print', 'receipt-report.index', 'profit-loss.index', 'profit-loss.export-excel', 'profit-loss.print', 'accept-the-debt.index', 'accept-the-debt.create', 'accept-the-debt.edit', 'accept-the-debt.show', 'reserve-money.index', 'reserve-money.create-general', 'reserve-money.create-fuel', 'reserve-money.show', 'reserve-money.edit', 'purchase-tax.index', 'purchase-tax.create', 'purchase-tax.edit', 'purchase-tax.show', 'purchase-tax.print', 'purchase-tax.import-from-goods-receipts']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-calculator"></i></span>
                                <span class="pc-mtext">{{ __('บัญชี') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array(($routeName ?? ''), ['pnd3.index', 'social-security.index', 'payroll-report.documents', 'payroll-transfer.index', 'invoice-new.index', 'invoice-new.create', 'invoice-new.edit', 'invoice-new.show', 'receipt.index', 'receipt.create', 'receipt.edit', 'receipt.show', 'credit-note-tax-invoice.index', 'credit-note-tax-invoice.create', 'credit-note-tax-invoice.edit', 'credit-note-tax-invoice.show', 'credit-note-tax-invoice.print', 'receipt-report.index', 'profit-loss.index', 'profit-loss.export-excel', 'profit-loss.print', 'accept-the-debt.index', 'accept-the-debt.create', 'accept-the-debt.edit', 'accept-the-debt.show', 'reserve-money.index', 'reserve-money.create-general', 'reserve-money.create-fuel', 'reserve-money.show', 'reserve-money.edit', 'purchase-tax.index', 'purchase-tax.create', 'purchase-tax.edit', 'purchase-tax.show', 'purchase-tax.print', 'purchase-tax.import-from-goods-receipts']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage invoice-new'))
                                    <li
                                        class="pc-item {{ in_array($routeName ?? '', ['invoice-new.index', 'invoice-new.create', 'invoice-new.edit', 'invoice-new.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('invoice-new.index') }}">{{ __('วางบิล / แจ้งหนี้') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage receipt'))
                                    <li
                                        class="pc-item {{ in_array($routeName ?? '', ['receipt.index', 'receipt.create', 'receipt.edit', 'receipt.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('receipt.index') }}">{{ __('ใบเสร็จ/กำกับภาษี') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('profit loss report'))
                                    <li class="pc-item {{ in_array(($routeName ?? ''), ['profit-loss.index', 'profit-loss.export-excel', 'profit-loss.print'], true) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('profit-loss.index') }}">{{ __('profit_loss.page_title') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage purchase tax report'))
                                    <li
                                        class="pc-item {{ in_array(($routeName ?? ''), ['purchase-tax.index', 'purchase-tax.create', 'purchase-tax.edit', 'purchase-tax.show', 'purchase-tax.print', 'purchase-tax.import-from-goods-receipts'], true) ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('purchase-tax.index') }}">{{ __('purchase_tax menu_title') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage credit note tax invoice'))
                                    <li
                                        class="pc-item {{ in_array($routeName ?? '', ['credit-note-tax-invoice.index', 'credit-note-tax-invoice.create', 'credit-note-tax-invoice.edit', 'credit-note-tax-invoice.show', 'credit-note-tax-invoice.print'], true) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('credit-note-tax-invoice.index') }}">{{ __('Credit note / Tax invoice') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('report invoice-new'))
                                    <li class="pc-item {{ ($routeName ?? '') === 'receipt-report.index' ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('receipt-report.index') }}">{{ __('รายงานการวางบิล') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage pnd3'))
                                    <li class="pc-item {{ ($routeName ?? '') === 'pnd3.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('pnd3.index') }}">{{ __('ภงด.3') }}</a>
                                    </li>
                                    <li class="pc-item {{ ($routeName ?? '') === 'social-security.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('social-security.index') }}">{{ __('ประกันสังคม') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage payroll documents'))
                                    <li class="pc-item {{ ($routeName ?? '') === 'payroll-report.documents' ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('payroll-report.documents') }}">{{ __('เอกสาร Payroll') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage accept the debt'))
                                    <li
                                        class="pc-item {{ in_array($routeName ?? '', ['accept-the-debt.index', 'accept-the-debt.create', 'accept-the-debt.edit', 'accept-the-debt.show']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('accept-the-debt.index') }}">{{ __('รับสภาพหนี้') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage reserve money'))
                                    <li class="pc-item {{ ($routeName ?? '') === 'reserve-money.index' ? 'active' : '' }}">
                                        <a class="pc-link"
                                            href="{{ route('reserve-money.index') }}">{{ __('เบิกเงินสำรองจ่าย') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                @endif

                @if (Gate::check('manage notification') || Gate::check('manage guard type') || Gate::check('manage duty type') || Gate::check('manage parameter zone') || Gate::check('manage contract template') || Gate::check('show contract template') || Gate::check('manage general settings page') || Gate::check('manage assessment form') || Gate::check('manage satisfaction assessment form') || \Auth::user()->type == 'super admin')
                    <li class="pc-item pc-caption">
                        <label>{{ __('System Configuration') }}</label>
                        <i class="ti ti-chart-arcs"></i>
                    </li>
                    @if (Gate::check('manage general settings page'))
                        <li class="pc-item {{ in_array($routeName, ['general-settings.index']) ? 'active' : '' }}">
                            <a href="{{ route('general-settings.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-settings"></i></span>
                                <span class="pc-mtext">{{ __('General Settings') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage guard type'))
                        <li class="pc-item {{ in_array($routeName, ['guard-type.index']) ? 'active' : '' }}">
                            <a href="{{ route('guard-type.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-layout-rows"></i></span>
                                <span class="pc-mtext">{{ __('Guard Type') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage duty type'))
                        <li class="pc-item {{ in_array($routeName, ['duty-type.index']) ? 'active' : '' }}">
                            <a href="{{ route('duty-type.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-device-watch"></i></span>
                                <span class="pc-mtext">{{ __('Duty Time Type') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage parameter zone'))
                        <li
                            class="pc-item {{ in_array($routeName, ['parameter-zone.index', 'parameter-zone.create', 'parameter-zone.edit']) ? 'active' : '' }}">
                            <a href="{{ route('parameter-zone.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-map-2"></i></span>
                                <span class="pc-mtext">{{ __('Define Zone') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage contract template') || Gate::check('show contract template'))
                        <li
                            class="pc-item {{ in_array($routeName, ['contract-settings.index', 'contract-settings.create', 'contract-settings.edit', 'contract-settings.show']) ? 'active' : '' }}">
                            <a href="{{ route('contract-settings.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-file-text"></i></span>
                                <span class="pc-mtext">{{ __('Contract Clause Settings') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage assessment form'))
                        <li
                            class="pc-item {{ in_array($routeName, ['assessment-form.index', 'assessment-form.create', 'assessment-form.edit', 'assessment-form.show']) ? 'active' : '' }}">
                            <a href="{{ route('assessment-form.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-clipboard-list"></i></span>
                                <span class="pc-mtext">{{ __('Assessment Form') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage satisfaction assessment form'))
                        <li
                            class="pc-item {{ in_array($routeName ?? '', ['satisfaction-assessment-settings.index', 'satisfaction-assessment-settings.create', 'satisfaction-assessment-settings.edit', 'satisfaction-assessment-settings.show']) ? 'active' : '' }}">
                            <a href="{{ route('satisfaction-assessment-settings.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-mood-smile"></i></span>
                                <span class="pc-mtext">{{ __('Satisfaction Assessment Settings') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (\Auth::user()->type == 'super admin')
                        <li class="pc-item {{ in_array($routeName, ['logged.history', 'logged.history.show']) ? 'active' : '' }}">
                            <a href="{{ route('logged.history') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-history"></i></span>
                                <span class="pc-mtext">{{ __('Usage History') }}</span>
                            </a>
                        </li>
                    @endif
                    @if (Gate::check('manage notification'))
                        <li class="pc-item {{ in_array($routeName, ['notification.index']) ? 'active' : '' }} ">
                            <a href="{{ route('notification.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-bell"></i></span>
                                <span class="pc-mtext">{{ __('Email Notification') }}</span>
                            </a>
                        </li>
                    @endif
                @endif


                @if (
                        Gate::check('manage pricing packages') ||
                        Gate::check('manage pricing transation') ||
                        Gate::check('manage account settings') ||
                        Gate::check('manage password settings') ||
                        Gate::check('manage general settings') ||
                        Gate::check('manage email settings') ||
                        Gate::check('manage payment settings') ||
                        Gate::check('manage company settings') ||
                        Gate::check('manage seo settings') ||
                        Gate::check('manage google recaptcha settings')
                    )
                    <li class="pc-item pc-caption">
                        <label>{{ __('System Settings') }}</label>
                        <i class="ti ti-chart-arcs"></i>
                    </li>

                    @if (Gate::check('manage FAQ') || Gate::check('manage Page'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['homepage.index', 'FAQ.index', 'pages.index', 'footerSetting', 'authPage.index']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon">
                                    <i class="ti ti-layout-rows"></i>
                                </span>
                                <span class="pc-mtext">{{ __('CMS') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['homepage.index', 'FAQ.index', 'pages.index', 'footerSetting', 'authPage.index']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage home page'))
                                    <li class="pc-item {{ in_array($routeName, ['homepage.index']) ? 'active' : '' }} ">
                                        <a href="{{ route('homepage.index') }}" class="pc-link">{{ __('Home Page') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage Page'))
                                    <li class="pc-item {{ in_array($routeName, ['pages.index']) ? 'active' : '' }} ">
                                        <a href="{{ route('pages.index') }}" class="pc-link">{{ __('Custom Page') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage FAQ'))
                                    <li class="pc-item {{ in_array($routeName, ['FAQ.index']) ? 'active' : '' }} ">
                                        <a href="{{ route('FAQ.index') }}" class="pc-link">{{ __('FAQ') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage footer'))
                                    <li class="pc-item {{ in_array($routeName, ['footerSetting']) ? 'active' : '' }} ">
                                        <a href="{{ route('footerSetting') }}" class="pc-link">{{ __('Footer') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage auth page'))
                                    <li class="pc-item {{ in_array($routeName, ['authPage.index']) ? 'active' : '' }} ">
                                        <a href="{{ route('authPage.index') }}" class="pc-link">{{ __('Auth Page') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (Auth::user()->type == 'super admin' || $pricing_feature_settings == 'on')
                        @if (Gate::check('manage pricing packages') || Gate::check('manage pricing transation'))
                            <li
                                class="pc-item pc-hasmenu {{ in_array($routeName, ['subscriptions.index', 'subscriptions.show', 'subscription.transaction']) ? 'pc-trigger active' : '' }}">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon">
                                        <i class="ti ti-package"></i>
                                    </span>
                                    <span class="pc-mtext">{{ __('Pricing') }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu"
                                    style="display: {{ in_array($routeName, ['subscriptions.index', 'subscriptions.show', 'subscription.transaction']) ? 'block' : 'none' }}">
                                    @if (Gate::check('manage pricing packages'))
                                        <li
                                            class="pc-item {{ in_array($routeName, ['subscriptions.index', 'subscriptions.show']) ? 'active' : '' }}">
                                            <a class="pc-link" href="{{ route('subscriptions.index') }}">{{ __('Packages') }}</a>
                                        </li>
                                    @endif
                                    @if (Gate::check('manage pricing transation'))
                                        <li class="pc-item {{ in_array($routeName, ['subscription.transaction']) ? 'active' : '' }}">
                                            <a class="pc-link"
                                                href="{{ route('subscription.transaction') }}">{{ __('Transactions') }}</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                    @endif
                    @if (Gate::check('manage coupon') || Gate::check('manage coupon history'))
                        <li
                            class="pc-item pc-hasmenu {{ in_array($routeName, ['coupons.index', 'coupons.history']) ? 'pc-trigger active' : '' }}">
                            <a href="#!" class="pc-link">
                                <span class="pc-micon">
                                    <i class="ti ti-shopping-cart-discount"></i>
                                </span>
                                <span class="pc-mtext">{{ __('Coupons') }}</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu"
                                style="display: {{ in_array($routeName, ['coupons.index', 'coupons.history']) ? 'block' : 'none' }}">
                                @if (Gate::check('manage coupon'))
                                    <li class="pc-item {{ in_array($routeName, ['coupons.index']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('coupons.index') }}">{{ __('All Coupon') }}</a>
                                    </li>
                                @endif
                                @if (Gate::check('manage coupon history'))
                                    <li class="pc-item {{ in_array($routeName, ['coupons.history']) ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('coupons.history') }}">{{ __('Coupon History') }}</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    @if (
                            Gate::check('manage account settings') ||
                            Gate::check('manage password settings') ||
                            Gate::check('manage general settings') ||
                            Gate::check('manage email settings') ||
                            Gate::check('manage payment settings') ||
                            Gate::check('manage company settings') ||
                            Gate::check('manage seo settings') ||
                            Gate::check('manage google recaptcha settings')
                        )
                        <li class="pc-item {{ in_array($routeName, ['setting.index']) ? 'active' : '' }} ">
                            <a href="{{ route('setting.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-settings"></i></span>
                                <span class="pc-mtext">{{ __('Settings') }}</span>
                            </a>
                        </li>
                    @endif

                @endif
            </ul>
            <div class="w-100 text-center">
                <div class="badge theme-version badge rounded-pill bg-light text-dark f-12"></div>
            </div>
        </div>
        <div class="menu-footer">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
                <path d="M12 2 3 6v5q0 7 9 11 9-4 9-11V6Z M8 12l3 3 5-6"/>
            </svg>
            Anupol Security
            <button type="button" id="sidebar-fold" aria-label="พับเมนูด้านข้าง" title="พับเมนูด้านข้าง">
                <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round">
                    <rect x="2" y="3" width="20" height="18" rx="2"/>
                    <path d="M9 3v18m7-12-3 3 3 3"/>
                </svg>
            </button>
        </div>
    </div>
</nav>
<script>
(function () {
    // Preserve the original links, permission checks, confirmation handlers and accessible names.
    function styleTableActions(root) {
        var selector = '.pc-container :is(td :is(a,button), button.catalog-remove, button.leave-type-remove):not([data-row-action],.dropdown-item,.dropdown-toggle,.d-none,[hidden])';
        var controls = Array.from(root.querySelectorAll(selector));
        if (root.matches(selector)) controls.push(root);
        controls.forEach(function (el) {
            if (!el.matches('.btn,.avtar,[role="button"],button') && !el.querySelector('i,svg')) return;
            var text = el.textContent.trim();
            var type = /^(ดู|เปิดดู|เปิดดูรายละเอียด|เปิดรายละเอียด|แสดง|รายละเอียด|ดูข้อมูล|ดูรายละเอียด|view|open|view details?|show|details?)$/i.test(text) ? 'view'
                : /^(แก้ไข|แก้ไขข้อมูล|edit)$/i.test(text) ? 'edit'
                : /^(ลบ|delete)$/i.test(text) ? 'delete' : '';
            // The warehouse receipt review link opens a detail page. Leave workflow buttons alone.
            if (text === 'ตรวจสอบ' && el.matches('a.btn[href*="/goods-receipt/"]')) type = 'view';
            if (/^(อนุมัติ|อนุมัติขั้นนี้|approve)$/i.test(text)) type = 'approve';
            if (/^(ไม่อนุมัติ|ปฏิเสธ|reject)$/i.test(text)) type = 'reject';
            if (/^(เปิดจัดการ|manage)$/i.test(text)) type = 'manage';
            if (/^(พิมพ์|print)$/i.test(text)) type = 'print';
            if (/^(เอกสาร|document)$/i.test(text)) type = 'document';
            if (text && !type) return;
            var icon = el.querySelector(':scope > :is(i,svg,[data-feather])');
            if (!type && icon) {
                if (icon.matches('[data-feather="file"],[data-feather="file-text"],.feather-file,.feather-file-text,.ti-file,.ti-file-text')) type = 'document';
                if (icon.matches('[data-feather="printer"],.feather-printer,.ti-printer,.fa-print,.ph-printer')) type = 'print';
                if (icon.matches('[data-feather="eye"],.feather-eye,.ti-eye,.fa-eye,.ph-eye')) type = 'view';
                if (icon.matches('[data-feather="edit"],.feather-edit,.ti-edit,.ti-pencil,.ph-pencil-simple,.fa-edit')) type = 'edit';
                if (icon.matches('[data-feather^="trash"],.feather-trash-2,.feather-trash,.ti-trash,.ph-trash,.fa-trash')) type = 'delete';
            }
            var actionHint = [el.title, el.getAttribute('data-bs-original-title'), el.getAttribute('aria-label'), el.className, el.value].join(' ');
            if (!text && icon) {
                if (/approve|อนุมัติ/i.test(actionHint) && icon.matches('.ti-check,.feather-check,.feather-check-circle,[data-feather="check"],[data-feather="check-circle"]')) type = 'approve';
                if (/reject|ปฏิเสธ|ไม่อนุมัติ/i.test(actionHint) && icon.matches('.ti-x,.feather-x,.feather-x-circle,.feather-user-x,[data-feather="x"],[data-feather="x-circle"],[data-feather="user-x"]')) type = 'reject';
            }
            if (!type) return;
            var names = {document: 'เอกสาร', manage: 'เปิดจัดการ', print: 'พิมพ์', view: 'ดู', edit: 'แก้ไข', delete: 'ลบ', approve: 'อนุมัติ', reject: 'ปฏิเสธ'};
            var glyph = {document: 'file', manage: 'arrow-up-right', print: 'printer', view: 'eye', edit: 'edit', delete: 'trash-2', approve: 'check', reject: 'x'}[type];
            if (type === 'approve' || type === 'reject' || type === 'document') {
                var mark = document.createElement('i');
                mark.className = 'ti ti-' + glyph;
                mark.setAttribute('aria-hidden', 'true');
                if (icon) icon.replaceWith(mark);
                else el.prepend(mark);
                icon = mark;
            }
            if (!icon && !(window.feather && window.feather.icons && window.feather.icons[glyph])) return;
            if (!icon) el.insertAdjacentHTML('afterbegin', window.feather.icons[glyph].toSvg({'aria-hidden': 'true'}));
            var label = el.getAttribute('aria-label') || text || el.title || el.getAttribute('data-bs-original-title') || names[type];
            el.setAttribute('aria-label', label);
            if (!el.title && !el.hasAttribute('data-bs-toggle')) el.title = label;
            el.dataset.rowAction = type;
        });
    }
    document.addEventListener('DOMContentLoaded', function () {
        var content = document.querySelector('.pc-container');
        if (!content) return;
        @if (request()->routeIs('quotation.index'))
        // Keep the original document link and delete form when exposing quotation actions.
        content.querySelectorAll('td .dropdown-menu:has(.ti-eye, .ti-edit, .ti-trash)').forEach(function (menu) {
            var trigger = menu.previousElementSibling;
            if (!trigger || trigger.dataset.bsToggle !== 'dropdown') return;
            trigger.remove();
            menu.className = 'd-inline-flex align-items-center gap-1';
            menu.querySelectorAll('a.dropdown-item').forEach(function (link) {
                link.classList.replace('dropdown-item', 'avtar');
                link.classList.add('avtar-xs');
                if (link.querySelector('.ti-file-text')) {
                    link.title = link.textContent.trim();
                    link.setAttribute('aria-label', link.title);
                    link.replaceChildren(link.querySelector('i'));
                    link.firstChild.classList.remove('me-2');
                }
            });
        });
        @endif
        styleTableActions(content);
        new MutationObserver(function (records) {
            records.forEach(function (record) {
                record.addedNodes.forEach(function (node) {
                    if (node.nodeType === 1 && (node.closest('table') || node.matches('.catalog-remove,.leave-type-remove') || node.querySelector('table,.catalog-remove,.leave-type-remove'))) styleTableActions(node);
                });
            });
        }).observe(content, {childList: true, subtree: true});
    });
    var foldButton = document.getElementById('sidebar-fold');
    var panel = foldButton.closest('.pc-sidebar');
    var desktop = window.matchMedia('(min-width: 1025px)');
    var foldLabel = foldButton.title;
    function syncFoldButton() {
        var compact = desktop.matches && panel.classList.contains('pc-sidebar-hide');
        foldButton.title = compact ? 'ขยายเมนูด้านข้าง' : foldLabel;
        foldButton.setAttribute('aria-label', foldButton.title);
        foldButton.setAttribute('aria-expanded', String(!compact));
    }
    new MutationObserver(syncFoldButton).observe(panel, { attributes: true, attributeFilter: ['class'] });
    desktop.addEventListener('change', syncFoldButton);
    syncFoldButton();
    panel.querySelectorAll('#pc-navbar > li > .pc-link').forEach(function (link) {
        var label = link.textContent.trim();
        if (!link.title) link.title = label;
        if (!link.hasAttribute('aria-label')) link.setAttribute('aria-label', label);
        if (link.parentElement.classList.contains('pc-hasmenu')) {
            link.addEventListener('click', function (event) {
                if (!desktop.matches || !panel.classList.contains('pc-sidebar-hide')) return;
                panel.classList.remove('pc-sidebar-hide');
                if (link.parentElement.classList.contains('pc-trigger')) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            }, true);
        }
    });
    foldButton.addEventListener('click', function () {
        var mobile = window.matchMedia('(max-width: 1024px)').matches;
        var toggle = document.getElementById(mobile ? 'mobile-collapse' : 'sidebar-hide');
        var sidebar = this.closest('.pc-sidebar');
        if (mobile) {
            var overlay = sidebar.querySelector('.pc-menu-overlay');
            if (overlay) overlay.click();
            else sidebar.classList.remove('mob-sidebar-active');
        } else {
            sidebar.classList.toggle('pc-sidebar-hide');
            return;
        }
        if (toggle) toggle.focus({ preventScroll: true });
    });
    var nav = document.getElementById('pc-navbar');
    var input = document.getElementById('pc-navbar-menu-filter');
    if (!nav || !input) {
        return;
    }

    function clearFilterState() {
        nav.querySelectorAll('.menu-search-match').forEach(function (el) {
            el.classList.remove('menu-search-match');
        });
        nav.querySelectorAll('.menu-filter-hide').forEach(function (el) {
            el.classList.remove('menu-filter-hide');
        });
        nav.querySelectorAll('.menu-search-force-open').forEach(function (el) {
            el.classList.remove('menu-search-force-open');
        });
    }

    function markAncestors(li) {
        var el = li;
        while (el && el.matches && el.matches('li.pc-item')) {
            el.classList.add('menu-search-match');
            var ul = el.parentElement;
            if (!ul || !ul.classList.contains('pc-submenu')) {
                break;
            }
            el = ul.closest('li.pc-item');
        }
    }

    function applyMenuFilter() {
        var q = (input.value || '').trim().toLowerCase();
        clearFilterState();
        if (!q) {
            return;
        }

        nav.querySelectorAll('a.pc-link[href]').forEach(function (a) {
            var href = a.getAttribute('href') || '';
            if (href === '' || href === '#!' || href === '#') {
                return;
            }
            var t = (a.textContent || '').trim().toLowerCase();
            if (t.indexOf(q) === -1) {
                return;
            }
            var li = a.closest('li.pc-item');
            if (li) {
                markAncestors(li);
            }
        });

        var top = [].slice.call(nav.children).filter(function (c) {
            return c.matches('li.pc-item');
        });

        top.forEach(function (li) {
            if (li.classList.contains('pc-sidebar-menu-caption-search')) {
                return;
            }
            if (li.classList.contains('pc-caption')) {
                var idx = top.indexOf(li) + 1;
                var any = false;
                while (idx < top.length && !top[idx].classList.contains('pc-caption')) {
                    var it = top[idx];
                    if (it.classList.contains('menu-search-match') || it.querySelector('li.menu-search-match')) {
                        any = true;
                        break;
                    }
                    idx++;
                }
                li.classList.toggle('menu-filter-hide', !any);
                return;
            }
            var show = li.classList.contains('menu-search-match') || li.querySelector('li.menu-search-match');
            li.classList.toggle('menu-filter-hide', !show);
        });

        nav.querySelectorAll('li.pc-hasmenu').forEach(function (li) {
            if (li.querySelector('li.menu-search-match')) {
                li.classList.add('menu-search-force-open');
            }
        });
    }

    input.addEventListener('input', applyMenuFilter);
    input.addEventListener('search', function () {
        if (!input.value) {
            applyMenuFilter();
        }
    });
})();

(function () {
    var STORAGE_KEY = 'anupol_pc_sidebar_scroll';

    function getSidebarScrollEl() {
        var nb = document.querySelector('.pc-sidebar .navbar-content');
        if (!nb) {
            return null;
        }
        var w = nb.querySelector('.simplebar-content-wrapper');
        if (w) {
            return w;
        }
        return nb;
    }

    function saveSidebarScroll() {
        var el = getSidebarScrollEl();
        if (!el) {
            return;
        }
        try {
            sessionStorage.setItem(STORAGE_KEY, String(el.scrollTop));
        } catch (e) {}
    }

    function restoreSidebarScroll() {
        var el = getSidebarScrollEl();
        if (!el) {
            return;
        }
        var raw;
        try {
            raw = sessionStorage.getItem(STORAGE_KEY);
        } catch (e) {
            return;
        }
        if (raw === null) {
            return;
        }
        var y = parseInt(raw, 10);
        if (isNaN(y) || y < 0) {
            return;
        }
        function apply() {
            el.scrollTop = y;
        }
        apply();
        requestAnimationFrame(function () {
            apply();
            setTimeout(apply, 0);
            setTimeout(apply, 50);
            setTimeout(apply, 150);
            setTimeout(apply, 400);
            setTimeout(apply, 600);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var side = document.querySelector('.pc-sidebar');
        if (!side) {
            return;
        }
        side.addEventListener('click', function (e) {
            var a = e.target.closest('a.pc-link');
            if (!a) {
                return;
            }
            var href = a.getAttribute('href') || '';
            if (href === '' || href === '#' || href.indexOf('#!') === 0) {
                return;
            }
            if (a.target === '_blank') {
                return;
            }
            if (e.defaultPrevented) {
                return;
            }
            if (typeof e.button === 'number' && e.button !== 0) {
                return;
            }
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                return;
            }
            saveSidebarScroll();
        }, true);
    });

    window.addEventListener('load', function () {
        restoreSidebarScroll();
        setTimeout(restoreSidebarScroll, 500);
    });

    window.addEventListener('pageshow', function (ev) {
        if (ev.persisted) {
            restoreSidebarScroll();
        }
    });
})();
</script>
