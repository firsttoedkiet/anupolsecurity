/* Feedback #9: ตารางที่กว้างเกินจอและยังไม่มีกรอบเลื่อน ให้ครอบ .table-responsive เอง
   ครอบเฉพาะตารางที่ล้นจริง เพราะกรอบเลื่อนจะตัดเมนูแบบ dropdown ในตาราง
   ข้ามได้ด้วยคลาส no-auto-responsive ที่ตารางหรือกล่องที่ครอบอยู่ */
(function () {
    'use strict';

    function hasScroller(table) {
        for (var el = table.parentElement; el && !el.matches('.pc-content, .modal'); el = el.parentElement) {
            if (el.matches('table, .table-responsive, .no-auto-responsive') || /auto|scroll/.test(getComputedStyle(el).overflowX)) {
                return true;
            }
        }
        return false;
    }

    function wrapWideTables() {
        document.querySelectorAll('.pc-content table, .modal.show table').forEach(function (table) {
            var parent = table.parentElement;
            if (!parent.clientWidth || table.matches('.no-auto-responsive') || table.offsetWidth <= parent.clientWidth + 1 || hasScroller(table)) {
                return;
            }
            var box = document.createElement('div');
            box.className = 'table-responsive';
            parent.insertBefore(box, table);
            box.appendChild(table);
        });
    }

    var timer;
    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(wrapWideTables, 150);
    }

    window.addEventListener('load', schedule);
    window.addEventListener('resize', schedule);
    ['shown.bs.modal', 'shown.bs.tab', 'shown.bs.collapse'].forEach(function (name) {
        document.addEventListener(name, schedule);
    });
    // เนื้อหา modal โหลดตามมาทีหลังด้วย ajax
    if (window.jQuery) {
        window.jQuery(document).on('ajaxComplete', schedule);
    }
})();
