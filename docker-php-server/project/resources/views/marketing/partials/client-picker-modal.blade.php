@php
    $placeTypeOptions = \App\Models\WebsiteQuoteRequest::PLACE_TYPES;
    $leadStatusOptions = \App\Models\WebsiteQuoteRequest::STATUSES;
    $pickerApiUrl = route('marketing.v24.api.client-picker');
@endphp

<div class="modal fade" id="cmkClientPickerModal" tabindex="-1" aria-labelledby="cmkClientPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="cmkClientPickerModalLabel">
                        <i class="ti ti-address-book me-1 text-primary"></i>{{ __('เลือกลูกค้า / ลูกค้าเป้าหมาย') }}
                    </h5>
                    <small class="text-muted">{{ __('คลิกที่การ์ดเพื่อดึงข้อมูลหน่วยงาน ผู้ติดต่อ เบอร์โทร และที่อยู่เข้าสู่แบบฟอร์มอัตโนมัติ') }}</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                {{-- Tabs: ลูกค้าปัจจุบัน & ลูกค้าเป้าหมาย --}}
                <ul class="nav nav-tabs mb-3" id="cmkClientPickerTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold" id="cmk-tab-clients-btn" data-bs-toggle="tab"
                            data-bs-target="#cmk-tab-clients" type="button" role="tab" aria-controls="cmk-tab-clients"
                            aria-selected="true" data-picker-tab="clients">
                            <i class="ti ti-building me-1"></i>{{ __('ลูกค้าปัจจุบัน') }}
                            <span class="badge bg-light-primary text-primary ms-1" id="cmk_picker_clients_count">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="cmk-tab-leads-btn" data-bs-toggle="tab"
                            data-bs-target="#cmk-tab-leads" type="button" role="tab" aria-controls="cmk-tab-leads"
                            aria-selected="false" data-picker-tab="leads">
                            <i class="ti ti-user-plus me-1"></i>{{ __('ลูกค้าเป้าหมาย') }}
                            <span class="badge bg-light-warning text-warning ms-1" id="cmk_picker_leads_count">0</span>
                        </button>
                    </li>
                </ul>

                {{-- Search & Filters --}}
                <div class="row g-2 mb-3 align-items-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="ti ti-search text-muted"></i></span>
                            <input type="text" id="cmk_picker_search" class="form-control"
                                placeholder="{{ __('ค้นหาชื่อหน่วยงาน, ผู้ติดต่อ, เบอร์โทร, ที่อยู่...') }}">
                        </div>
                    </div>
                    <div class="col-md-3" id="cmk_picker_place_type_wrap">
                        <select id="cmk_picker_place_type" class="form-select">
                            <option value="">{{ __('ทุกประเภทสถานที่') }}</option>
                            @foreach ($placeTypeOptions as $ptKey => $ptLabel)
                                <option value="{{ $ptKey }}">{{ __($ptLabel) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3" id="cmk_picker_status_wrap">
                        <select id="cmk_picker_status" class="form-select">
                            <option value="">{{ __('ทุกสถานะลูกค้าเป้าหมาย') }}</option>
                            @foreach ($leadStatusOptions as $stKey => $stLabel)
                                <option value="{{ $stKey }}">{{ __($stLabel) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Loading indicator --}}
                <div id="cmk_picker_loading" class="text-center py-4 d-none">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">{{ __('กำลังโหลดข้อมูล...') }}</span>
                    </div>
                    <div class="small text-muted mt-2">{{ __('กำลังโหลดรายชื่อลูกค้า...') }}</div>
                </div>

                {{-- Tab Content --}}
                <div class="tab-content" id="cmkClientPickerTabContent">
                    <div class="tab-pane fade show active" id="cmk-tab-clients" role="tabpanel" aria-labelledby="cmk-tab-clients-btn">
                        <div class="row g-3" id="cmk_picker_clients_grid"></div>
                    </div>
                    <div class="tab-pane fade" id="cmk-tab-leads" role="tabpanel" aria-labelledby="cmk-tab-leads-btn">
                        <div class="row g-3" id="cmk_picker_leads_grid"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="small text-muted">
                    <i class="ti ti-info-circle me-1"></i>{{ __('หากไม่มีในรายการ สามารถปิดหน้าต่างนี้แล้วกรอกข้อมูลด้วยตนเองได้') }}
                </span>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('ปิด') }}</button>
            </div>
        </div>
    </div>
