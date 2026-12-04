/* Form dinamis: penerimaan barang & pengajuan retur */
(() => {
    const formatRupiah = (value) => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Math.round(value));

    /* ---------- Penerimaan barang ---------- */
    const receiptForm = document.getElementById('penerimaanForm');
    if (receiptForm) {
        const body = document.getElementById('itemsBody');
        const template = document.getElementById('itemRowTemplate');
        const addButton = document.getElementById('addItemButton');
        const totalEl = document.getElementById('itemsTotal');
        const countEl = document.getElementById('itemsCount');

        const recalc = () => {
            if (!body) return;

            let total = 0;
            let count = 0;

            body.querySelectorAll('.item-row').forEach((row) => {
                const select = row.querySelector('.item-product');
                const fakturInput = row.querySelector('input[name="jumlah_faktur[]"]');
                const goodInput = row.querySelector('input[name="jumlah_baik[]"]');
                const damagedInput = row.querySelector('input[name="jumlah_rusak[]"]');

                const faktur = Number(fakturInput?.value || 0);
                const good = Number(goodInput?.value || 0);
                const damaged = Number(damagedInput?.value || 0);
                const price = Number(select?.selectedOptions?.[0]?.dataset?.harga || 0);

                total += price * faktur;
                count += 1;

                if (goodInput && damagedInput && good + damaged > faktur) {
                    damagedInput.setCustomValidity('Jumlah baik + rusak tidak boleh melebihi jumlah faktur.');
                } else {
                    damagedInput?.setCustomValidity('');
                }
            });

            if (totalEl) totalEl.textContent = formatRupiah(total);
            if (countEl) countEl.textContent = String(count);
        };

        const bindRow = (row) => {
            row.querySelector('.row-remove')?.addEventListener('click', () => {
                const rows = body.querySelectorAll('.item-row');
                if (rows.length <= 1) {
                    window.alert('Minimal satu baris barang harus ada.');
                    return;
                }
                row.remove();
                recalc();
            });

            row.querySelectorAll('input, select').forEach((field) => {
                field.addEventListener('input', recalc);
                field.addEventListener('change', recalc);
            });
        };

        const addRow = () => {
            if (!template || !body) return;

            const fragment = template.content.cloneNode(true);
            const row = fragment.querySelector('.item-row');
            body.appendChild(row);
            bindRow(row);

            const firstInput = row.querySelector('select, input');
            firstInput?.focus();
            recalc();
        };

        addButton?.addEventListener('click', addRow);
        body?.querySelectorAll('.item-row').forEach(bindRow);
        recalc();
    }

    /* ---------- Retur ---------- */
    const returForm = document.getElementById('returForm');
    const returDataNode = document.getElementById('returData');
    if (returForm && returDataNode) {
        let data = {};
        try {
            data = JSON.parse(returDataNode.textContent || '{}');
        } catch (error) {
            data = {};
        }

        const transactionSelect = document.getElementById('transaksi_id');
        const itemSelect = document.getElementById('kode_barang');
        const qtyInput = document.getElementById('returJumlah');
        const info = document.getElementById('returInfo');
        const estimate = document.getElementById('returEstimate');
        const maxLabel = document.getElementById('returMax');

        const populateItems = () => {
            if (!itemSelect) return;

            const transactionId = transactionSelect?.value || '';
            const items = data[transactionId] || [];
            itemSelect.innerHTML = '<option value="">Pilih barang…</option>';

            items.forEach((item) => {
                const option = document.createElement('option');
                option.value = item.kode;
                option.textContent = `${item.nama} (sisa ${item.jumlah} ${item.satuan})`;
                option.dataset.max = item.jumlah;
                option.dataset.price = item.harga;
                option.dataset.name = item.nama;
                option.dataset.unit = item.satuan;
                itemSelect.appendChild(option);
            });

            updateItem();
        };

        const updateItem = () => {
            const option = itemSelect?.selectedOptions?.[0];
            const max = Number(option?.dataset?.max || 0);
            const price = Number(option?.dataset?.price || 0);

            if (qtyInput) {
                qtyInput.max = String(max);
                qtyInput.value = max > 0 ? '1' : '';
                qtyInput.disabled = max <= 0;
            }

            if (maxLabel) maxLabel.textContent = max > 0 ? `Maksimal ${max}` : '';
            if (info) {
                info.textContent = max > 0
                    ? `${option.dataset.name} • ${formatRupiah(price)} per ${option.dataset.unit}`
                    : 'Pilih transaksi lalu pilih barang yang akan diretur.';
            }

            updateEstimate();
        };

        const updateEstimate = () => {
            const option = itemSelect?.selectedOptions?.[0];
            const price = Number(option?.dataset?.price || 0);
            const qty = Number(qtyInput?.value || 0);
            const max = Number(option?.dataset?.max || 0);

            if (qtyInput && max > 0 && qty > max) {
                qtyInput.setCustomValidity(`Jumlah retur maksimal ${max}.`);
            } else {
                qtyInput?.setCustomValidity('');
            }

            if (estimate) estimate.textContent = formatRupiah(price * qty);
        };

        transactionSelect?.addEventListener('change', populateItems);
        itemSelect?.addEventListener('change', updateItem);
        qtyInput?.addEventListener('input', updateEstimate);

        populateItems();
    }
})();