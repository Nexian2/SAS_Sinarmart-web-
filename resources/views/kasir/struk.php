<?php
$currentUser = $currentUser ?? auth_user();
$backUrl = ($currentUser['peran'] ?? null) === 'pemilik'
    ? url('transaksi/' . $transaction['id'])
    : url('kasir');
$methodLabel = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'][$transaction['metode_bayar']] ?? $transaction['metode_bayar'];
?>
<div class="receipt-toolbar no-print">
    <a href="<?= $backUrl ?>" class="btn btn-outline btn-sm"><?= icon('arrow-left', 15) ?> Kembali</a>
    <button type="button" class="btn btn-primary btn-sm" data-print><?= icon('printer', 15) ?> Cetak Struk</button>
</div>

<div class="receipt-paper">
    <div class="receipt-brand">
        <img src="<?= asset('img/logo-mark.png') ?>" alt="Sinar Mart">
        <h1>SINAR MART</h1>
        <p>Toko Sinar Mart<br>Jl. Merdeka No. 17, Jakarta<br>Telp. 021-555-0199</p>
    </div>

    <hr class="receipt-sep">

    <div class="receipt-meta">
        <div><span>No. Transaksi</span><span><?= e($transaction['no_transaksi']) ?></span></div>
        <div><span>Waktu</span><span><?= e(date('d/m/Y H:i', strtotime((string) $transaction['waktu']))) ?></span></div>
        <div><span>Kasir</span><span><?= e($transaction['kasir']) ?></span></div>
        <div><span>Shift</span><span>#<?= (int) $transaction['shift_id'] ?></span></div>
    </div>

    <hr class="receipt-sep">

    <div class="receipt-items">
        <?php foreach ($items as $item):
            $lineTotal = (float) $item['harga_satuan'] * (int) $item['jumlah'];
            ?>
            <div class="receipt-item">
                <span class="receipt-item-name"><?= e($item['nama']) ?></span>
                <div class="receipt-item-calc">
                    <span><?= angka($item['jumlah']) ?> <?= e($item['satuan']) ?> × <?= angka($item['harga_satuan']) ?></span>
                    <span><?= angka($lineTotal) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <hr class="receipt-sep">

    <div class="receipt-line"><span>Subtotal</span><span><?= rupiah($transaction['subtotal']) ?></span></div>
    <?php if ((float) $transaction['diskon'] > 0): ?>
        <div class="receipt-line"><span>Diskon</span><span>-<?= rupiah($transaction['diskon']) ?></span></div>
    <?php endif; ?>
    <div class="receipt-total"><span>TOTAL</span><span><?= rupiah($transaction['total']) ?></span></div>
    <div class="receipt-pay"><span><?= e($methodLabel) ?></span><span><?= rupiah($transaction['nominal_bayar']) ?></span></div>
    <?php if (!empty($transaction['referensi_bayar'])): ?>
        <div class="receipt-pay"><span>Referensi</span><span><?= e($transaction['referensi_bayar']) ?></span></div>
    <?php endif; ?>
    <?php if ((float) $transaction['kembalian'] > 0): ?>
        <div class="receipt-pay"><span>Kembalian</span><span><?= rupiah($transaction['kembalian']) ?></span></div>
    <?php endif; ?>

    <div class="receipt-thanks">
        <?php if ($transaction['status'] === 'diduga_duplikat'): ?>
            <span class="receipt-status">DUPLIKAT TERDETEKSI</span><br>
            Transaksi ini sudah ditandai duplikat oleh pemilik
        <?php else: ?>
            <span class="receipt-status">LUNAS</span><br>
            Terima kasih telah berbelanja<br>Barang yang sudah dibeli bisa diretur maksimal 2 hari
        <?php endif; ?>
    </div>

    <div class="receipt-code"><?= e($transaction['no_transaksi']) ?> - <?= e($transaction['username'] ?? '') ?></div>
</div>