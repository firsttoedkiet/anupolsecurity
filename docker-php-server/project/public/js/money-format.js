/**
 * รูปแบบตัวเลขเงินกลางของหน้าเว็บ: 100,000.00
 *
 * ช่องกรอกเงินให้ใส่ data-money-input ช่องจะแสดงลูกน้ำเมื่อออกจากช่อง และเอาออกเมื่อกลับเข้าไปแก้
 * โค้ดที่อ่าน input.value หรือ $(input).val() และข้อมูลที่ส่งไปเซิร์ฟเวอร์ได้ตัวเลขที่ไม่มีลูกน้ำเสมอ
 */
(function (window, document) {
    'use strict';

    if (window.AnupolMoney) return;

    var SELECTOR = 'input[data-money-input]';
    var nativeValue = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value');

    function strip(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[,\s฿]|บาท/g, '');
    }

    function parse(value) {
        var number = Number(strip(value));
        return Number.isFinite(number) ? number : 0;
    }

    function format(value, decimals) {
        var digits = decimals === undefined ? 2 : decimals;
        return new Intl.NumberFormat('en-US', {
            minimumFractionDigits: digits,
            maximumFractionDigits: digits
        }).format(parse(value));
    }

    /** ค่าว่างและข้อความที่ไม่ใช่ตัวเลขคงไว้ ให้ผู้ใช้เห็นและแก้เอง */
    function display(value) {
        var raw = strip(value);
        return raw === '' || !Number.isFinite(Number(raw)) ? raw : format(raw);
    }

    function show(input, value) {
        nativeValue.set.call(input, value);
    }

    /** ช่องเปลี่ยนจาก type="number" เป็นข้อความ จึงต้องตรวจ min และ max เอง */
    function validate(input) {
        var raw = strip(nativeValue.get.call(input));
        var number = Number(raw);
        var min = input.getAttribute('min');
        var max = input.getAttribute('max');
        var message = '';
        if (raw !== '') {
            if (!Number.isFinite(number)) message = 'กรุณากรอกตัวเลข';
            else if (min !== null && min !== '' && number < Number(min)) message = 'ต้องไม่น้อยกว่า ' + format(min);
            else if (max !== null && max !== '' && number > Number(max)) message = 'ต้องไม่เกิน ' + format(max);
        }
        input.setCustomValidity(message);
    }

    function attach(input) {
        if (input.anupolMoney) return;
        input.anupolMoney = true;

        var initial = nativeValue.get.call(input);
        if (input.type === 'number') input.type = 'text';
        input.setAttribute('inputmode', 'decimal');
        input.setAttribute('autocomplete', 'off');

        Object.defineProperty(input, 'value', {
            configurable: true,
            enumerable: true,
            get: function () { return strip(nativeValue.get.call(input)); },
            set: function (value) {
                show(input, document.activeElement === input && !input.readOnly ? strip(value) : display(value));
                validate(input);
            }
        });

        input.addEventListener('focus', function () {
            if (!input.readOnly) show(input, strip(nativeValue.get.call(input)));
        });
        input.addEventListener('input', function () {
            var text = nativeValue.get.call(input);
            var allowsNegative = !(Number(input.getAttribute('min')) >= 0 && input.hasAttribute('min'));
            var clean = strip(text).replace(allowsNegative ? /[^\d.-]/g : /[^\d.]/g, '')
                .replace(/(?!^)-/g, '')
                .replace(/(\..*)\./g, '$1');
            if (clean !== text) show(input, clean);
            validate(input);
        });
        input.addEventListener('blur', function () {
            show(input, display(nativeValue.get.call(input)));
            validate(input);
        });

        show(input, document.activeElement === input ? strip(initial) : display(initial));
        validate(input);
    }

    function scan(root) {
        if (root.nodeType !== 1 && root.nodeType !== 9) return;
        if (root.nodeType === 1 && root.matches(SELECTOR)) attach(root);
        root.querySelectorAll(SELECTOR).forEach(attach);
    }

    // ครอบคลุมทั้งกดส่งฟอร์ม form.submit() และ new FormData(form)
    document.addEventListener('formdata', function (event) {
        var names = {};
        Array.prototype.forEach.call(event.target.elements, function (input) {
            if (input.anupolMoney && input.name && !input.disabled) names[input.name] = true;
        });
        Object.keys(names).forEach(function (name) {
            var values = event.formData.getAll(name);
            event.formData.delete(name);
            values.forEach(function (value) { event.formData.append(name, strip(value)); });
        });
    }, true);

    window.AnupolMoney = { format: format, parse: parse, attach: attach };

    scan(document);
    // แถวที่เพิ่มภายหลังและฟอร์มที่โหลดในหน้าต่าง modal
    new MutationObserver(function (records) {
        records.forEach(function (record) { record.addedNodes.forEach(scan); });
    }).observe(document.documentElement, { childList: true, subtree: true });
})(window, document);
