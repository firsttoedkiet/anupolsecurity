@php
    $activeDelegations = auth()->user()->activeRoleDelegations();
    $delegationContext = $activeDelegations->firstWhere('id', (int) session(\App\Http\Controllers\RoleDelegationController::CONTEXT_KEY));
@endphp
@if ($activeDelegations->isNotEmpty())
    <li class="dropdown pc-h-item">
        <a href="#" class="badge bg-warning text-dark text-decoration-none p-2 me-1 text-truncate d-inline-block" style="max-width: 260px;" data-bs-toggle="dropdown" role="button" aria-expanded="false"
           aria-label="{{ __('บทบาทชั่วคราวที่ใช้งานอยู่') }}">
            <i class="ti ti-user-check"></i>
            @if ($delegationContext)
                {{ __('แทน :name', ['name' => $delegationContext->delegator->name]) }} · {{ $delegationContext->role->name }}
            @else
                <span class="d-none d-md-inline">{{ auth()->user()->type }}</span> + {{ $activeDelegations->pluck('role.name')->implode(', ') }}
            @endif
        </a>
        <div class="dropdown-menu dropdown-menu-end p-3" style="width: 320px; max-width: 95vw;">
            <p class="small text-muted mb-2">{{ __('คุณใช้งานได้ทุกบทบาทด้านล่างพร้อมกัน เลือกเพื่อเปลี่ยนหน้าแรกและป้ายที่แสดง') }}</p>
            <form method="POST" action="{{ route('role-delegation.switch-context') }}">
                @csrf
                <button type="submit" name="delegation_id" value="" class="btn btn-sm w-100 text-start mb-2 {{ $delegationContext ? 'btn-outline-secondary' : 'btn-secondary' }}">
                    {{ __('บทบาทเดิม') }}: {{ auth()->user()->type }}
                </button>
                @foreach ($activeDelegations as $delegation)
                    <button type="submit" name="delegation_id" value="{{ $delegation->id }}" class="btn btn-sm w-100 text-start mb-2 text-wrap {{ $delegationContext?->id === $delegation->id ? 'btn-warning' : 'btn-outline-secondary' }}">
                        {{ $delegation->role->name }} — {{ __('แทน :name', ['name' => $delegation->delegator->name]) }}<br>
                        <small>{{ __('ถึง') }} {{ btDate($delegation->ends_at, 'd/m/Y H:i') }}</small>
                    </button>
                @endforeach
            </form>
            <a href="{{ route('role-delegation.index') }}" class="small">{{ __('ดูการมอบหมายทั้งหมด') }}</a>
        </div>
    </li>
@endif
