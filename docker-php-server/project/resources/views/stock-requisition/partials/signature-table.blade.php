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
                    @if ($src = $sigSrc($signer['path']))
                        <img src="{{ $src }}" alt="" class="sr-signature-img">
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
