<?php
$old = old_flash();

$rows = [];
$oldCodes = $old['kode_barang'] ?? [];
$oldFaktur = $old['jumlah_faktur'] ?? [];
$oldBaik = $old['jumlah_baik'] ?? [];
$oldRusak = $old['jumlah_rusak'] ?? [];
$oldNotes = $old['catatan'] ?? [];

if (is_array($oldCodes) && $oldCodes !== []) {
    foreach (array_values($oldCodes) as $index => $kode) {
        $rows[] = [
            'kode'    => (string) $kode,
            'faktur'  => (string) ($oldFaktur[$index] ?? ''),
            'baik'    => (string) ($oldBaik[$index] ?? ''),
            'rusak'   => (string) ($oldRusak[$index] ?? '0'),
            'catatan' => (string) ($oldNotes[$index] ?? ''),
        ];
    }
}

if ($rows === []) {
    $rows[] = ['kode' => '', 'faktur' => '', 'baik' => '', 'rusak' => '0', 'catatan' => ''];
}

if ($old === [] && !empty($prefillRows)) {
    $rows = $prefillRows;
}

$priceByCode = [];
foreach ($products as $product) {
    $priceByCode[$product['kode']] = (float) $product['harga_beli'];
}

$initialTotal = 0.0;
foreach ($rows as $row) {
    $initialTotal += ($priceByCode[$row['kode']] ?? 0) * (int) $row['faktur'];
}

$statusBayar = (string) ($old['status_bayar'] ?? 'tunai');
$jatuhTempo = (string) ($old['jatuh_tempo'] ?? '');
$tanggal = (string) ($old['tanggal'] ?? $today);
$noFaktur = (string) ($old['no_faktur'] ?? $suggested);
$pemasokId = (string) ($old['pemasok_id'] ?? ($prefillPo['pemasok_id'] ?? ''));
$poId = (string) ($old['po_id'] ?? ($prefillPo['id'] ?? ''));
?>
<div class="page-header">
    <div>
        <h1>Catat Penerimaan Barang</h1>
        <p class="page-subtitle">Masukkan faktur dari pemasok. Stok baru bertambah setelah pemilik memverifikasi dan menyetujui</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('penerimaan') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
    </div>
</div>

<?php if (!empty($prefillPo)): ?>
    <div class="alert-banner">
        <span class="icon"><?= icon('clipboard', 20) ?></span>
        <div class="body">
            <strong>Menerima PO <?= e($prefillPo['no_po']) ?> - <?= e($prefillPo['pemasok']) ?></strong>
            <p>Rincian barang sudah diisi dari pengadaan PO. Periksa jumlah faktur, pisahkan barang baik dan rusak, lalu simpan untuk diverifikasi pemilik</p>
        </div>
        <?= status_badge('menunggu_penerimaan') ?>
    </div>
<?php endif; ?>

<div class="alert-banner">
    <span class="icon"><?= icon('info', 20) ?></span>
    <div class="body">
        <strong>Alur verifikasi dua langkah</strong>
        <p>Admin gudang mencatat faktur, lalu pemilik memeriksa jumlah baik dan rusak. Hanya jumlah baik yang menambah stok; jumlah rusak menjadi kerugian</p>
    </div>
</div>

