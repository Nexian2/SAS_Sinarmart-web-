<?php
$summary = $summary ?: ['jumlah' => 0, 'omzet' => 0, 'tunai' => 0, 'qris' => 0, 'transfer' => 0, 'duplikat' => 0];
$firstPage = max(1, $page - 2);
$lastPage = min($totalPages, $page + 2);
$hasFilter = $filters['tanggal'] !== '' || $filters['status'] !== 'semua' || $filters['metode'] !== 'semua' || $filters['q'] !== '';
?>
<div class="page-header">
    <div>
        <h1>Transaksi</h1>
        <p class="page-subtitle">
            <?= $isOwner
                ? 'Riwayat semua transaksi kasir. Transaksi lunas tidak bisa diubah; koreksi lewat retur atau penandaan duplikat'
                : 'Riwayat transaksi di shift ini. Struk bisa dicetak ulang kapan saja' ?>
        </p>
    </div>
    <div class="page-actions">
        <?php if ($isOwner): ?>
            <a href="<?= url('laporan' . query_string()) ?>" class="btn btn-outline"><?= icon('chart', 16) ?> Laporan</a>
        <?php endif; ?>
        <?php if (($currentUser['peran'] ?? null) === 'kasir'): ?>
            <a href="<?= url('kasir') ?>" class="btn btn-primary"><?= icon('cart', 16) ?> Transaksi Baru</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($isOwner && $markedDuplicates > 0): ?>
    <div class="alert-banner red">
        <span class="icon"><?= icon('warning', 20) ?></span>
        <div class="body">
            <strong><?= angka($markedDuplicates) ?> transaksi ditandai sebagai duplikat</strong>
            <p>Transaksi itu tidak dihitung sebagai omzet di laporan, tapi tetap tersimpan dan tercatat di jejak perubahan</p>
        </div>
        <a href="<?= url('transaksi?status=diduga_duplikat') ?>" class="btn btn-outline btn-sm">Lihat</a>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('wallet', 21) ?></div>
            <span class="tag">Omzet</span>
        </div>
        <div class="stat-label">Total Lunas</div>
        <div class="stat-value smaller"><?= rupiah($summary['omzet']) ?></div>
        <div class="stat-meta"><?= angka($summary['jumlah']) ?> transaksi sesuai filter</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('banknote', 21) ?></div>
            <span class="tag">Tunai</span>
        </div>
        <div class="stat-label">Pembayaran Tunai</div>
        <div class="stat-value smaller"><?= rupiah($summary['tunai']) ?></div>
        <div class="stat-meta">Masuk rekonsiliasi laci kas</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('qris', 21) ?></div>
            <span class="tag">Non-tunai</span>
        </div>
        <div class="stat-label">QRIS + Transfer</div>
        <div class="stat-value smaller"><?= rupiah((float) $summary['qris'] + (float) $summary['transfer']) ?></div>
        <div class="stat-meta">QRIS <?= rupiah($summary['qris']) ?> - Transfer <?= rupiah($summary['transfer']) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('warning', 21) ?></div>
            <span class="tag orange">Duplikat</span>
        </div>
        <div class="stat-label">Ditandai Duplikat</div>
        <div class="stat-value"><?= angka($summary['duplikat']) ?></div>
        <div class="stat-meta">Tidak dihitung sebagai omzet</div>
    </div>
</div>

