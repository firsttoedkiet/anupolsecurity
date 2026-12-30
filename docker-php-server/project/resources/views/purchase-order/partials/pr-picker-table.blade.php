{{-- ตารางเลือกใบขอซื้อที่อนุมัติแล้วและยังสั่งไม่ครบ ใช้ทั้งหน้าต่างในรายการใบสั่งซื้อและหน้าเลือกใบขอซื้อ --}}
<div class="js-pr-picker">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <input type="search" class="form-control form-control-sm js-pr-picker-search" style="max-width: 320px;"
            placeholder="{{ __('ค้นหาเลขที่ แผนก หรือผู้ขอซื้อ') }}" aria-label="{{ __('ค้นหาเลขที่ แผนก หรือผู้ขอซื้อ') }}"
            oninput="var q=this.value.trim().toLowerCase(),box=this.closest('.js-pr-picker'),n=0;box.querySelectorAll('[data-pr-search]').forEach(function(r){var ok=r.dataset.prSearch.indexOf(q)!==-1;r.classList.toggle('d-none',!ok);if(ok)n++;});var e=box.querySelector('.js-pr-picker-empty');if(e)e.classList.toggle('d-none',n>0);">
        @if (config('warehouse.emergency_po_enabled'))
            <a href="{{ route('purchase-order.create') }}" class="btn btn-sm btn-secondary">
                <i class="ti ti-circle-plus align-text-bottom"></i>
                {{ __('สร้างใบสั่งซื้อฉุกเฉิน') }}
            </a>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>{{ __('เลขที่') }}</th>
                    <th>{{ __('แผนกที่ขอซื้อ') }}</th>
                    <th>{{ __('ผู้ขอซื้อ') }}</th>
                    <th>{{ __('วันที่ขอซื้อ') }}</th>
                    <th>{{ __('จำนวนรายการ') }}</th>
                    <th>{{ __('VAT') }}</th>
                    <th class="text-end">{{ __('รวมเงิน') }}</th>
                    <th>{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($purchaseRequests as $pr)
                    @php $prNo = $pr->reference_no ?? $pr->document_no; $prRequester = $pr->requester_name ?? $pr->requester?->name; @endphp
                    <tr data-pr-search="{{ mb_strtolower($prNo . ' ' . $pr->document_no . ' ' . $pr->department . ' ' . $prRequester) }}">
                        <td>{{ $prNo }}</td>
                        <td>{{ $pr->department }}</td>
                        <td>{{ $prRequester }}</td>
                        <td>{{ btDate($pr->request_date, 'd/m/Y') ?? '-' }}</td>
                        <td>{{ $pr->items->count() }}</td>
                        <td>{{ $pr->is_vat_applicable ? __('มี') : __('ไม่มี') }}</td>
                        <td class="text-end wh-num">{{ priceFormat($pr->grand_total) }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @include('purchase-order.partials.pr-preview-button', ['previewPr' => $pr])
                                <a href="{{ route('purchase-order.create', array_filter(['from_pr' => encrypt($pr->id), 'vendor_id' => (int) request('vendor_id')])) }}" class="btn btn-sm btn-secondary text-nowrap">
                                    <i class="ti ti-file-plus align-text-bottom"></i>
                                    {{ __('สร้าง PO') }}
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4">{{ __('ไม่พบใบขอสั่งซื้อที่ส่งแล้ว') }}</td>
                    </tr>
                @endforelse
                @if ($purchaseRequests->isNotEmpty())
                    <tr class="js-pr-picker-empty d-none">
                        <td colspan="8" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
