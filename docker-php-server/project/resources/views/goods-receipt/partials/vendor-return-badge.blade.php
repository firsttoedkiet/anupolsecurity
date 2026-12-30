@php $returnStatus = $gr->vendor_return_status ?? 'none'; @endphp
@if ($returnStatus === 'none')
    -
@else
    <span class="badge bg-{{ ['pending_purchasing' => 'danger', 'sent_to_vendor' => 'warning text-dark', 'vendor_revised' => 'info text-dark', 'resolved' => 'success'][$returnStatus] ?? 'secondary' }}">{{ __(\App\Models\GoodsReceipt::$vendorReturnStatuses[$returnStatus] ?? $returnStatus) }}</span>
    @if ($gr->vendorWaitingDays() !== null)
        <div class="small {{ $gr->vendorResponseOverdue() ? 'text-danger' : 'text-muted' }}">
            {{ __('รอมาแล้ว :days วัน', ['days' => $gr->vendorWaitingDays()]) }}
            @if ($gr->vendor_response_due_at)
                · {{ $gr->vendorResponseOverdue() ? __('เกินวันนัด') : __('นัดรับ') }} {{ btDate($gr->vendor_response_due_at) }}
            @endif
        </div>
    @endif
@endif