<div class="card">
    <form method="get" action="<?= url('transaksi') ?>" class="toolbar">
        <div class="search-box">
            <?= icon('search', 17) ?>
            <input type="search" name="q" class="input" value="<?= e($filters['q']) ?>" placeholder="Cari nomor transaksi…" aria-label="Cari transaksi">
        </div>
        <div class="filter-group">
            <input type="date" name="tanggal" class="input" value="<?= e($filters['tanggal']) ?>" aria-label="Tanggal transaksi">
            <select name="status" class="select" aria-label="Status transaksi">
                <option value="semua" <?= $filters['status'] === 'semua' ? 'selected' : '' ?>>Semua status</option>
                <option value="lunas" <?= $filters['status'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                <option value="diduga_duplikat" <?= $filters['status'] === 'diduga_duplikat' ? 'selected' : '' ?>>Duplikat Terdeteksi</option>
            </select>
            <select name="metode" class="select" aria-label="Metode bayar">
                <option value="semua" <?= $filters['metode'] === 'semua' ? 'selected' : '' ?>>Semua metode</option>
                <option value="tunai" <?= $filters['metode'] === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                <option value="qris" <?= $filters['metode'] === 'qris' ? 'selected' : '' ?>>QRIS</option>
                <option value="transfer" <?= $filters['metode'] === 'transfer' ? 'selected' : '' ?>>Transfer</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('filter', 15) ?> Terapkan</button>
            <?php if ($hasFilter): ?>
                <a href="<?= url('transaksi') ?>" class="btn btn-ghost btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($transactions === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('receipt', 24) ?></div>
            <h3>Tidak ada transaksi</h3>
            <p><?= $hasFilter ? 'Tidak ada transaksi yang cocok dengan filter' : 'Belum ada transaksi' ?></p>
            <?php if (($currentUser['peran'] ?? null) === 'kasir'): ?>
                <a href="<?= url('kasir') ?>" class="btn btn-primary btn-sm mt-12">Mulai Transaksi</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Waktu</th>
                        <th>Kasir</th>
                        <th class="num">Item</th>
                        <th>Metode</th>
                        <th class="num">Total</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $row): ?>
                        <tr>
                            <td>
                                <span class="cell-main mono"><?= e($row['no_transaksi']) ?></span>
                                <span class="cell-sub">Shift #<?= (int) $row['shift_id'] ?></span>
                            </td>
                            <td class="muted"><?= e(tanggal_id($row['waktu'], true)) ?></td>
                            <td><?= e($row['kasir']) ?></td>
                            <td class="num">
                                <strong><?= angka($row['total_qty']) ?></strong>
                                <span class="cell-sub"><?= angka($row['jumlah_item']) ?> baris</span>
                            </td>
                            <td><?= status_badge($row['metode_bayar']) ?></td>
                            <td class="num strong"><?= rupiah($row['total']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td class="actions">
                                <div class="table-actions">
                                    <a href="<?= url('transaksi/' . $row['id']) ?>" class="btn btn-outline btn-xs"><?= icon('eye', 13) ?> Detail</a>
                                    <?php if (($currentUser['peran'] ?? null) === 'kasir' || $isOwner): ?>
                                        <a href="<?= url('kasir/struk/' . $row['id']) ?>" class="btn btn-ghost btn-xs" title="Cetak struk"><?= icon('printer', 13) ?></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <span>Menampilkan <?= count($transactions) ?> dari <?= angka($totalRows) ?> transaksi</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a href="<?= url('transaksi' . query_string(['halaman' => $page - 1])) ?>" aria-label="Halaman sebelumnya">‹</a>
                <?php endif; ?>
                <?php for ($i = $firstPage; $i <= $lastPage; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= url('transaksi' . query_string(['halaman' => $i])) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= url('transaksi' . query_string(['halaman' => $page + 1])) ?>" aria-label="Halaman berikutnya">›</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($isOwner && $duplicateCandidates !== []): ?>
    <div class="card mt-20" style="border-color:var(--orange-soft-2)">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Deteksi Transaksi Serupa</div>
                <div class="card-subtitle">Shift dan total sama, selisih waktu ≤ 5 menit. Buka detail untuk menandai duplikat beserta alasannya</div>
            </div>
            <span class="badge badge-warning"><?= count($duplicateCandidates) ?> pasang</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Transaksi A</th>
                        <th>Transaksi B</th>
                        <th>Kasir</th>
                        <th class="num">Total</th>
                        <th>Jarak Waktu</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($duplicateCandidates as $pair):
                        $seconds = abs(strtotime((string) $pair['waktu_b']) - strtotime((string) $pair['waktu_a']));
                        ?>
                        <tr>
                            <td>
                                <span class="cell-main mono"><?= e($pair['no_a']) ?></span>
                                <span class="cell-sub"><?= e(tanggal_id($pair['waktu_a'], true)) ?></span>
                            </td>
                            <td>
                                <span class="cell-main mono"><?= e($pair['no_b']) ?></span>
                                <span class="cell-sub"><?= e(tanggal_id($pair['waktu_b'], true)) ?></span>
                            </td>
                            <td><?= e($pair['kasir']) ?></td>
                            <td class="num strong"><?= rupiah($pair['total']) ?></td>
                            <td><?= angka($seconds) ?> detik</td>
                            <td class="actions">
                                <a href="<?= url('transaksi/' . $pair['id_b']) ?>" class="btn btn-outline btn-xs">Periksa B</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>