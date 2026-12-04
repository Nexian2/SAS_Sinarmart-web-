<?php
$selectedKode = (string) ($row['kode'] ?? '');
$faktur = (string) ($row['faktur'] ?? '');
$baik = (string) ($row['baik'] ?? '');
$rusak = (string) ($row['rusak'] ?? '0');
$catatan = (string) ($row['catatan'] ?? '');
?>
<tr class="item-row">
    <td>
        <select name="kode_barang[]" class="select item-product" required>
            <option value="">Pilih barang…</option>
            <?php foreach ($products as $product): ?>
                <option
                    value="<?= e($product['kode']) ?>"
                    data-harga="<?= e($product['harga_beli']) ?>"
                    data-nama="<?= e($product['nama']) ?>"
                    <?= $selectedKode === $product['kode'] ? 'selected' : '' ?>
                ><?= e($product['nama']) ?> — <?= e($product['satuan']) ?> (stok <?= angka($product['stok']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </td>
    <td><input type="number" name="jumlah_faktur[]" class="input qty" min="0" step="1" value="<?= e($faktur) ?>" required aria-label="Jumlah faktur"></td>
    <td><input type="number" name="jumlah_baik[]" class="input qty" min="0" step="1" value="<?= e($baik) ?>" required aria-label="Jumlah baik"></td>
    <td><input type="number" name="jumlah_rusak[]" class="input qty" min="0" step="1" value="<?= e($rusak) ?>" required aria-label="Jumlah rusak"></td>
    <td><input type="text" name="catatan[]" class="input note" maxlength="255" value="<?= e($catatan) ?>" placeholder="Opsional" aria-label="Catatan"></td>
    <td>
        <button type="button" class="row-remove" aria-label="Hapus baris"><?= icon('close', 15) ?></button>
    </td>
</tr>