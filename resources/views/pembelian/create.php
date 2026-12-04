<?php
$old = old_flash();

$rows = [];
$oldCodes = $old['kode_barang'] ?? [];
$oldQty = $old['jumlah'] ?? [];

if (is_array($oldCodes) && $oldCodes !== []) {
    foreach (array_values($oldCodes) as $index => $kode) {
        $rows[] = [
            'kode'   => (string) $kode,
            'jumlah' => (string) ($oldQty[$index] ?? ''),
        ];
    }
}

if ($rows === [] && !empty($prefill)) {
    $rows = $prefill;
}

if ($rows === []) {
    $rows[] = ['kode' => '', 'jumlah' => ''];
}

$priceByCode = [];
foreach ($products as $product) {
    $priceByCode[$product['kode']] = (float) $product['harga_beli'];
}

$initialTotal = 0.0;
foreach ($rows as $row) {
    $initialTotal += ($priceByCode[$row['kode']] ?? 0) * (int) $row['jumlah'];
}

$pemasokId = (string) ($old['pemasok_id'] ?? '');
$tanggal = (string) ($old['tanggal'] ?? $today);
$catatan = (string) ($old['catatan'] ?? '');
?>
<div class="page-header">
    <div>
        <h1>Buat Pengadaan PO</h1>
        <p class="page-subtitle">Nomor PO dibuat otomatis. Status awalnya Menunggu Penerimaan dan langsung tercatat di log pengadaan</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('pembelian') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
    </div>
</div>

<div class="card">
    <div class="card-header with-border">
        <div>
            <div class="card-title">Dokumen Pengadaan PO</div>
            <div class="card-subtitle">Pilih pemasok dan barang yang akan dipesan</div>
        </div>
        <span class="tag mono"><?= e($suggested) ?></span>
    </div>

    <form method="post" action="<?= url('pembelian') ?>" id="poForm">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="pemasok_id">Pemasok <span class="req">*</span></label>
                    <select id="pemasok_id" name="pemasok_id" class="select" required>
                        <option value="">Pilih pemasok…</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?= (int) $supplier['id'] ?>" <?= $pemasokId === (string) $supplier['id'] ? 'selected' : '' ?>>
                                <?= e($supplier['nama']) ?><?= !empty($supplier['kontak']) ? ' — ' . e($supplier['kontak']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-hint">Tersedia <?= angka(count($suppliers)) ?> pemasok tetap</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="tanggal">Tanggal Pesanan <span class="req">*</span></label>
                    <input type="date" id="tanggal" name="tanggal" class="input" value="<?= e($tanggal) ?>" required>
                </div>

                <div class="form-group span-2">
                    <label class="form-label" for="catatan">Catatan Pengadaan</label>
                    <input type="text" id="catatan" name="catatan" class="input" maxlength="255" value="<?= e($catatan) ?>" placeholder="Opsional, contoh: kebutuhan restock akhir bulan">
                </div>
            </div>

            <div class="divider"></div>

            <?php if (!empty($suggestions)): ?>
                <div class="flex items-center justify-between gap-12 mb-12" style="flex-wrap:wrap">
                    <div>
                        <div class="card-title">Daftar Stok di Bawah Minimum</div>
                        <div class="card-subtitle">Klik Tambah untuk mengisi baris pesanan otomatis sesuai jumlah saran</div>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm" id="addAllSuggestions"><?= icon('plus', 15) ?> Tambah Semua</button>
                </div>

                <div class="table-wrap mb-16">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th class="num">Stok</th>
                                <th class="num">Minimum</th>
                                <th class="num">Saran Pesan</th>
                                <th class="actions">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suggestions as $suggestion): ?>
                                <tr>
                                    <td>
                                        <span class="cell-main"><?= e($suggestion['nama']) ?></span>
                                        <span class="cell-sub mono"><?= e($suggestion['kode']) ?> - <?= e($suggestion['satuan']) ?></span>
                                    </td>
                                    <td class="num text-danger strong"><?= angka($suggestion['stok']) ?></td>
                                    <td class="num"><?= angka($suggestion['stok_minimum']) ?></td>
                                    <td class="num strong"><?= angka($suggestion['saran']) ?></td>
                                    <td class="actions">
                                        <button type="button" class="btn btn-outline btn-xs add-suggestion"
                                                data-kode="<?= e($suggestion['kode']) ?>"
                                                data-jumlah="<?= (int) $suggestion['saran'] ?>">
                                            <?= icon('plus', 13) ?> Tambah
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="flex items-center justify-between gap-12 mb-12" style="flex-wrap:wrap">
                <div>
                    <div class="card-title">Rincian Barang Pesanan</div>
                    <div class="card-subtitle">Harga beli mengikuti data barang saat PO dibuat</div>
                </div>
                <button type="button" class="btn btn-outline btn-sm" id="addPoItem"><?= icon('plus', 15) ?> Tambah Baris</button>
            </div>

            <div class="table-wrap">
                <table class="receipt-items-table">
                    <thead>
                        <tr>
                            <th style="min-width:260px">Barang</th>
                            <th style="min-width:120px">Jumlah Pesan</th>
                            <th class="num">Harga Beli</th>
                            <th class="num">Estimasi</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="poItemsBody">
                        <?php foreach ($rows as $row): ?>
                            <tr class="po-item-row">
                                <td>
                                    <select name="kode_barang[]" class="select po-product" required>
                                        <option value="">Pilih barang…</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?= e($product['kode']) ?>" data-price="<?= e($product['harga_beli']) ?>" <?= $row['kode'] === $product['kode'] ? 'selected' : '' ?>>
                                                <?= e($product['nama']) ?> (<?= e($product['kode']) ?>) - stok <?= angka($product['stok']) ?> / min <?= angka($product['stok_minimum']) ?><?= (int) $product['stok'] <= (int) $product['stok_minimum'] ? ' — di bawah minimum' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="jumlah[]" class="input po-qty" min="1" step="1" value="<?= e($row['jumlah']) ?>" placeholder="0" required>
                                </td>
                                <td class="num po-price"><?= rupiah($priceByCode[$row['kode']] ?? 0) ?></td>
                                <td class="num po-line"><?= rupiah(($priceByCode[$row['kode']] ?? 0) * (int) $row['jumlah']) ?></td>
                                <td>
                                    <button type="button" class="btn btn-ghost btn-xs remove-po-row" aria-label="Hapus baris"><?= icon('close', 14) ?></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <template id="poRowTemplate">
                <tr class="po-item-row">
                    <td>
                        <select name="kode_barang[]" class="select po-product" required>
                            <option value="">Pilih barang…</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= e($product['kode']) ?>" data-price="<?= e($product['harga_beli']) ?>">
                                    <?= e($product['nama']) ?> (<?= e($product['kode']) ?>) - stok <?= angka($product['stok']) ?> / min <?= angka($product['stok_minimum']) ?><?= (int) $product['stok'] <= (int) $product['stok_minimum'] ? ' — di bawah minimum' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="number" name="jumlah[]" class="input po-qty" min="1" step="1" value="" placeholder="0" required>
                    </td>
                    <td class="num po-price"><?= rupiah(0) ?></td>
                    <td class="num po-line"><?= rupiah(0) ?></td>
                    <td>
                        <button type="button" class="btn btn-ghost btn-xs remove-po-row" aria-label="Hapus baris"><?= icon('close', 14) ?></button>
                    </td>
                </tr>
            </template>

            <div class="receipt-total-bar">
                <div>
                    <span class="muted small">Estimasi nilai pesanan - <span id="poItemsCount"><?= count($rows) ?></span> baris</span>
                    <div class="xsmall muted">Total dihitung otomatis dari harga beli</div>
                </div>
                <strong id="poItemsTotal"><?= rupiah($initialTotal) ?></strong>
            </div>

            <div class="callout mt-16">
                <?= icon('info', 18) ?>
                <div>Setelah PO tersimpan, pakai tombol Catat Penerimaan di detail PO saat barang tiba. Stok baru bertambah setelah pemilik memverifikasi penerimaan</div>
            </div>
        </div>

        <div class="form-actions" style="padding:16px 21px">
            <a href="<?= url('pembelian') ?>" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> Terbitkan PO</button>
        </div>
    </form>
