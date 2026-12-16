<script>
// Form Stok Masuk / Keluar: scan/cari produk -> baris dari server (stock-ins.row / stock-outs.row), hapus baris, total, validasi stok tersedia.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-stock-form]');
    if (!form) return;
    const isOut = form.dataset.stockForm === 'out';
    const tbody = document.getElementById('item-rows');
    const scan = document.querySelector('[data-scan]');
    const datalist = document.getElementById('product-options');
    const scanError = document.querySelector('[data-scan-error]');
    const warehouse = document.querySelector('[data-warehouse]');
    const num = (v) => parseFloat(String(v || '').replace(/\./g, '').replace(',', '.')) || 0;
    const fmt = (n) => n.toLocaleString('id-ID', { maximumFractionDigits: 4 });
    const rows = () => [...tbody.querySelectorAll('[data-item-row]')];
    let seq = Date.now();

    const recalc = () => {
        let totalQty = 0, totalValue = 0, over = 0;
        rows().forEach((tr) => {
            const qty = parseFloat(tr.querySelector('[data-qty]').value) || 0;
            const conv = parseFloat(tr.querySelector('[data-unit]').selectedOptions[0]?.dataset.conversion || 1);
            totalQty += qty;
            if (!isOut) {
                const sub = qty * num(tr.querySelector('[data-cost]').value);
                totalValue += sub;
                tr.querySelector('[data-subtotal]').textContent = 'Rp ' + Math.round(sub).toLocaleString('id-ID');
                return;
            }
            const batch = tr.querySelector('[data-batch]');
            const opt = batch?.selectedOptions[0];
            const availEl = tr.querySelector('[data-available]');
            if (opt) {
                availEl.dataset.available = opt.dataset.available;
                availEl.textContent = fmt(parseFloat(opt.dataset.available));
                tr.querySelector('[data-fefo-badge]').hidden = !opt.hasAttribute('data-suggested');
                const days = opt.dataset.days === '' ? null : parseInt(opt.dataset.days, 10);
                const cls = days !== null && days <= 14 ? 'bg-status-rejected-bg text-status-rejected' : 'bg-status-pending-bg text-status-pending';
                tr.querySelector('[data-expiry-cell]').innerHTML = opt.dataset.expiry
                    ? `<span class="font-body text-body-sm text-on-surface tabular-nums">${opt.dataset.expiry}</span>` +
                      (days !== null && days <= 90 ? `<span class="inline-flex items-center self-start px-2 py-0.5 rounded-full ${cls}"><span class="font-label text-label-sm tabular-nums">${days < 0 ? 'Expired' : days + ' hr lagi'}</span></span>` : '')
                    : '<span class="font-body text-body-sm text-muted">—</span>';
            }
            const available = parseFloat(availEl.dataset.available);
            const max = available / conv;
            const isOver = qty * conv > available;
            const input = tr.querySelector('[data-qty]');
            const err = tr.querySelector('[data-qty-error]');
            over += isOver ? 1 : 0;
            tr.classList.toggle('bg-status-rejected-bg/20', isOver);
            tr.classList.toggle('hover:bg-status-rejected-bg/30', isOver);
            tr.classList.toggle('hover:bg-surface-container-low', !isOver);
            input.setAttribute('aria-invalid', String(isOver));
            ['border-2', 'border-status-rejected', 'text-status-rejected'].forEach((c) => input.classList.toggle(c, isOver));
            input.classList.toggle('border-outline', !isOver);
            err.textContent = `Melebihi stok (maks. ${fmt(Math.floor(max * 10000) / 10000)})`;
            err.classList.toggle('hidden', !isOver);
        });
        document.querySelectorAll('[data-item-count]').forEach((el) => el.textContent = rows().length);
        tbody.querySelector('[data-empty-row]').classList.toggle('hidden', rows().length > 0);
        if (isOut) {
            document.querySelector('[data-over-count]').textContent = over;
            document.querySelector('[data-over-chip]').classList.toggle('hidden', !over);
            document.querySelector('[data-over-chip]').classList.toggle('flex', !!over);
            document.querySelector('[data-over-wrap]').classList.toggle('hidden', !over);
        } else {
            document.querySelector('[data-total-qty]').textContent = fmt(totalQty);
            document.querySelector('[data-total-value]').textContent = 'Rp ' + Math.round(totalValue).toLocaleString('id-ID');
        }
    };

    const showError = (msg) => {
        if (!scanError) return;
        scanError.textContent = msg || '';
        scanError.classList.toggle('hidden', !msg);
    };

    const addRow = async (q) => {
        q = (q || '').trim();
        if (!q) return scan?.focus();
        const url = new URL(form.dataset.rowUrl);
        url.search = new URLSearchParams({ q, warehouse_id: warehouse.value, i: 'n' + (seq++) });
        const res = await fetch(url, { headers: { Accept: 'text/html' } });
        if (!res.ok) {
            const body = await res.json().catch(() => ({}));
            return showError(body.message || 'Produk tidak ditemukan.');
        }
        showError('');
        tbody.insertAdjacentHTML('beforeend', await res.text());
        scan.value = '';
        recalc();
        scan.focus();
    };

    let timer;
    scan?.addEventListener('input', (e) => {
        // Pilihan dari datalist (tanpa inputType / insertReplacementText) langsung ditambahkan.
        if (!e.inputType || e.inputType === 'insertReplacementText') return addRow(scan.value);
        clearTimeout(timer);
        if (scan.value.trim().length < 2) return;
        timer = setTimeout(async () => {
            const url = new URL(form.dataset.productsUrl);
            url.search = new URLSearchParams({ q: scan.value.trim() });
            const items = await (await fetch(url, { headers: { Accept: 'application/json' } })).json();
            datalist.replaceChildren(...items.map((p) => Object.assign(document.createElement('option'), { value: p.sku, label: p.name })));
        }, 250);
    });
    scan?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            addRow(scan.value);
        }
    });
    document.querySelector('[data-add-row]')?.addEventListener('click', () => addRow(scan.value));

    tbody.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-remove-row]');
        if (btn) {
            btn.closest('[data-item-row]').remove();
            recalc();
        }
    });
    tbody.addEventListener('input', recalc);
    tbody.addEventListener('change', recalc);

    // Ganti gudang: lokasi rak & batch tersedia berbeda, jadi baris dikosongkan.
    let currentWarehouse = warehouse?.value;
    warehouse?.addEventListener('change', () => {
        if (rows().length && !confirm('Ganti gudang akan mengosongkan daftar barang. Lanjutkan?')) {
            warehouse.value = currentWarehouse;
            return;
        }
        currentWarehouse = warehouse.value;
        rows().forEach((tr) => tr.remove());
        recalc();
    });

    document.querySelector('[data-photo]')?.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;
        document.querySelector('[data-photo-name]').textContent = file.name;
        document.querySelector('[data-photo-badge]').hidden = false;
    });

    recalc();
});
</script>
