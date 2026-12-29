@extends('layouts.app')
@section('page-title')
    {{ clientPrefix() . $client->clients->client_id }} {{ __('Detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('client.index') }}">{{ __('client') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#"> {{ clientPrefix() . $client->clients->client_id }} {{ __('Detail') }}</a>
        </li>
    </ul>
@endsection


@section('content')
    @php
        $contractStatusLabels = [
            'Pending' => __('รอดำเนินการ'),
            'Runing' => __('กำลังดำเนินการ'),
            'Running' => __('กำลังดำเนินการ'),
            'Completed' => __('สิ้นสุดสัญญา'),
        ];
        $clientNameTrimmed = trim((string) ($client->name ?? ''));
        $nameParts = preg_split('/\s+/u', $clientNameTrimmed, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($nameParts) >= 2) {
            $clientInitials = mb_strtoupper(
                mb_substr($nameParts[0], 0, 1, 'UTF-8') . mb_substr($nameParts[1], 0, 1, 'UTF-8'),
                'UTF-8'
            );
        } elseif ($clientNameTrimmed !== '') {
            $clientInitials = mb_strtoupper(mb_substr($clientNameTrimmed, 0, 2, 'UTF-8'), 'UTF-8');
        } else {
            $clientInitials = 'CL';
        }
        $profileFile = trim((string) ($client->profile ?? ''));
        $hasProfileImage = $profileFile !== ''
            && (Storage::exists('upload/profile/' . $profileFile)
                || Storage::disk('public')->exists('upload/profile/' . $profileFile));
        $profileImgUrl = $hasProfileImage
            ? asset(Storage::url('upload/profile/' . $profileFile))
            : '';
    @endphp
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6 col col-xxl-3">
                            <div class="card border">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0 overflow-hidden rounded-circle" style="width: 80px; height: 80px;">
                                            @if ($hasProfileImage)
                                                <img src="{{ $profileImgUrl }}"
                                                    alt="{{ $client->name }}" class="w-100 h-100" style="object-fit: cover; object-position: center;"
                                                    onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.classList.remove('d-none'); this.nextElementSibling.classList.add('d-flex'); }" />
                                                <span class="w-100 h-100 d-none align-items-center justify-content-center fw-bold"
                                                    style="background: linear-gradient(135deg, #e0ecff 0%, #c7dcff 100%); color: #1e40af; font-size: 1.5rem;"
                                                    aria-hidden="true">{{ $clientInitials }}</span>
                                            @else
                                                <span class="w-100 h-100 d-flex align-items-center justify-content-center fw-bold"
                                                    style="background: linear-gradient(135deg, #e0ecff 0%, #c7dcff 100%); color: #1e40af; font-size: 1.5rem;"
                                                    aria-hidden="true">{{ $clientInitials }}</span>
                                            @endif
                                        </div>
                                        <div class="flex-grow-1 mx-3">
                                            <h5 class="mb-1">
                                                {{ $client->name }}
                                            </h5>
                                            <h6 class="mb-0 text-secondary">
                                                {{ clientPrefix() }}{{ $client->clients->client_id }}</h6>
                                        </div>

                                    </div>
                                </div>
                                <div class="card-body px-2 pb-0">
                                    <div class="list-group list-group-flush">
                                        <a href="#" class="list-group-item list-group-item-action">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="material-icons-two-tone f-20">email</i>
                                                </div>
                                                <div class="flex-grow-1 mx-3">
                                                    <h5 class="m-0">{{ __('Email') }}</h5>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <small>{{ $client->email }}</small>
                                                </div>
                                            </div>
                                        </a>
                                        <a href="#" class="list-group-item list-group-item-action">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="material-icons-two-tone f-20">phonelink_ring</i>
                                                </div>
                                                <div class="flex-grow-1 mx-3">
                                                    <h5 class="m-0">{{ __('Phone') }}</h5>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <small>{{ $client->phone_number }}
                                                    </small>
                                                </div>
                                            </div>
                                        </a>


                                    </div>
                                </div>
                            </div>




                        </div>
                        <div class="col-lg-6 col-auto col-xxl-4">

                            <div class="card border">
                                <div class="card-header">
                                    <h5>{{ __('Personal Information') }}</h5>
                                </div>
                                <div class="card-body">

                                    <div class="table-responsive">
                                        <table class="table table-borderless">
                                            <tbody>
                                                <tr>
                                                    <td><b class="text-header">{{ __('Contract Start Date') }}</b></td>
                                                    <td>:</td>
                                                    <td>{{ !empty($client->clients) ? dateFormat($client->clients->Contract_start_date) : '-' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><b class="text-header">{{ __('Contract End Date') }}</b></td>
                                                    <td>:</td>
                                                    <td>{{ !empty($client->clients) ? dateFormat($client->clients->Contract_end_date) : '-' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><b class="text-header">{{ __('Status') }}</b></td>
                                                    <td>:</td>
                                                    <td>@php
                                                        $detailStatus = $client->clients?->contract_status ?? '-';
                                                        if ($detailStatus === 'Completed') {
                                                            $color = 'badge text-bg-danger rounded-pill';
                                                        } elseif ($detailStatus === 'Runing' || $detailStatus === 'Running') {
                                                            $color = 'badge text-bg-success rounded-pill';
                                                        } elseif ($detailStatus === 'Pending') {
                                                            $color = 'badge text-bg-info rounded-pill';
                                                        } else {
                                                            $color = 'badge text-bg-secondary rounded-pill';
                                                        }
                                                        $detailStatusLabel = $contractStatusLabels[$detailStatus] ?? $detailStatus;
                                                    @endphp
                                                        <span class="{{ $color }}">{{ $detailStatusLabel }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><b class="text-header">{{ __('Address') }}</b></td>
                                                    <td>:</td>
                                                    <td>{{ !empty($client->clients) ? $client->clients->address : '-' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><b class="text-header">{{ __('เลขประจำตัวผู้เสียภาษี') }}</b></td>
                                                    <td>:</td>
                                                    <td>{{ !empty($client->clients) && !empty($client->clients->tax_id) ? $client->clients->tax_id : '-' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><b class="text-header">{{ __('Define Zone') }}</b></td>
                                                    <td>:</td>
                                                    <td>{{ $client->clients?->parameterZone?->name ?? '-' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><b class="text-header">{{ __('Latitude') }}</b></td>
                                                    <td>:</td>
                                                    <td>{{ !empty($client->clients) && $client->clients->latitude !== null ? $client->clients->latitude : '-' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><b class="text-header">{{ __('Longitude') }}</b></td>
                                                    <td>:</td>
                                                    <td>{{ !empty($client->clients) && $client->clients->longitude !== null ? $client->clients->longitude : '-' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><b class="text-header">{{ __('Contract Note') }}</b></td>
                                                    <td>:</td>
                                                    <td>{{ !empty($client->clients) ? $client->clients->contract_notes : '-' }}
                                                    </td>
                                                </tr>

                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                        </div>
                        <div class="col-lg-12 col-auto col-xxl-5">

                            <div class="card border">
                                <div class="card-header">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <h5 class="mb-0">{{ __('Availability') }}</h5>
                                        @include('clients.partials.client-map-overview')
                                    </div>
                                </div>
                                <div class="card-body pt-0">
                                    <div class="dt-responsive table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th class="text-nowrap">{{ __('รหัสไซต์') }}</th>
                                                    <th>{{ __('Site Name') }}</th>
                                                    <th>{{ __('Site Instruction') }}</th>
                                                    <th>{{ __('Latitude') }}</th>
                                                    <th>{{ __('Longitude') }}</th>
                                                    <th>{{ __('Radius (m)') }}</th>
                                                    <th>{{ __('QR for spot check') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($client->clients->location as $key => $item)
                                                    <tr>
                                                        <td class="text-muted"><code>{{ $item->id }}</code></td>
                                                        <td>{{ $item->site_name }}</td>
                                                        <td>{{ $item->site_instruction }}</td>
                                                        <td>{{ $item->latitude ?? '-' }}</td>
                                                        <td>{{ $item->longitude ?? '-' }}</td>
                                                        <td>{{ $item->radius !== null ? $item->radius : '-' }}</td>
                                                        <td></td>
                                                    </tr>
                                                    @foreach(is_array($item->sub_sites) ? $item->sub_sites : [] as $subIndex => $sub)
                                                    <tr class="table-light">
                                                        <td class="text-muted small">—</td>
                                                        <td>↳ {{ $sub['sub_site_name'] ?? '-' }}</td>
                                                        <td>{{ $sub['site_instruction'] ?? '-' }}</td>
                                                        <td>{{ $sub['latitude'] ?? '-' }}</td>
                                                        <td>{{ $sub['longitude'] ?? '-' }}</td>
                                                        <td>{{ isset($sub['radius']) && $sub['radius'] !== '' ? $sub['radius'] : '-' }}</td>
                                                        <td>
                                                            <button type="button" class="btn btn-sm btn-outline-secondary spot-qr-eye" data-location-id="{{ $item->id }}" data-sub-index="{{ $subIndex }}" data-spot-order="{{ $subIndex + 1 }}" data-spot-name="{{ $sub['sub_site_name'] ?? '' }}" data-bs-toggle="tooltip" title="{{ __('QR for spot check') }}">
                                                                <i class="ti ti-eye"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


        @if (!empty(optional($client->UserContract())))
            <div class="col-md-12 col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <h4> {{ __('Contract') }}</h4>
                    </div>

                    <div class="card-body ">
                        {!! optional($client->UserContract())->contract !!}
                    </div>

                </div>
            </div>
        @endif
        </div>
    </div>

    <div class="modal fade" id="spotQrModal" tabindex="-1" aria-labelledby="spotQrModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="spotQrModalLabel">{{ __('QR for spot check') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="spotQrModalCaption" class="mb-3 small text-secondary"></div>
                    <div id="spotQrModalBody" class="d-flex justify-content-center"></div>
                    <button type="button" class="btn btn-outline-secondary mt-3" id="spotQrModalDownload">{{ __('Download QR') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous"></script>
<script>
(function() {
    var spotQrModal = null;
    var spotQrUi = @json([
        'orderLabel' => __('ลำดับจุด'),
        'nameLabel' => __('ชื่อจุด'),
    ]);
    function spotQrDownloadComposite(body, spotOrder, spotName, loc, sub, labels) {
        var canvas = body.querySelector('canvas');
        var imgEl = body.querySelector('img');
        var src = canvas;
        if (!src && imgEl && imgEl.naturalWidth) {
            src = document.createElement('canvas');
            src.width = imgEl.naturalWidth;
            src.height = imgEl.naturalHeight;
            src.getContext('2d').drawImage(imgEl, 0, 0);
        }
        if (!src || !src.getContext) return false;

        var ord = (spotOrder != null && String(spotOrder).trim() !== '') ? String(spotOrder).trim() : '—';
        var nm = (spotName != null && String(spotName).trim() !== '') ? String(spotName).trim() : '—';
        var pad = 14;
        var fontPx = 15;
        var lineStep = fontPx + 6;
        var sidePad = 14;
        var minW = 280;
        var outW = Math.max(src.width + sidePad * 2, minW);

        var out = document.createElement('canvas');
        var ctx = out.getContext('2d');
        ctx.font = '600 ' + fontPx + 'px Sarabun, "TH Sarabun New", Kanit, "Leelawadee UI", sans-serif';

        function wrapLongText(text, maxW) {
            var lines = [];
            var line = '';
            for (var i = 0; i < text.length; i++) {
                var ch = text.charAt(i);
                var test = line + ch;
                if (ctx.measureText(test).width > maxW && line.length > 0) {
                    lines.push(line);
                    line = ch;
                } else {
                    line = test;
                }
            }
            if (line.length > 0) lines.push(line);
            return lines.length ? lines : [''];
        }

        var textMaxW = outW - sidePad * 2;
        var textLines = wrapLongText(labels.orderLabel + ': ' + ord, textMaxW).concat(wrapLongText(labels.nameLabel + ': ' + nm, textMaxW));
        var textBlockH = textLines.length * lineStep + pad;
        out.width = outW;
        out.height = pad + src.height + pad + textBlockH + pad;

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, out.width, out.height);

        var qrX = Math.floor((out.width - src.width) / 2);
        ctx.drawImage(src, qrX, pad);

        ctx.font = '600 ' + fontPx + 'px Sarabun, "TH Sarabun New", Kanit, "Leelawadee UI", sans-serif';
        ctx.fillStyle = '#212529';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        var ty = pad + src.height + pad;
        for (var k = 0; k < textLines.length; k++) {
            ctx.fillText(textLines[k], out.width / 2, ty + k * lineStep);
        }

        var url = out.toDataURL('image/png');
        var a = document.createElement('a');
        a.href = url;
        var suffix = ord !== '—' ? '-' + ord.replace(/[^\w\u0E00-\u0E7F\-]+/g, '_') : '';
        a.download = 'spot-qr-' + loc + '-' + sub + suffix + '.png';
        a.click();
        return true;
    }
    function openSpotQrModal(loc, sub, spotOrder, spotName) {
        var payload = 'SPOT:' + loc + ':' + sub;
        var body = document.getElementById('spotQrModalBody');
        var caption = document.getElementById('spotQrModalCaption');
        var downloadBtn = document.getElementById('spotQrModalDownload');
        if (!body) return;
        body.innerHTML = '';
        if (caption) {
            var ord = (spotOrder != null && String(spotOrder).trim() !== '') ? String(spotOrder).trim() : '—';
            var nm = (spotName != null && String(spotName).trim() !== '') ? String(spotName).trim() : '—';
            caption.textContent = spotQrUi.orderLabel + ': ' + ord + ' · ' + spotQrUi.nameLabel + ': ' + nm;
        }
        if (typeof QRCode === 'undefined') { body.textContent = 'QR library not loaded.'; return; }
        try {
            new QRCode(body, { text: payload, width: 200, height: 200 });
            downloadBtn.onclick = function() {
                if (spotQrDownloadComposite(body, spotOrder, spotName, loc, sub, spotQrUi)) return;
                var canvas = body.querySelector('canvas');
                var img = body.querySelector('img');
                var url = (canvas && canvas.toDataURL) ? canvas.toDataURL('image/png') : (img && img.src && img.src.indexOf('data:') === 0 ? img.src : null);
                if (url) {
                    var a = document.createElement('a');
                    a.href = url;
                    var suffix = (spotOrder != null && String(spotOrder).trim() !== '') ? '-' + String(spotOrder).trim().replace(/[^\w\u0E00-\u0E7F\-]+/g, '_') : '';
                    a.download = 'spot-qr-' + loc + '-' + sub + suffix + '.png';
                    a.click();
                }
            };
            if (!spotQrModal) spotQrModal = new bootstrap.Modal(document.getElementById('spotQrModal'));
            spotQrModal.show();
        } catch (e) { body.textContent = 'QR error'; }
    }
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.spot-qr-eye').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var loc = this.getAttribute('data-location-id');
                var sub = this.getAttribute('data-sub-index');
                var spotOrder = this.getAttribute('data-spot-order');
                var spotName = this.getAttribute('data-spot-name');
                if (loc != null && sub != null) openSpotQrModal(loc, sub, spotOrder, spotName);
            });
        });
    });
})();
</script>
@endpush
