{{-- TOR SYS-06: ช่องค้นหา server-side (ค่า search ผูกกับ applyListSearchSort) --}}
<form method="GET" action="{{ $action }}" class="row g-2 align-items-end mb-3">
    <div class="col-12 col-md-6 col-lg-4">
        <label class="form-label small mb-1" for="list-search">{{ __('Search') }}</label>
        <input type="text" name="search" id="list-search" class="form-control form-control-sm"
            value="{{ request('search') }}" maxlength="120" autocomplete="off"
            placeholder="{{ $placeholder ?? '' }}">
    </div>
    @foreach ($keep ?? [] as $k => $v)
        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    <div class="col-auto d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary">{{ __('Search') }}</button>
        @if (request()->filled('search'))
            <a href="{{ $action }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
        @endif
    </div>
</form>
