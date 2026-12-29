/* SYS-18 (7.3): แถบ breadcrumb ถูก navbar.m.fixed บังบนมือถือ
   — theme จิ้ม top ของ .pc-container ค่าคงที่ (58/80px) แต่ navbar
   จริง wrap ได้หลายแถว (วัดได้ 60–168px แล้วแต่กว้างจอ/font)
   → sync top จากความสูงจริงของ .pc-header ทุกครั้งที่ layout เปลี่ยน
   หมายเหตุ: ไม่แก้บนหน้า print (มี @media print ใน sys-layout-fixes.css) */
(function () {
    'use strict';

    function sync() {
        var header = document.querySelector('.pc-header');
        var container = document.querySelector('.pc-container');
        if (!header || !container) {
            return;
        }
        var h = Math.round(header.getBoundingClientRect().height);
        if (h > 0) {
            container.style.top = h + 'px';
            // container เลื่อนลงด้วย top โดยไม่ดัน footer ลงตาม จึงต้องเว้นเหนือ footer เท่ากัน
            // ไม่งั้น footer ทับปุ่มท้ายหน้าบนมือถือ
            var footer = document.querySelector('.pc-footer');
            if (footer) {
                footer.style.marginTop = h + 'px';
            }
        }
    }

    function init() {
        sync();
        window.addEventListener('resize', sync);
        var header = document.querySelector('.pc-header');
        if (header && window.ResizeObserver) {
            new ResizeObserver(sync).observe(header);
        }
        // font/ไอคอนโหลดช้าทีหลัง → sync ซักสองจังหวะกัน offset ค้าง
        setTimeout(sync, 300);
        setTimeout(sync, 1500);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