<div class="card">
    <div class="card-header with-border">
        <div>
            <div class="card-title">Faktur Penerimaan</div>
            <div class="card-subtitle">Lengkapi data faktur dan rincian barang</div>
        </div>
        <span class="badge badge-warning">Menunggu verifikasi</span>
    </div>

    <form method="post" action="<?= url('penerimaan') ?>" id="penerimaanForm">
        <?= csrf_field() ?>
        <?php if ($poId !== ''): ?>
            <input type="hidden" name="po_id" value="<?= e($poId) ?>">
        <?php endif; ?>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="no_faktur">Nomor Faktur <span class="req">*</span></label>
                    <input type="text" id="no_faktur" name="no_faktur" class="input mono" maxlength="30" value="<?= e($noFaktur) ?>" required autocomplete="off">
                    <div class="form-hint">Nomor faktur harus unik. Format saran: FKT-YYYYMMDD-XXX</div>
                </div>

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
                </div>

                <div class="form-group">
                    <label class="form-label" for="tanggal">Tanggal Penerimaan <span class="req">*</span></label>
                    <input type="date" id="tanggal" name="tanggal" class="input" value="<?= e($tanggal) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="status_bayar">Status Pembayaran <span class="req">*</span></label>
                    <select id="status_bayar" name="status_bayar" class="select" required>
                        <option value="tunai" <?= $statusBayar === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                        <option value="utang" <?= $statusBayar === 'utang' ? 'selected' : '' ?>>Utang / Tempo (toko berutang ke pemasok)</option>
                    </select>
                </div>

                <div class="form-group span-2" id="jatuhTempoWrap">
                    <label class="form-label" for="jatuh_tempo">Jatuh Tempo <span class="req">*</span></label>
                    <input type="date" id="jatuh_tempo" name="jatuh_tempo" class="input" value="<?= e($jatuhTempo) ?>">
                    <div class="form-hint">Isi kalau status pembayaran Utang: tanggal toko harus melunasi ke pemasok. Tempo standar 30 hari terisi otomatis</div>
                </div>
            </div>

            <div class="divider"></div>

            <div class="flex items-center justify-between gap-12 mb-12" style="flex-wrap:wrap">
                <div>
                    <div class="card-title">Rincian Barang</div>
                    <div class="card-subtitle">Jumlah baik + rusak tidak boleh melebihi jumlah faktur</div>
                </div>
                <button type="button" class="btn btn-outline btn-sm" id="addItemButton"><?= icon('plus', 15) ?> Tambah Baris</button>
            </div>

            <div class="table-wrap">
                <table class="receipt-items-table">
                    <thead>
                        <tr>
                            <th style="min-width:220px">Barang</th>
                            <th>Jml Faktur</th>
                            <th>Baik</th>
                            <th>Rusak</th>
                            <th style="min-width:150px">Catatan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <?php foreach ($rows as $row): ?>
                            <?php require VIEW_PATH . '/partials/penerimaan_row.php'; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <template id="itemRowTemplate">
                <?php
                $row = ['kode' => '', 'faktur' => '', 'baik' => '', 'rusak' => '0', 'catatan' => ''];
                require VIEW_PATH . '/partials/penerimaan_row.php';
                ?>
            </template>

            <div class="receipt-total-bar">
                <div>
                    <span class="muted small">Estimasi nilai faktur - <span id="itemsCount"><?= count($rows) ?></span> baris</span>
                    <div class="xsmall muted">Dihitung dari harga beli saat ini</div>
                </div>
                <strong id="itemsTotal"><?= rupiah($initialTotal) ?></strong>
            </div>

            <div class="callout mt-16">
                <?= icon('warning', 18) ?>
                <div>Periksa fisik barang sebelum menyimpan. Setelah disimpan, faktur tidak bisa diubah; koreksi lewat verifikasi pemilik atau penyesuaian stok dengan alasan</div>
            </div>
        </div>

        <div class="form-actions" style="padding:16px 21px">
            <a href="<?= url('penerimaan') ?>" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> Simpan Penerimaan</button>
        </div>
    </form>
</div>

<script>
(() => {
    const status = document.getElementById('status_bayar');
    const dueWrap = document.getElementById('jatuhTempoWrap');
    const dueInput = document.getElementById('jatuh_tempo');
    if (!status || !dueWrap) return;

    const sync = () => {
        const isDebt = status.value === 'utang';
        dueWrap.classList.toggle('hidden', !isDebt);
        if (dueInput) {
            dueInput.required = isDebt;
            if (!isDebt) {
                dueInput.value = '';
            } else if (!dueInput.value) {
                const due = new Date();
                due.setDate(due.getDate() + 30);
                dueInput.value = due.toISOString().slice(0, 10);
            }
        }
    };

    status.addEventListener('change', sync);
    sync();
})();
</script>