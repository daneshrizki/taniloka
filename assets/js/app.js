/* TaniLoka - perilaku umum. Tanpa skrip inline (kebijakan CSP). */
(function () {
    'use strict';

    // Buka/tutup sidebar di layar kecil.
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (el) {
        el.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    });

    // Konfirmasi sebelum mengirim formulir berbahaya (hapus, batalkan, dsb.).
    document.addEventListener('submit', function (ev) {
        var f = ev.target;
        var msg = f.getAttribute && f.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            ev.preventDefault();
        }
    });

    // Struk: tinggi kertas gulungan (58/80 mm) dihitung dari isi struk supaya tidak ada sisa kertas kosong.
    var fitRoll = function () {
        var el = document.querySelector('.tl-struk[data-roll]');
        var st = document.getElementById('tl-page-size');
        if (!el || !st) { return; }
        var cs = window.getComputedStyle(el);
        var px = el.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
        var w = parseInt(el.getAttribute('data-w'), 10);
        var m = parseInt(el.getAttribute('data-m'), 10);
        var h = Math.max(40, Math.ceil(px * 25.4 / 96) + 2 * m + 4);
        st.textContent = '@page { size: ' + w + 'mm ' + h + 'mm; margin: 0; }';
    };
    fitRoll();
    window.addEventListener('beforeprint', fitRoll);
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fitRoll); }

    // Tombol cetak.
    document.querySelectorAll('[data-print]').forEach(function (el) {
        el.addEventListener('click', function () { fitRoll(); window.print(); });
    });

    // Pilihan ukuran kertas: kirim otomatis saat diganti (tombol "Terapkan" hanya untuk tanpa JavaScript).
    document.querySelectorAll('[data-js-hide]').forEach(function (el) { el.hidden = true; });
    document.querySelectorAll('select[data-autosubmit]').forEach(function (sel) {
        sel.addEventListener('change', function () { if (sel.form) { sel.form.submit(); } });
    });

    // Daftar: ganti isian "Nama usaha" / "Kode toko" sesuai peran.
    var roleInputs = document.querySelectorAll('input[name="role"][data-role-toggle]');
    if (roleInputs.length) {
        var apply = function () {
            var role = 'owner';
            roleInputs.forEach(function (r) { if (r.checked) { role = r.value; } });
            document.querySelectorAll('[data-for-role]').forEach(function (box) {
                var on = box.getAttribute('data-for-role') === role;
                box.hidden = !on;
                box.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });
            });
        };
        roleInputs.forEach(function (r) { r.addEventListener('change', apply); });
        apply();
    }

    // Otomatis kirim formulir filter bila <select data-autosubmit> berubah.
    document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () { s.form.submit(); });
    });
})();
