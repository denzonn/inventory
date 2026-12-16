{{-- Script form PO/SO: baris item, satuan, harga default, stok tersedia, total (seperti <script> desain). Total final selalu dihitung ulang di server. --}}
<script type="application/json" id="order-data">@json($data)</script>
<script>
    (function () {
        const form = document.getElementById('order-form');
        const type = form.dataset.type;
        const data = JSON.parse(document.getElementById('order-data').textContent);
        const body = document.getElementById(type + '-items-body');
        const template = document.getElementById('item-template');
        const warehouse = document.getElementById(type + '-gudang');
        const products = Object.fromEntries(data.products.map((p) => [p.id, p]));
        let counter = body.querySelectorAll('[data-item-row]').length;

        const fmt = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
        const num = (v) => parseFloat(v) || 0;
        const conversion = (row) => num(row.querySelector('[data-unit]').selectedOptions[0]?.dataset.conversion) || 1;
        const product = (row) => products[row.querySelector('[data-product]').value];
        const partyId = () => document.getElementById('party-id').value;
        const basePrice = (p) => (type === 'po' && data.lastPrices?.[partyId()]?.[p.id]) ?? p.price;

        function units(row) {
            const p = product(row);
            row.querySelector('[data-unit]').innerHTML = (p ? p.units : [])
                .map((u) => `<option value="${u.id}" data-conversion="${u.conversion}">${u.code}</option>`).join('');
        }

        function setPrice(row) {
            const p = product(row);
            if (p) row.querySelector('.item-price').value = Math.round(basePrice(p) * conversion(row) * 100) / 100;
        }

        // Info baris: harga terakhir (PO) atau stok tersedia + peringatan melebihi stok (SO).
        function info(row) {
            const p = product(row);
            const unit = row.querySelector('[data-unit]').selectedOptions[0]?.textContent ?? '';
            if (type === 'po') {
                const last = p && data.lastPrices?.[partyId()]?.[p.id];
                row.querySelector('[data-price-hint]').textContent = p ? (last ? 'Harga terakhir ' + fmt(last * conversion(row)) : 'Belum ada harga terakhir') : '';
                return false;
            }
            const cell = row.querySelector('[data-stock-cell]');
            const qty = row.querySelector('.item-qty');
            const available = p ? Math.floor(((data.stock[warehouse.value] ?? {})[p.id] ?? 0) / conversion(row) * 10000) / 10000 : 0;
            const over = !!p && num(qty.value) > available;
            cell.innerHTML = !p ? '' : over
                ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-status-rejected-bg text-status-rejected"><span class="material-symbols-outlined icon-14" aria-hidden="true">error</span><span class="font-label text-label-sm tabular-nums">${available.toLocaleString('id-ID')} ${unit}</span></span>`
                : `<span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-approved-bg text-status-approved"><span class="font-label text-label-sm tabular-nums">${available.toLocaleString('id-ID')} ${unit}</span></span>`;
            row.querySelector('[data-over-hint]').hidden = !over;
            qty.toggleAttribute('aria-invalid', over);
            ['border-status-rejected', 'text-status-rejected', 'focus:border-status-rejected', 'focus:ring-status-rejected'].forEach((c) => qty.classList.toggle(c, over));
            ['border-outline', 'text-on-surface', 'focus:border-primary', 'focus:ring-primary'].forEach((c) => qty.classList.toggle(c, !over));
            row.classList.toggle('bg-status-rejected-bg/20', over);
            return over;
        }

        function recalc() {
            let gross = 0;
            let totalDisc = 0;
            let over = 0;
            body.querySelectorAll('[data-item-row]').forEach(function (row) {
                const lineGross = num(row.querySelector('.item-qty').value) * num(row.querySelector('.item-price').value);
                const lineDisc = lineGross * (num(row.querySelector('.item-disc').value) / 100);
                gross += lineGross;
                totalDisc += lineDisc;
                row.querySelector('.item-subtotal').textContent = fmt(lineGross - lineDisc);
                if (info(row)) over++;
            });
            const net = gross - totalDisc;
            const toggle = document.getElementById('ppn-toggle');
            const ppn = (!toggle || toggle.checked) ? net * num(form.dataset.taxRate) / 100 : 0;
            document.getElementById('summary-subtotal').textContent = fmt(gross);
            document.getElementById('summary-discount').textContent = totalDisc > 0 ? '-' + fmt(totalDisc) : fmt(0);
            document.getElementById('summary-ppn').textContent = fmt(ppn);
            document.getElementById('summary-total').textContent = fmt(net + ppn);
            document.getElementById('item-count').textContent = body.querySelectorAll('[data-item-row]').length + ' item';
            const banner = document.getElementById('stock-warning-banner');
            if (banner) {
                banner.hidden = over === 0;
                banner.querySelector('[data-over-count]').textContent = over;
                banner.querySelector('[data-warehouse-name]').textContent = warehouse.selectedOptions[0]?.textContent.trim() ?? '';
            }
        }

        function addRow(productId, qty) {
            body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', counter++));
            const row = body.lastElementChild;
            if (productId) {
                row.querySelector('[data-product]').value = productId;
                units(row);
                setPrice(row);
                if (qty) row.querySelector('.item-qty').value = qty;
            }
            recalc();
            return row;
        }

        body.addEventListener('change', function (e) {
            const row = e.target.closest('[data-item-row]');
            if (e.target.matches('[data-product]')) units(row);
            if (e.target.matches('[data-product], [data-unit]')) setPrice(row);
            recalc();
        });
        body.addEventListener('input', recalc);
        body.addEventListener('click', function (e) {
            if (e.target.closest('[data-delete-row]')) {
                e.target.closest('[data-item-row]').remove();
                recalc();
            }
        });
        document.getElementById('add-item-btn').addEventListener('click', () => addRow());
        document.getElementById('ppn-toggle')?.addEventListener('change', recalc);

        // Cabang -> hanya gudang cabang itu.
        const branch = document.getElementById(type + '-cabang');
        function filterWarehouses() {
            let first = null;
            warehouse.querySelectorAll('option').forEach((o) => {
                o.hidden = o.dataset.branch !== branch.value;
                if (!o.hidden && !first) first = o;
            });
            if (warehouse.selectedOptions[0]?.hidden && first) warehouse.value = first.value;
        }
        branch.addEventListener('change', () => { filterWarehouses(); recalc(); });
        warehouse.addEventListener('change', recalc);
        filterWarehouses();

        // Supplier/customer: input + datalist -> hidden id (+ termin / alamat kirim).
        const party = document.getElementById(type === 'po' ? 'po-supplier' : 'so-customer');
        party.addEventListener('input', function () {
            const option = [...document.querySelectorAll('#party-options option')].find((o) => o.value === party.value);
            document.getElementById('party-id').value = option?.dataset.id ?? '';
            if (!option) return;
            if (type === 'po') {
                document.getElementById('payment-term').textContent = option.dataset.term;
                body.querySelectorAll('[data-item-row]').forEach((row) => { setPrice(row); });
            } else {
                const address = document.getElementById('so-address');
                if (!address.value) address.value = option.dataset.address ?? '';
            }
            recalc();
        });

        // PO: tambah produk yang stoknya di bawah minimum di gudang tujuan.
        document.getElementById('low-stock-btn')?.addEventListener('click', function () {
            const present = [...body.querySelectorAll('[data-product]')].map((s) => s.value);
            const ids = (data.lowStock[warehouse.value] ?? []).filter((id) => products[id] && !present.includes(String(id)));
            if (!ids.length) { window.alert('Tidak ada produk stok menipis di gudang ini yang belum masuk daftar.'); return; }
            ids.forEach((id) => addRow(id, Math.max(1, Math.ceil(data.minStock[id] ?? 1))));
        });

        body.querySelectorAll('[data-item-row]').forEach((row) => { if (!row.querySelector('.item-price').value) setPrice(row); });
        recalc();
    })();
</script>
