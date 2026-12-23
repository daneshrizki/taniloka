/* Pratinjau stok setelah penyesuaian. */
(function () {
    'use strict';
    var form = document.getElementById('adjust-form');
    if (!form) { return; }
    var current = parseInt(form.getAttribute('data-stock'), 10) || 0;
    var unit = form.getAttribute('data-unit') || '';
    var qty = document.getElementById('qty');
    var box = document.getElementById('preview');
    var label = document.getElementById('qty-label');
    var labels = { tambah: 'Jumlah yang ditambahkan', kurangi: 'Jumlah yang dikurangi', atur: 'Stok hasil hitung' };

    function fmt(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }

    function update() {
        var mode = 'tambah';
        form.querySelectorAll('input[name="mode"]').forEach(function (r) { if (r.checked) { mode = r.value; } });
        label.textContent = labels[mode];
        var raw = qty.value.replace(/[.\s]/g, '');
        var n = /^\d{1,9}$/.test(raw) ? parseInt(raw, 10) : null;
        box.classList.remove('bad');
        if (n === null) {
            box.textContent = 'Stok setelah penyesuaian: ' + fmt(current) + ' ' + unit;
            return;
        }
        var next = mode === 'tambah' ? current + n : (mode === 'kurangi' ? current - n : n);
        if (next < 0) {
            box.classList.add('bad');
            box.textContent = 'Stok tidak boleh minus. Stok saat ini ' + fmt(current) + ' ' + unit + '.';
            return;
        }
        box.textContent = 'Stok setelah penyesuaian: ' + fmt(next) + ' ' + unit;
    }

    qty.addEventListener('input', update);
    form.querySelectorAll('input[name="mode"]').forEach(function (r) { r.addEventListener('change', update); });
    update();
})();
