{{-- เพิ่มหมวดหมู่ในฟอร์มเดียวกัน ช่องกรอกไม่มี name จึงไม่ถูกส่งไปกับฟอร์มหลัก --}}
@if (Gate::check('create stock category') || Gate::check('create stock'))
    <div class="js-quick-category mt-1" data-url="{{ route('stock-category.quick-store') }}" data-error="{{ __('เกิดข้อผิดพลาด') }}">
        <button type="button" class="btn btn-link btn-sm p-0" data-quick-category="toggle" aria-expanded="false">+ {{ __('เพิ่มหมวดหมู่') }}</button>
        <div class="border rounded-3 p-2 mt-1" data-quick-category="panel" hidden>
            <input type="text" class="form-control form-control-sm" maxlength="255" data-quick-category="name" placeholder="{{ __('ชื่อหมวดหมู่ใหม่') }}" aria-label="{{ __('ชื่อหมวดหมู่ใหม่') }}">
            <label class="form-check mt-2 mb-2">
                <input type="checkbox" class="form-check-input" data-quick-category="size">
                <span class="form-check-label">{{ __('มีขนาดให้เลือก') }}</span>
            </label>
            <select class="form-control form-select form-select-sm mb-2" data-quick-category="scope" aria-label="{{ __('ใช้เบิกในใบประเภท') }}">
                @foreach (\App\Models\StockCategory::$equipmentScopes as $scopeKey => $scopeLabel)
                    <option value="{{ $scopeKey }}">{{ __($scopeLabel) }}</option>
                @endforeach
            </select>
            <div class="text-danger small mb-2" data-quick-category="error" role="alert" hidden></div>
            <button type="button" class="btn btn-sm btn-secondary" data-quick-category="save">{{ __('บันทึกหมวดหมู่') }}</button>
        </div>
    </div>
    <script>
        // โหลดซ้ำได้ทุกครั้งที่เปิด modal จึงผูก event ครั้งเดียว
        if (!window.quickCategoryReady) {
            window.quickCategoryReady = true;
            (function () {
                function part(box, name) { return box.querySelector('[data-quick-category="' + name + '"]'); }
                function save(box) {
                    var button = part(box, 'save'), error = part(box, 'error'), body = new FormData();
                    if (button.disabled) { return; }
                    body.append('name', part(box, 'name').value);
                    body.append('show_size', part(box, 'size').checked ? 1 : 0);
                    body.append('equipment_scope', part(box, 'scope').value);
                    button.disabled = true;
                    error.hidden = true;
                    fetch(box.dataset.url, {
                        method: 'POST', body: body, credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                    }).then(function (response) {
                        return response.json().then(function (data) {
                            if (!response.ok || !data.success) { throw new Error(data.message || box.dataset.error); }
                            return data.category;
                        });
                    }).then(function (category) {
                        var $form = $(box).closest('form'), $select = $form.find('[name="category_id"]');
                        var map = $form.data('category-show-size') || window.categoryShowSize;
                        if (map) { map[category.id] = category.show_size; }
                        $select.append(new Option(category.name, category.id, true, true)).trigger('change');
                        part(box, 'name').value = '';
                        part(box, 'size').checked = false;
                        part(box, 'panel').hidden = true;
                        part(box, 'toggle').setAttribute('aria-expanded', 'false');
                    }).catch(function (e) {
                        error.textContent = e instanceof SyntaxError ? box.dataset.error : e.message;
                        error.hidden = false;
                    }).finally(function () { button.disabled = false; });
                }
                document.addEventListener('click', function (event) {
                    var trigger = event.target.closest('[data-quick-category="toggle"], [data-quick-category="save"]');
                    if (!trigger) { return; }
                    var box = trigger.closest('.js-quick-category');
                    if (trigger.dataset.quickCategory === 'save') { return save(box); }
                    var panel = part(box, 'panel');
                    panel.hidden = !panel.hidden;
                    trigger.setAttribute('aria-expanded', String(!panel.hidden));
                    if (!panel.hidden) { part(box, 'name').focus(); }
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' && event.target.matches('[data-quick-category="name"], [data-quick-category="size"]')) {
                        event.preventDefault();
                        save(event.target.closest('.js-quick-category'));
                    }
                });
            })();
        }
    </script>
@endif
