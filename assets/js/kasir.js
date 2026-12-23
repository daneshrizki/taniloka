/* TaniLoka - halaman kasir: keranjang, pembayaran, dan penyimpanan transaksi. */
(function () {
    'use strict';
    var root = document.getElementById('kasir');
    if (!root) { return; }

    var csrf = root.getAttribute('data-csrf');
    var token = root.getAttribute('data-token');
    var endpoint = root.getAttribute('data-endpoint');
    var cards = Array.prototype.slice.call(root.querySelectorAll('.tl-prod'));
    var catalog = {};
    cards.forEach(function (c) {
        catalog[c.getAttribute('data-id')] = {
            id: parseInt(c.getAttribute('data-id'), 10),
            name: c.getAttribute('data-name'),
            price: parseInt(c.getAttribute('data-price'), 10),
            stock: parseInt(c.getAttribute('data-stock'), 10),
            unit: c.getAttribute('data-unit'),
            el: c
        };
    });

    var cart = {};          // id -> jumlah
    var saving = false;

    var elLines = document.getElementById('cart-lines');
    var elTotal = document.getElementById('cart-total');
    var btnPay = document.getElementById('btn-pay');
    var btnClear = document.getElementById('btn-clear');
    var payCard = document.getElementById('pay-card');
    var elSummary = document.getElementById('pay-summary');
    var elPaid = document.getElementById('paid');
    var elChange = document.getElementById('change');
    var elErr = document.getElementById('pay-err');
    var btnSave = document.getElementById('btn-save');
    var btnBack = document.getElementById('btn-back');
    var mbar = document.getElementById('mbar');
    var mbarCount = document.getElementById('mbar-count');
    var mbarTotal = document.getElementById('mbar-total');
    var cartCard = document.getElementById('cart-card');

    function rp(n) { return 'Rp ' + String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    function total() {
        var t = 0;
        Object.keys(cart).forEach(function (id) { t += catalog[id].price * cart[id]; });
        return t;
    }
    function paidValue() {
        var d = elPaid.value.replace(/\D/g, '');
        return d === '' ? 0 : parseInt(d, 10);
    }
    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) { n.className = cls; }
        if (text !== undefined) { n.textContent = text; }
        return n;
    }

    function change(id, delta) {
        var p = catalog[id];
        var next = (cart[id] || 0) + delta;
        if (next > p.stock) {
            elErr.textContent = '';
            window.alert('Stok ' + p.name + ' hanya ' + p.stock + ' ' + p.unit + '.');
            return;
        }
        if (next <= 0) { delete cart[id]; } else { cart[id] = next; }
        render();
    }

    function render() {
        var ids = Object.keys(cart);
        elLines.textContent = '';
        if (!ids.length) {
            elLines.appendChild(el('div', 'tl-cart-empty', 'Keranjang masih kosong.'));
        }
        ids.forEach(function (id) {
            var p = catalog[id];
            var line = el('div', 'tl-cart-line');
            var info = el('div', 'info');
            info.appendChild(el('b', '', p.name));
            info.appendChild(el('small', '', rp(p.price) + ' × ' + cart[id] + ' = ' + rp(p.price * cart[id])));
            var qty = el('div', 'tl-qty');
            var minus = el('button', '', '−'); minus.type = 'button'; minus.setAttribute('aria-label', 'Kurangi ' + p.name);
            minus.addEventListener('click', function () { change(id, -1); });
            var plus = el('button', '', '+'); plus.type = 'button'; plus.setAttribute('aria-label', 'Tambah ' + p.name);
            plus.addEventListener('click', function () { change(id, 1); });
            qty.appendChild(minus); qty.appendChild(el('span', '', String(cart[id]))); qty.appendChild(plus);
            line.appendChild(info); line.appendChild(qty);
            elLines.appendChild(line);
        });
        elTotal.textContent = rp(total());
        var nItems = 0;
        ids.forEach(function (id) { nItems += cart[id]; });
        mbar.hidden = !ids.length;
        mbarCount.textContent = nItems + ' barang';
        mbarTotal.textContent = rp(total());
        btnPay.disabled = !ids.length || saving;
        btnClear.disabled = !ids.length || saving;

        cards.forEach(function (c) {
            var id = c.getAttribute('data-id');
            var p = catalog[id];
            var n = cart[id] || 0;
            c.querySelector('[data-incart]').textContent = n > 0 ? 'Dalam keranjang: ' + n : '';
            c.classList.toggle('in-cart', n > 0);
            var add = c.querySelector('[data-add]');
            if (p.stock > 0) { add.disabled = n >= p.stock || saving; }
        });
        if (!ids.length && !payCard.hidden) { closePay(); }
        if (!payCard.hidden) { renderPay(); }
    }

    function renderPay() {
        elSummary.textContent = '';
        Object.keys(cart).forEach(function (id) {
            var p = catalog[id];
            var row = el('div');
            row.appendChild(el('span', '', cart[id] + ' × ' + p.name));
            row.appendChild(el('span', '', rp(p.price * cart[id])));
            elSummary.appendChild(row);
        });
        var t = el('div'); t.style.fontWeight = '700';
        t.appendChild(el('span', '', 'Total'));
        t.appendChild(el('span', '', rp(total())));
        elSummary.appendChild(t);
        updateChange();
    }

    function updateChange() {
        var diff = paidValue() - total();
        elChange.className = diff >= 0 ? 'ok' : 'bad';
        elChange.textContent = diff >= 0 ? rp(diff) : 'Kurang ' + rp(-diff);
        btnSave.disabled = saving || diff < 0 || total() <= 0;
    }

    function openPay() {
        if (!Object.keys(cart).length) { return; }
        payCard.hidden = false;
        elErr.textContent = '';
        renderPay();
        elPaid.focus();
        if (payCard.scrollIntoView) { payCard.scrollIntoView({ block: 'nearest' }); }
    }
    function closePay() { payCard.hidden = true; elPaid.value = ''; elErr.textContent = ''; }

    cards.forEach(function (c) {
        c.querySelector('[data-add]').addEventListener('click', function () {
            change(c.getAttribute('data-id'), 1);
        });
    });

    document.getElementById('mbar-go').addEventListener('click', function () {
        if (cartCard.scrollIntoView) { cartCard.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    });
    btnPay.addEventListener('click', openPay);
    btnBack.addEventListener('click', closePay);
    btnClear.addEventListener('click', function () { cart = {}; render(); });

    elPaid.addEventListener('input', function () {
        var d = elPaid.value.replace(/\D/g, '').slice(0, 10);
        elPaid.value = d === '' ? '' : String(parseInt(d, 10)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        updateChange();
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-quick]'), function (b) {
        b.addEventListener('click', function () {
            var v = b.getAttribute('data-quick');
            var n = v === 'pas' ? total() : parseInt(v, 10);
            elPaid.value = String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            updateChange();
        });
    });

    var cari = document.getElementById('cari');
    var noresult = document.getElementById('noresult');
    cari.addEventListener('input', function () {
        var q = cari.value.trim().toLowerCase();
        var shown = 0;
        cards.forEach(function (c) {
            var ok = q === '' || c.getAttribute('data-search').indexOf(q) !== -1;
            c.hidden = !ok;
            if (ok) { shown++; }
        });
        noresult.hidden = shown > 0 || cards.length === 0;
    });

    btnSave.addEventListener('click', function () {
        if (saving) { return; }
        var items = Object.keys(cart).map(function (id) { return { id: parseInt(id, 10), qty: cart[id] }; });
        if (!items.length || paidValue() < total()) { return; }
        saving = true;
        btnSave.disabled = true;
        btnSave.textContent = 'Menyimpan...';
        elErr.textContent = '';
        fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ token: token, items: items, paid: paidValue() })
        }).then(function (r) {
            return r.json().catch(function () { return { ok: false, error: 'Respons server tidak dikenali.' }; });
        }).then(function (d) {
            if (d && d.ok && d.redirect) {
                window.location.href = d.redirect;
                return;
            }
            throw new Error((d && d.error) || 'Transaksi gagal disimpan.');
        }).catch(function (err) {
            saving = false;
            btnSave.textContent = 'Simpan Transaksi';
            elErr.textContent = err.message || 'Transaksi gagal disimpan.';
            render();
        });
    });

    render();
})();
