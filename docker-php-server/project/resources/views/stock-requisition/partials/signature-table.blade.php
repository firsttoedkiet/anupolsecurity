<table class="sr-signature-table">
    <thead>
        <tr>
            @foreach ($signers as $signer)
                <th>{{ $signer['label'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        <tr>
            @foreach ($signers as $signer)
                <td class="sr-signature-cell">
                    @if (!empty($signer['src']))
                        <img src="{{ $signer['src'] }}" alt="{{ $signer['label'] }}" class="sr-signature-img">
                    @elseif (!empty($signer['text']))
                        {{ $signer['text'] }}
                    @endif
                </td>
            @endforeach
        </tr>
        <tr>
            @foreach ($signers as $signer)
                <td class="sr-name-cell">{{ $signer['name'] }}</td>
            @endforeach
        </tr>
        <tr>
            @foreach ($signers as $signer)
                <td class="sr-date-cell">{{ __('วันที่') }} {{ $signer['at'] ? btDate($signer['at']) : '....................' }}</td>
            @endforeach
        </tr>
    </tbody>
</table>
