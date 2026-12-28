{{-- TOR SYS-06: หัวคอลัมน์คลิกเรียงลำดับ server-side (คู่กับ applyListSearchSort) --}}
@php
    $curSort = (string) request('sort');
    $curDir = strtolower((string) request('dir')) === 'asc' ? 'asc' : 'desc';
    $nextDir = $curSort === $col ? ($curDir === 'asc' ? 'desc' : 'asc') : 'asc';
    $sortUrl = request()->fullUrlWithQuery(['sort' => $col, 'dir' => $nextDir]);
    $sortIcon = $curSort === $col ? ($curDir === 'asc' ? '▲' : '▼') : '⇅';
@endphp
<th @if (! empty($class)) class="{{ $class }}" @endif>
    <a href="{{ $sortUrl }}" class="text-decoration-none d-inline-flex align-items-center gap-1"
        title="{{ __('Sort') }}">
        {{ $label }}<span class="small opacity-50">{{ $sortIcon }}</span>
    </a>
</th>