</div>

<style>
    .cmk-picker-card {
        cursor: pointer;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        border: 1px solid #e2e8f0;
    }
    .cmk-picker-card:hover {
        border-color: var(--bs-primary, #1677ff);
        box-shadow: 0 4px 14px rgba(22, 119, 255, 0.12);
        transform: translateY(-2px);
    }
</style>

<script>
    (function () {
        if (window.__cmkClientPickerInitialized) return;
        window.__cmkClientPickerInitialized = true;

        var apiUrl = @json($pickerApiUrl);
        var presetPlaceTypes = @json(array_keys(array_diff_key($placeTypeOptions, ['อื่นๆ' => ''])));
        var debounceTimer = null;
        var hasLoadedOnce = false;
        var currentData = { clients: [], leads: [] };

        function escHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function renderCard(item, idx) {
            var isLead = item.source === 'lead';
            var sourceBadge = isLead
                ? '<span class="badge bg-light-warning text-warning">{{ __('ลูกค้าเป้าหมาย') }}</span>'
                : '<span class="badge bg-light-primary text-primary">{{ __('ลูกค้าปัจจุบัน') }}</span>';
            var placeBadge = item.place_type
                ? '<span class="badge bg-light-info text-info">' + escHtml(item.place_type) + '</span>'
                : '';
            var statusBadge = item.status
                ? '<span class="badge bg-light-secondary text-secondary">' + escHtml(item.status) + '</span>'
                : '';

            var contactLine = item.contact_person || item.employer_representative || '-';
            var phoneLine = item.phone || '-';
            var addrLine = item.address || '-';

            return ''
                + '<div class="col-md-6 col-lg-4">'
                + '  <div class="card h-100 mb-0 cmk-picker-card" data-source="' + escHtml(item.source) + '" data-idx="' + idx + '">'
                + '    <div class="card-body p-3 d-flex flex-column justify-content-between">'
                + '      <div>'
                + '        <div class="d-flex flex-wrap gap-1 mb-2">' + sourceBadge + placeBadge + statusBadge + '</div>'
                + '        <h6 class="fw-bold mb-2 text-dark">' + escHtml(item.name) + '</h6>'
                + '        <div class="small text-muted mb-1"><i class="ti ti-user me-1"></i>' + escHtml(contactLine) + '</div>'
                + '        <div class="small text-muted mb-1"><i class="ti ti-phone me-1"></i>' + escHtml(phoneLine) + '</div>'
                + '        <div class="small text-muted text-truncate" title="' + escHtml(addrLine) + '"><i class="ti ti-map-pin me-1"></i>' + escHtml(addrLine) + '</div>'
                + '      </div>'
                + '      <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center">'
                + '        <span class="small text-primary fw-semibold"><i class="ti ti-check me-1"></i>{{ __('คลิกเพื่อเลือก') }}</span>'
                + '        <i class="ti ti-arrow-right text-primary"></i>'
                + '      </div>'
                + '    </div>'
                + '  </div>'
                + '</div>';
        }

        function renderEmpty(message) {
            return '<div class="col-12"><div class="text-center py-5 text-muted"><i class="ti ti-folder-off fs-2 d-block mb-2"></i>' + escHtml(message) + '</div></div>';
        }

        function renderGrids() {
            var clientsGrid = document.getElementById('cmk_picker_clients_grid');
            var leadsGrid = document.getElementById('cmk_picker_leads_grid');
            var clientsCount = document.getElementById('cmk_picker_clients_count');
            var leadsCount = document.getElementById('cmk_picker_leads_count');

            if (clientsCount) clientsCount.textContent = currentData.clients.length;
            if (leadsCount) leadsCount.textContent = currentData.leads.length;

            if (clientsGrid) {
                clientsGrid.innerHTML = currentData.clients.length
                    ? currentData.clients.map(function (c, i) { return renderCard(c, i); }).join('')
                    : renderEmpty('{{ __('ไม่พบข้อมูลลูกค้าปัจจุบันที่ตรงกับเงื่อนไข') }}');
            }

            if (leadsGrid) {
                leadsGrid.innerHTML = currentData.leads.length
                    ? currentData.leads.map(function (l, i) { return renderCard(l, i); }).join('')
                    : renderEmpty('{{ __('ไม่พบข้อมูลลูกค้าเป้าหมายที่ตรงกับเงื่อนไข') }}');
            }
        }

        function fetchPickerData() {
            var loading = document.getElementById('cmk_picker_loading');
            var q = (document.getElementById('cmk_picker_search') || {}).value || '';
            var placeType = (document.getElementById('cmk_picker_place_type') || {}).value || '';
            var status = (document.getElementById('cmk_picker_status') || {}).value || '';

            if (loading) loading.classList.remove('d-none');

            var params = new URLSearchParams();
            if (q.trim() !== '') params.set('q', q.trim());
            if (placeType !== '') params.set('place_type', placeType);
            if (status !== '') params.set('status', status);

            fetch(apiUrl + (params.toString() ? ('?' + params.toString()) : ''), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    currentData.clients = Array.isArray(data.clients) ? data.clients : [];
                    currentData.leads = Array.isArray(data.leads) ? data.leads : [];
                    hasLoadedOnce = true;
                    renderGrids();
                })
                .catch(function () {
                    currentData = { clients: [], leads: [] };
                    renderGrids();
                })
                .finally(function () {
                    if (loading) loading.classList.add('d-none');
                });
        }

        function setFieldValue(selector, val, clearInvalid) {
            if (!val) return;
            var el = document.querySelector(selector);
            if (!el) return;
            el.value = val;
            if (clearInvalid) {
                el.classList.remove('is-invalid');
                var fb = el.parentElement && el.parentElement.querySelector('.ssi-client-feedback');
                if (fb) fb.remove();
            }
        }

        function applyPlaceType(placeType) {
            if (!placeType) return;
            var sel = document.getElementById('ssi_establishment_type');
            var otherInput = document.getElementById('ssi_establishment_type_other');
            if (!sel) return;

            var isPreset = presetPlaceTypes.indexOf(placeType) !== -1;
            if (isPreset) {
                sel.value = placeType;
                if (otherInput) otherInput.value = '';
            } else {
                sel.value = 'อื่นๆ';
                if (otherInput) otherInput.value = placeType === 'อื่นๆ' ? '' : placeType;
            }

            sel.dispatchEvent(new Event('change', { bubbles: true }));
            if (window.jQuery) {
                window.jQuery(sel).val(sel.value).trigger('change');
            }
        }

        function updateSelectedBanner(item) {
            var banner = document.getElementById('ssi_selected_customer_banner');
            var titleEl = document.getElementById('ssi_selected_customer_name');
            var metaEl = document.getElementById('ssi_selected_customer_meta');
            var badgeEl = document.getElementById('ssi_selected_customer_badge');
            var emptyHint = document.getElementById('ssi_selected_customer_empty');

            if (!banner || !titleEl) return;

            var isLead = item.source === 'lead';
            titleEl.textContent = item.name || '-';
            if (metaEl) {
                var parts = [];
                if (item.contact_person) parts.push(item.contact_person);
                if (item.phone) parts.push(item.phone);
                if (item.place_type) parts.push(item.place_type);
                metaEl.textContent = parts.join(' • ');
            }
            if (badgeEl) {
                badgeEl.textContent = isLead ? '{{ __('ลูกค้าเป้าหมาย') }}' : '{{ __('ลูกค้าปัจจุบัน') }}';
                badgeEl.className = isLead
                    ? 'badge bg-light-warning text-warning me-2'
                    : 'badge bg-light-primary text-primary me-2';
            }
            banner.classList.remove('d-none');
            if (emptyHint) emptyHint.classList.add('d-none');
            var clearBtn = document.getElementById('ssi_clear_selected_customer');
            if (clearBtn) clearBtn.classList.remove('d-none');
        }

        function selectCardItem(item) {
            var clientIdInput = document.getElementById('ssi_client_id');
            var leadIdInput = document.getElementById('ssi_website_quote_request_id');
            if (clientIdInput) clientIdInput.value = item.client_id ? String(item.client_id) : '';
            if (leadIdInput) leadIdInput.value = item.website_quote_request_id ? String(item.website_quote_request_id) : '';

            setFieldValue('input[name="establishment_name"]', item.name, true);
            applyPlaceType(item.place_type);
            if (item.address) setFieldValue('textarea[name="location"]', item.address, true);
            if (item.latitude) setFieldValue('input[name="latitude"]', item.latitude, false);
            if (item.longitude) setFieldValue('input[name="longitude"]', item.longitude, false);
            setFieldValue('input[name="employer_representative"]', item.employer_representative || item.contact_person, false);
            setFieldValue('input[name="contact_phone"]', item.phone, false);

            var notesEl = document.querySelector('textarea[name="survey_result_notes"]');
            if (notesEl && notesEl.value.trim() === '' && item.notes) {
                notesEl.value = item.notes;
            }

            updateSelectedBanner(item);

            var modalEl = document.getElementById('cmkClientPickerModal');
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
        }

        function syncFilterVisibility(activeTab) {
            var isLeads = activeTab === 'leads';
            var ptWrap = document.getElementById('cmk_picker_place_type_wrap');
            var stWrap = document.getElementById('cmk_picker_status_wrap');
            if (ptWrap) ptWrap.classList.toggle('d-none', !isLeads);
            if (stWrap) stWrap.classList.toggle('d-none', !isLeads);
        }

        document.addEventListener('DOMContentLoaded', function () {
            var modalEl = document.getElementById('cmkClientPickerModal');
            if (!modalEl) return;

            syncFilterVisibility('clients');

            modalEl.addEventListener('shown.bs.modal', function () {
                if (!hasLoadedOnce) {
                    fetchPickerData();
                }
                var searchInput = document.getElementById('cmk_picker_search');
                if (searchInput) searchInput.focus();
            });

            var searchInput = document.getElementById('cmk_picker_search');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(fetchPickerData, 250);
                });
            }

            ['cmk_picker_place_type', 'cmk_picker_status'].forEach(function (id) {
                var el = document.getElementById(id);
                if (el) el.addEventListener('change', fetchPickerData);
            });

            modalEl.querySelectorAll('[data-picker-tab]').forEach(function (tabBtn) {
                tabBtn.addEventListener('shown.bs.tab', function () {
                    syncFilterVisibility(tabBtn.getAttribute('data-picker-tab'));
                });
            });

            modalEl.addEventListener('click', function (e) {
                var card = e.target.closest('.cmk-picker-card');
                if (!card) return;
                var source = card.getAttribute('data-source');
                var idx = parseInt(card.getAttribute('data-idx'), 10);
                var list = source === 'lead' ? currentData.leads : currentData.clients;
                if (list && list[idx]) {
                    selectCardItem(list[idx]);
                }
            });

            var clearBtn = document.getElementById('ssi_clear_selected_customer');
            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    var clientIdInput = document.getElementById('ssi_client_id');
                    var leadIdInput = document.getElementById('ssi_website_quote_request_id');
                    if (clientIdInput) clientIdInput.value = '';
                    if (leadIdInput) leadIdInput.value = '';
                    var banner = document.getElementById('ssi_selected_customer_banner');
                    var emptyHint = document.getElementById('ssi_selected_customer_empty');
                    if (banner) banner.classList.add('d-none');
                    if (emptyHint) emptyHint.classList.remove('d-none');
                    clearBtn.classList.add('d-none');
                });
            }
        });
    })();
</script>
