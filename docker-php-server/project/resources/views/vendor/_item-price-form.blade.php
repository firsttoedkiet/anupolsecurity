{{-- ใช้ในหน้าเปรียบเทียบราคาและหน้ารายละเอียดผู้ขาย --}}
<div class="modal fade wh-modal-safe" id="vendorItemPriceModal" tabindex="-1" aria-labelledby="vendorItemPriceTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('vendor.item-price.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="vendorItemPriceTitle">{{ __('บันทึกราคาผู้ขาย') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    @foreach (['vendor_id' => [__('ผู้ขาย'), $priceVendors, $priceVendorId ?? null], 'stock_item_id' => [__('สินค้า'), $priceItems, $priceItemId ?? null]] as $field => [$label, $options, $current])
                        <div class="mb-3">
                            <label for="price_{{ $field }}" class="form-label">{{ $label }} <span class="text-danger">*</span></label>
                            <select name="{{ $field }}" id="price_{{ $field }}" class="form-select" required>
                                <option value="">{{ __('Select') }}</option>
                                @foreach ($options as $optionId => $optionName)
                                    <option value="{{ $optionId }}" @selected((string) old($field, $current) === (string) $optionId)>{{ $optionName }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="price_unit_price" class="form-label">{{ __('ราคาต่อหน่วยก่อน VAT (บาท)') }} <span class="text-danger">*</span></label>
                            <input type="number" data-money-input name="unit_price" id="price_unit_price" class="form-control" min="0.01" step="0.01" value="{{ old('unit_price') }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="price_effective_date" class="form-label">{{ __('วันที่ของราคา') }} <span class="text-danger">*</span></label>
                            <input type="date" name="effective_date" id="price_effective_date" class="form-control" max="{{ date('Y-m-d') }}" value="{{ old('effective_date', date('Y-m-d')) }}" required>
                        </div>
                    </div>
                    <label for="price_note" class="form-label">{{ __('หมายเหตุ') }}</label>
                    <input type="text" name="note" id="price_note" class="form-control" maxlength="500" value="{{ old('note') }}" placeholder="{{ __('เช่น เลขที่ใบเสนอราคา') }}">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-secondary">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