</div>

<script>
(() => {
    const body = document.getElementById('poItemsBody');
    const template = document.getElementById('poRowTemplate');
    const addButton = document.getElementById('addPoItem');
    const totalEl = document.getElementById('poItemsTotal');
    const countEl = document.getElementById('poItemsCount');
    if (!body || !template) return;

    const format = (value) => new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
    }).format(Math.round(value));

    const recalc = () => {
        let total = 0;
        const rows = body.querySelectorAll('.po-item-row');
        rows.forEach((row) => {
            const select = row.querySelector('.po-product');
            const qty = Number(row.querySelector('.po-qty')?.value || 0);
            const price = Number(select?.selectedOptions?.[0]?.dataset.price || 0);
            row.querySelector('.po-price').textContent = format(price);
            row.querySelector('.po-line').textContent = format(price * qty);
            total += price * qty;
        });
        if (totalEl) totalEl.textContent = format(total);
        if (countEl) countEl.textContent = String(rows.length);
    };

    addButton?.addEventListener('click', () => {
        body.appendChild(template.content.cloneNode(true));
        recalc();
    });

    const createRow = () => {
        body.appendChild(template.content.cloneNode(true));
        return body.lastElementChild;
    };

    const addSuggestion = (code, qty) => {
        if (!code) return;

        const rows = Array.from(body.querySelectorAll('.po-item-row'));
        const existing = rows.find((row) => row.querySelector('.po-product')?.value === code);
        if (existing) {
            const qtyInput = existing.querySelector('.po-qty');
            qtyInput.value = String((Number(qtyInput.value) || 0) + qty);
            recalc();
            return;
        }

        let target = rows.find((row) => (row.querySelector('.po-product')?.value || '') === '');
        if (!target) target = createRow();

        target.querySelector('.po-product').value = code;
        target.querySelector('.po-qty').value = String(qty);
        recalc();
    };

    document.querySelectorAll('.add-suggestion').forEach((button) => {
        button.addEventListener('click', () => {
            addSuggestion(button.dataset.kode || '', Number(button.dataset.jumlah || 0));
        });
    });

    document.getElementById('addAllSuggestions')?.addEventListener('click', () => {
        document.querySelectorAll('.add-suggestion').forEach((button) => {
            addSuggestion(button.dataset.kode || '', Number(button.dataset.jumlah || 0));
        });
    });

    body.addEventListener('input', recalc);
    body.addEventListener('change', recalc);
    body.addEventListener('click', (event) => {
        const button = event.target.closest('.remove-po-row');
        if (!button) return;
        if (body.querySelectorAll('.po-item-row').length <= 1) return;
        button.closest('.po-item-row').remove();
        recalc();
    });

    recalc();
})();
</script>