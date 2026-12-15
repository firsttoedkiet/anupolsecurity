@php
    use App\Models\DocumentRegistration;
    $typeKeys = DocumentRegistration::allowedTypes();
@endphp
<div class="card bg-white doc-reg-print doc-reg-print-section mb-3">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div></div>
            <div class="small">{{ __('document registration print page') }} 1 / 1</div>
        </div>
        <h3 class="text-center fw-bold mb-3" style="font-size: 1.2rem;">{{ __('Document registration') }}</h3>

        <div class="type-row">
            @foreach ($typeKeys as $key)
                <span class="type-item">
                    <span class="box {{ $documentType === $key ? 'on' : '' }}"></span>
                    <span>{{ $typeLabels[$key] ?? $key }}</span>
                </span>
            @endforeach
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th class="c-no">No.</th>
                        <th class="c-code">{{ __('document registration field code') }}</th>
                        <th>{{ __('document registration field title') }}</th>
                        <th class="c-rev">{{ __('document registration print revision col') }}</th>
                        <th class="c-eff">{{ __('document registration field effective date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $idx => $row)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>{{ $row->document_code }}</td>
                            <td>{{ $row->title }}</td>
                            <td>
                                @php
                                    $revParts = array_filter([
                                        $row->revision_no,
                                        $row->revision_date?->format('d/m/Y'),
                                    ], static fn ($v) => $v !== null && $v !== '');
                                @endphp
                                {{ $revParts ? implode(' / ', $revParts) : '' }}
                            </td>
                            <td>{{ $row->effective_date?->format('d/m/Y') }}</td>
                        </tr>
                    @endforeach
                    @for ($i = $rows->count(); $i < 20; $i++)
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    </div>
</div>
