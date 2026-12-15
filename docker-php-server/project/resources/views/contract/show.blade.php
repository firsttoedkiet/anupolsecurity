<div class="card card-body">
    @if ($contract->attachmentList() !== [])
        <div class="mb-3">
            <strong>{{ __('Attachment') }}:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($contract->attachmentList() as $fn)
                    <li>
                        <a href="{{ Storage::url('upload/contract/' . $fn) }}" target="_blank">
                            <i data-feather="file"></i> {{ $fn }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    {!! $contract->contract !!}
</div>
