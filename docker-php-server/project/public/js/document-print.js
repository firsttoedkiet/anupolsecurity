/**
 * ปุ่ม .print ของหน้าเอกสาร พิมพ์เฉพาะ #document-print ด้วย window.print() โดยไม่สลับ HTML ของหน้า
 * ปุ่มและฟอร์มในหน้าจึงยังทำงานหลังพิมพ์ และ Ctrl+P ได้ผลเดียวกัน
 */
(function () {
    'use strict';

    var root = document.getElementById('document-print');
    if (!root) return;

    var hidden = [];
    var title = document.title;

    window.addEventListener('beforeprint', function () {
        for (var node = root; node.parentElement && node !== document.body; node = node.parentElement) {
            Array.prototype.forEach.call(node.parentElement.children, function (sibling) {
                if (sibling !== node && !/^(STYLE|SCRIPT|LINK)$/.test(sibling.tagName) && !sibling.classList.contains('d-print-none')) {
                    sibling.classList.add('d-print-none');
                    hidden.push(sibling);
                }
            });
        }
        title = document.title;
        document.title = root.getAttribute('data-filename') || title;
    });

    window.addEventListener('afterprint', function () {
        hidden.splice(0).forEach(function (node) { node.classList.remove('d-print-none'); });
        document.title = title;
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.print')) return;
        event.preventDefault();
        var ready = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
        ready.then(function () { window.print(); });
    });
})();
