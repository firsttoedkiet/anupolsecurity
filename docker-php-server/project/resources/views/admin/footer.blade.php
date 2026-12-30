@php
    $DefaultCustomPage = DefaultCustomPage();
    $admin_logo = getSettingsValByName('company_logo');
    $lightLogo = getSettingsValByName('light_logo');
        $copyright = getSettingsValByName('copyright');

@endphp
<footer class="pc-footer">
    <div class="footer-wrapper container-fluid">
        <div class="row">
            <div class="col-sm-6 my-1">
                <p class="m-0">
                    @if (!empty($copyright))
                    {{ $copyright }}
                    @else
                    {{ __('Copyright') }} {{ date('Y') }} © {{ env('APP_NAME') }} {{ __('All rights reserved') }}.
                    @endif
                </p>
            </div>
            <div class="col-sm-6 ms-auto my-1">
                <ul class="list-inline footer-link mb-0 justify-content-sm-end d-flex flex-wrap">
                    <li class="list-inline-item d-md-none"><a href="https://musion.co.th/" target="_blank" rel="noopener noreferrer">{{ __('About the program') }}</a></li>
                    @foreach ($DefaultCustomPage as $item)
                        <li class="list-inline-item"><a href="{{ route('page', $item->slug) }}"
                                target="_blank">{{ __($item->title) }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</footer>
<script src="{{ asset('js/jquery.js') }}"></script>
<script src="{{ asset('js/money-format.js') }}?v={{ file_exists(public_path('js/money-format.js')) ? filemtime(public_path('js/money-format.js')) : time() }}"></script>
<!-- Required Js -->
<script src="{{ asset('assets/js/plugins/popper.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/simplebar.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/js/fonts/custom-font.js') }}"></script>
<script>
    var lightLogo = "{{ asset(Storage::url('upload/logo')) . '/' . $lightLogo }}";
    var logo = "{{ asset(Storage::url('upload/logo')) . '/' . $admin_logo }}";
</script>
<script src="{{ asset('assets/js/pcoded.js') }}"></script>
<script>
(function(){
    var url = "{{ asset('upload/logo/landing_logo.png') }}";
    function set(){ var el=document.querySelector('.pc-sidebar .m-header .logo-lg'); if(el)el.src=url; }
    function run(){ set(); setTimeout(set,300); }
    if(document.readyState==='loading'){ document.addEventListener('DOMContentLoaded',run); } else { run(); }
    var body=document.body; if(body){ var obs=new MutationObserver(run); obs.observe(body,{attributes:true,attributeFilter:['data-pc-theme']}); }
})();
</script>
<script src="{{ asset('assets/js/plugins/feather.min.js') }}"></script>


<!-- datatable Js -->
<script src="{{ asset('assets/js/plugins/dataTables.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/dataTables.bootstrap5.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/buttons.colVis.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/buttons.print.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/pdfmake.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/jszip.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/vfs_fonts.js') }}"></script>
<script src="{{ asset('assets/js/plugins/buttons.html5.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/buttons.bootstrap5.min.js') }}"></script>
<script>
    change_box_container("{{ $settings['layout_width'] }}");
</script>


<!-- [Page Specific JS] start -->
<!-- bootstrap-datepicker -->
<script src="{{ asset('assets/js/plugins/datepicker-full.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/apexcharts.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/peity-vanilla.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/notifier.js') }}"></script>
<script src="{{ asset('assets/js/plugins/choices.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/ckeditor/classic/ckeditor.js') }}"></script>
<script src="{{ asset('assets/js/select2/select2.js') }}"></script>
<!-- [Page Specific JS] end -->
<form method="post" action="{{ route('theme.settings') }}">
    {{ csrf_field() }}
    <input type="hidden" name="theme_mode" id="theme_mode" value="{{ $settings['theme_mode'] }}">
    <input type="hidden" name="layout_font" id="layout_font" value="{{ $settings['layout_font'] }}">
    <input type="hidden" name="accent_color" id="accent_color" value="{{ $settings['accent_color'] }}">
    <input type="hidden" name="sidebar_caption" id="sidebar_caption" value="{{ $settings['sidebar_caption'] }}">
    <input type="hidden" name="theme_layout" id="theme_layout" value="{{ $settings['theme_layout'] }}">
    <input type="hidden" name="layout_width" id="layout_width" value="{{ $settings['layout_width'] }}">
    <input type="hidden" name="custom_color" id="custom_color" value="{{ $settings['custom_color'] }}">
    <input type="hidden" name="custom_color_code" id="custom_color_code" value="{{ $settings['custom_color_code'] }}">
    <input type="hidden" name="color_type" id="color_type" value="{{ $settings['color_type'] ?? 'preset' }}">

    <div class="offcanvas border-0 pct-offcanvas offcanvas-end" tabindex="-1" id="offcanvas_pc_layout">
        <div class="offcanvas-header justify-content-between">
            <h5 class="offcanvas-title">{{ __('Theme Settings') }}</h5>
            <div class="d-inline-flex align-items-center gap-2">

                <a type="button" class="avtar avtar-s btn-link-danger btn-pc-default" data-bs-dismiss="offcanvas"
                    aria-label="Close">
                    <i class="ti ti-x f-20"></i>
                </a>
            </div>
        </div>
        <ul class="nav nav-tabs nav-fill pct-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation" data-bs-toggle="tooltip" title="Layout Settings">
                <button class="nav-link active" id="pct-1-tab" data-bs-toggle="tab" data-bs-target="#pct-1-tab-pane"
                    type="button" role="tab" aria-controls="pct-1-tab-pane" aria-selected="true">
                    <i class="ti ti-color-swatch"></i>
                </button>
            </li>
            <li class="nav-item" role="presentation" data-bs-toggle="tooltip" title="Font Settings">
                <button class="nav-link" id="pct-2-tab" data-bs-toggle="tab" data-bs-target="#pct-2-tab-pane"
                    type="button" role="tab" aria-controls="pct-2-tab-pane" aria-selected="false">
                    <i class="ti ti-typography"></i>
                </button>
            </li>
        </ul>
        <div class="pct-body customizer-body">
            <div class="offcanvas-body p-0">
                <div class="tab-content" id="myTabContent">
                    <div class="tab-pane fade show active" id="pct-1-tab-pane" role="tabpanel"
                        aria-labelledby="pct-1-tab" tabindex="0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <div class="pc-dark">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1 me-3">
                                            <h5 class="mb-1">{{ __('Theme Mode') }}</h5>
                                            <p class="text-muted text-sm mb-0">{{ __('Light / Dark / System') }}</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="row g-2 theme-color theme-layout">
                                                <div class="col-4">
                                                    <div class="d-grid">
                                                        <button type="button"
                                                            class="preset-btn btn {{ $settings['theme_mode'] == 'light' ? 'active' : '' }}"
                                                            data-value="true" onclick="layout_change('light');"
                                                            data-bs-toggle="tooltip" title="Light">
                                                            <span class="pc-lay-icon">
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="d-grid">
                                                        <button type="button"
                                                            class="preset-btn btn {{ $settings['theme_mode'] == 'dark' ? 'active' : '' }}"
                                                            data-value="false" onclick="layout_change('dark');"
                                                            data-bs-toggle="tooltip" title="Dark">
                                                            <span class="pc-lay-icon">
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="d-grid">
                                                        <button type="button" class="preset-btn btn "
                                                            data-value="default" onclick="layout_change_default();"
                                                            data-bs-toggle="tooltip"
                                                            title="{{ __("Automatically sets the theme based on user's operating system's color scheme.") }}">
                                                            <span
                                                                class="pc-lay-icon d-flex align-items-center justify-content-center">
                                                                <i class="ph-duotone ph-cpu"></i>
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <h5 class="mb-1">{{ __('Accent color') }}</h5>
                                <p class="text-muted text-sm mb-2">{{ __('Choose your primary theme color') }}</p>
                                <div class="theme-color preset-color">
                                    <a href="#!" data-color-type="preset" data-value="preset-1"
                                        class="color_type {{ $settings['color_type'] == 'preset' && $settings['accent_color'] == 'preset-1' ? 'active' : '' }}"><i
                                            class="ti ti-check"></i></a>
                                    <a href="#!" data-color-type="preset" data-value="preset-2"
                                        class="color_type {{ $settings['color_type'] == 'preset' && $settings['accent_color'] == 'preset-2' ? 'active' : '' }}"><i
                                            class="ti ti-check"></i></a>
                                    <a href="#!" data-color-type="preset" data-value="preset-3"
                                        class="color_type {{ $settings['color_type'] == 'preset' && $settings['accent_color'] == 'preset-3' ? 'active' : '' }}"><i
                                            class="ti ti-check"></i></a>
                                    <a href="#!" data-color-type="preset" data-value="preset-4"
                                        class="color_type {{ $settings['color_type'] == 'preset' && $settings['accent_color'] == 'preset-4' ? 'active' : '' }}"><i
                                            class="ti ti-check"></i></a>
                                    <a href="#!" data-color-type="preset" data-value="preset-5"
                                        class="color_type {{ $settings['color_type'] == 'preset' && $settings['accent_color'] == 'preset-5' ? 'active' : '' }}"><i
                                            class="ti ti-check"></i></a>
                                    <a href="#!" data-color-type="preset" data-value="preset-6"
                                        class="color_type {{ $settings['color_type'] == 'preset' && $settings['accent_color'] == 'preset-6' ? 'active' : '' }}"><i
                                            class="ti ti-check"></i></a>
                                    <input
                                        class="color_type cutom_colorr {{ $settings['color_type'] == 'custom' ? 'active' : '' }}"
                                        data-color-type="custom" data-value="preset-8"
                                        value="{{ $settings['custom_color'] }}" id="colorChange" type="color"
                                        style="border-color: {{ $settings['custom_color_code'] }}; padding:0">
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1 me-3">
                                        <h5 class="mb-1">{{ __('Sidebar Caption') }}</h5>
                                        <p class="text-muted text-sm mb-0">{{ __('Caption Hide / Show') }}</p>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <div class="row g-2 theme-color theme-nav-caption">
                                            <div class="col-6">
                                                <div class="d-grid">
                                                    <button type="button"
                                                        class="preset-btn btn {{ $settings['sidebar_caption'] == 'true' ? 'active' : '' }}"
                                                        data-value="true" onclick="layout_caption_change('true');"
                                                        data-bs-toggle="tooltip" title="Caption Show">
                                                        <span class="pc-lay-icon">
                                                            <span></span>
                                                            <span></span>
                                                            <span>
                                                                <span></span>
                                                                <span></span>
                                                            </span>
                                                            <span></span>
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="d-grid">
                                                    <button type="button"
                                                        class="preset-btn btn {{ $settings['sidebar_caption'] == 'false' ? 'active' : '' }}"
                                                        data-value="false" onclick="layout_caption_change('false');"
                                                        data-bs-toggle="tooltip" title="Caption Hide">
                                                        <span class="pc-lay-icon">
                                                            <span></span>
                                                            <span></span>
                                                            <span>
                                                                <span></span>
                                                                <span></span>
                                                            </span>
                                                            <span></span>
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="pc-rtl">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1 me-3">
                                            <h5 class="mb-1">{{ __('Theme Layout') }}</h5>
                                            <p class="text-muted text-sm">{{ __('LTR/RTL') }}</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="row g-2 theme-color theme-direction">
                                                <div class="col-6">
                                                    <div class="d-grid">
                                                        <button type="button"
                                                            class="preset-btn btn {{ $settings['theme_layout'] == 'ltr' ? 'active' : '' }}"
                                                            data-value="false" onclick="layout_rtl_change('false');"
                                                            data-bs-toggle="tooltip" title="LTR">
                                                            <span class="pc-lay-icon">
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="d-grid">
                                                        <button type="button"
                                                            class="preset-btn btn {{ $settings['theme_layout'] == 'rtl' ? 'active' : '' }}"
                                                            data-value="true" onclick="layout_rtl_change('true');"
                                                            data-bs-toggle="tooltip" title="RTL">
                                                            <span class="pc-lay-icon">
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="pc-container-width">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1 me-3">
                                            <h5 class="mb-1">{{ __('Layout Width') }}</h5>
                                            <p class="text-muted text-sm">{{ __('Full / Fixed width') }}</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="row g-2 theme-color theme-container">
                                                <div class="col-6">
                                                    <div class="d-grid">
                                                        <button type="button"
                                                            class="preset-btn btn {{ $settings['layout_width'] == 'false' ? 'active' : '' }}"
                                                            data-value="false" onclick="change_box_container('false')"
                                                            data-bs-toggle="tooltip" title="Full Width">
                                                            <span class="pc-lay-icon">
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                                <span><span></span></span>
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="d-grid">
                                                        <button type="button"
                                                            class="preset-btn btn {{ $settings['layout_width'] == 'true' ? 'active' : '' }}"
                                                            data-value="true" onclick="change_box_container('true')"
                                                            data-bs-toggle="tooltip" title="Fixed Width">
                                                            <span class="pc-lay-icon">
                                                                <span></span>
                                                                <span></span>
                                                                <span></span>
                                                                <span>
                                                                    <span></span>
                                                                </span>
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <div class="tab-pane fade" id="pct-2-tab-pane" role="tabpanel" aria-labelledby="pct-2-tab"
                        tabindex="0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <h5 class="mb-1">{{ __('Font Style') }}</h5>
                                <p class="text-muted text-sm">{{ __('Choose theme font') }}</p>
                                <div class="theme-color theme-font-style">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="layout_font"
                                            id="layoutfontSarabun"
                                            {{ in_array($settings['layout_font'] ?? 'Sarabun', ['Sarabun', 'Roboto', 'Poppins', 'Inter'], true) ? 'checked' : '' }}
                                            value="Sarabun"
                                            onclick="font_change('Sarabun')" />
                                        <label class="form-check-label"
                                            for="layoutfontSarabun">{{ __('Sarabun (Thai Sarabun)') }}</label>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>

            </div>
            <div class="d-grid">
                <button class="btn btn-secondary">{{ __('Save Settings') }}</button>
            </div>
        </div>
    </div>
</form>

<script>
    var successImg = '{{ asset('assets/images/notification/ok-48.png') }}';
    var errorImg = '{{ asset('assets/images/notification/high_priority-48.png') }}';
    var dataTableTexts = {!! json_encode(collect([
        'search' => 'ค้นหา:',
        'emptyTable' => 'ยังไม่มีข้อมูลในตาราง',
        'zeroRecords' => 'ไม่พบข้อมูลที่ตรงกับการค้นหา',
        'info' => 'แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ',
        'infoEmpty' => 'แสดง 0 ถึง 0 จาก 0 รายการ',
        'infoFiltered' => '(กรองจากทั้งหมด _MAX_ รายการ)',
        'lengthMenu' => 'แสดง _MENU_ รายการ',
        'loadingRecords' => 'กำลังโหลดข้อมูล...',
        'processing' => 'กำลังประมวลผล...',
        'first' => 'หน้าแรก',
        'last' => 'หน้าสุดท้าย',
        'next' => 'ถัดไป',
        'previous' => 'ก่อนหน้า',
        'copy' => 'คัดลอก',
        'csv' => 'ส่งออก CSV',
        'excel' => 'ส่งออก Excel',
        'print' => 'พิมพ์',
        'columns' => 'เลือกคอลัมน์',
    ])->map(fn ($text) => __($text)), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
    // แถว "ไม่มีข้อมูล" ที่รวมช่องทำให้ DataTables ล้มทั้งตาราง เอาออกก่อนแล้วให้ DataTables แสดงข้อความเดิมแทน
    $('.basic-datatable, .advance-datatable, .advance-datatable-laravel-page').each(function () {
        var rows = this.tBodies.length ? this.tBodies[0].rows : [];
        if (rows.length === 1 && rows[0].cells.length === 1 && rows[0].cells[0].colSpan > 1) {
            this.dataset.emptyMessage = rows[0].cells[0].textContent.trim();
            rows[0].remove();
        }
    });
    $(document).on('preInit.dt', function (event, settings) {
        var message = settings.nTable && settings.nTable.dataset.emptyMessage;
        if (message) settings.oLanguage.sEmptyTable = $('<i>').text(message).html();
    });
    var custom_color = '{{ asset('assets/css/custom-color.css') }}';
    var style_preset = '{{ asset('assets/css/style-preset.css') }}';
</script>
<script src="{{ asset('js/custom.js') }}?v={{ file_exists(public_path('js/custom.js')) ? filemtime(public_path('js/custom.js')) : time() }}"></script>
<script src="{{ asset('js/theme-color.js') }}"></script>
<script src="{{ asset('js/sys-header-offset.js') }}?v={{ file_exists(public_path('js/sys-header-offset.js')) ? filemtime(public_path('js/sys-header-offset.js')) : time() }}"></script>
<script src="{{ asset('js/anupol-responsive.js') }}?v={{ file_exists(public_path('js/anupol-responsive.js')) ? filemtime(public_path('js/anupol-responsive.js')) : time() }}"></script>
@stack('script-page')
@if (file_exists(public_path('js/backend-font.js')))
    <script src="{{ asset('js/backend-font.js') }}?v={{ filemtime(public_path('js/backend-font.js')) }}"></script>
@endif
@if ($statusMessage = Session::get('success'))
    <script>
        notifier.show('{{ __('สำเร็จ') }}', {!! json_encode($statusMessage, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}, 'success',
            successImg, 4000);
    </script>
@endif
@if ($statusMessage = Session::get('error'))
    <script>
        notifier.show('{{ __('เกิดข้อผิดพลาด') }}', {!! json_encode($statusMessage, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}, 'error',
            errorImg, 4000);
    </script>
@endif
@if ($statusMessage = Session::get('warning'))
    <script>
        notifier.show('แจ้งเตือน', {!! json_encode($statusMessage, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}, 'error',
            errorImg, 8000);
    </script>
@endif

@include('partials.void-reason-modal')
<script>
    (function () {
        'use strict';
        if (window.__voidReasonModalInit) {
            return;
        }
        window.__voidReasonModalInit = true;

        var pendingForm = null;

        function getModal() {
            return document.getElementById('voidReasonModal');
        }

        function getTextarea() {
            return document.getElementById('voidReasonInput');
        }

        function showError(show) {
            var textarea = getTextarea();
            var error = document.getElementById('voidReasonError');
            if (!textarea || !error) {
                return;
            }
            textarea.classList.toggle('is-invalid', show);
            error.classList.toggle('d-none', !show);
        }

        function isVoidForm(form) {
            if (!form || form.tagName !== 'FORM') {
                return false;
            }
            if (form.hasAttribute('data-void-inline')) {
                return false;
            }
            if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') {
                return false;
            }
            if (form.classList.contains('js-void-form')) {
                return true;
            }
            return (form.getAttribute('action') || '').indexOf('/void') !== -1;
        }

        function submitWithReason(form, reason) {
            var input = form.querySelector('input[name="reason"]');
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'reason';
                form.appendChild(input);
            }
            input.value = reason;
            form.setAttribute('data-void-confirmed', '1');
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }

        function openFor(form) {
            var modal = getModal();
            if (!modal || typeof bootstrap === 'undefined') {
                // Fallback so the reason is never silently lost.
                var reason = window.prompt(@json(__('กรุณาระบุเหตุผลการยกเลิก')));
                if (reason !== null && reason.trim() !== '') {
                    submitWithReason(form, reason.trim());
                }
                return;
            }
            pendingForm = form;
            var textarea = getTextarea();
            if (textarea) {
                textarea.value = '';
            }
            showError(false);
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }

        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!isVoidForm(form)) {
                return;
            }
            if (form.getAttribute('data-void-confirmed') === '1') {
                return;
            }
            event.preventDefault();
            openFor(form);
        }, true);

        document.addEventListener('click', function (event) {
            if (!event.target || typeof event.target.closest !== 'function') {
                return;
            }
            var trigger = event.target.closest('.js-void-form .confirm_dialog, .js-void-form [data-void-trigger]');
            if (!trigger) {
                return;
            }
            var form = trigger.closest('form');
            if (!isVoidForm(form)) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            openFor(form);
        }, true);

        function stripLegacyConfirm() {
            document.querySelectorAll('form.js-void-form .confirm_dialog').forEach(function (el) {
                el.classList.remove('confirm_dialog');
                el.setAttribute('data-void-trigger', '1');
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', stripLegacyConfirm);
        } else {
            stripLegacyConfirm();
        }

        document.addEventListener('click', function (event) {
            if (!event.target || event.target.id !== 'voidReasonConfirm') {
                return;
            }
            var textarea = getTextarea();
            var reason = textarea ? textarea.value.trim() : '';
            if (reason === '' || !pendingForm) {
                showError(true);
                return;
            }
            var form = pendingForm;
            pendingForm = null;
            var modal = getModal();
            if (modal && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modal).hide();
            }
            submitWithReason(form, reason);
        });
    })();
</script>

