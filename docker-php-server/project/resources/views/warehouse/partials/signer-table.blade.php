{{-- ช่องลงนามแบบอ่านอย่างเดียว ข้อมูลมาจาก RequisitionSigners, PurchaseRequestSigners หรือ PurchaseOrderSigners --}}
<div class="table-responsive" id="{{ $tableId }}">
    <table class="table table-bordered text-center align-middle mb-3">
        <thead class="table-light">
            <tr>
                @foreach ($signers as $signer)
                    <th>{{ $signer['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                @foreach ($signers as $signer)
                    <td>
                        <div class="d-flex align-items-center justify-content-center" style="min-height: 56px;">
                            @if ($signer['src'])
                                <img src="{{ $signer['src'] }}" alt="{{ $signer['label'] }}" style="max-height: 56px; max-width: 100%;">
                            @elseif ($signer['text'])
                                <span class="fw-semibold">{{ $signer['text'] }}</span>
                            @endif
                        </div>
                        <div class="small">{{ $signer['name'] ?? '-' }}</div>
                        <div class="small text-muted">{{ $signer['at'] ? btDate($signer['at'], 'd/m/Y') : '-' }}</div>
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</div>
