<style>
    .notif-item { opacity: .6; }
    .notif-item.is-unread { opacity: 1; }
    .notif-item.is-unread .notif-title { font-weight: 600; }
    .notif-warn { box-shadow: inset 3px 0 #ffc107; }
    .notif-critical { box-shadow: inset 3px 0 #dc3545; }
    .notif-dot { display: none; width: 8px; height: 8px; margin-right: 4px; border-radius: 50%; background: #dc3545; }
    .notif-item.is-unread .notif-dot { display: inline-block; }
    .notif-item:not(.is-unread) .notif-mark { display: none; }
</style>
<script>
    // ฟังที่ document เพราะหน้าพิมพ์เขียน body ใหม่ ถ้าส่งแบบนี้ไม่ได้จะส่งฟอร์มปกติแทน
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var action = form.getAttribute && form.getAttribute('data-notif-action');
        if (!action) {
            return;
        }
        event.preventDefault();
        fetch(form.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
            credentials: 'same-origin'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('notification request failed');
            }
            return response.json();
        }).then(function (data) {
            var unread = Number(data.unread_count) || 0;
            if (action === 'clear') {
                document.querySelectorAll('.pc-header .notif-item:not(.is-unread)').forEach(function (item) { item.remove(); });
            } else {
                var id = action === 'read' ? form.closest('.notif-item').getAttribute('data-notif-id') : null;
                document.querySelectorAll('.notif-item' + (id ? '[data-notif-id="' + id + '"]' : '')).forEach(function (item) {
                    item.classList.remove('is-unread');
                });
            }
            document.querySelectorAll('.js-notif-badge').forEach(function (badge) {
                badge.textContent = unread > 99 ? '99+' : unread;
                badge.classList.toggle('d-none', unread === 0);
            });
            document.querySelectorAll('[data-notif-action="read-all"]').forEach(function (el) {
                el.classList.toggle('d-none', unread === 0);
            });
            document.querySelectorAll('.js-notif-list').forEach(function (list) {
                list.querySelector('.js-notif-empty').classList.toggle('d-none', list.querySelector('.notif-item') !== null);
            });
        }).catch(function () {
            form.submit();
        });
    });
</script>
