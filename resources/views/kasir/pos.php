<?php
$currentUser = $currentUser ?? auth_user();
?>
<div class="page-header">
    <div>
        <h1>Kasir</h1>
        <p class="page-subtitle">
            <?php if ($shift): ?>
                Shift <?= (int) $shift['shift_ke'] ?> (#<?= (int) $shift['id'] ?>) - dibuka <?= e(tanggal_id($shift['waktu_buka'], true)) ?> - modal <?= rupiah($shift['modal_awal']) ?>
            <?php else: ?>
                Buka shift dulu sebelum memproses transaksi
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <span class="mini-stat">
            <span class="stat-icon green" style="width:34px;height:34px"><?= icon('receipt', 17) ?></span>
            <div>
                <strong><?= angka($shiftStats['jumlah']) ?></strong>
                <span>Transaksi shift</span>
            </div>
        </span>
        <?php if ($shift): ?>
            <a href="<?= url('shift/' . $shift['id']) ?>" class="btn btn-outline btn-sm"><?= icon('clock', 16) ?> Shift</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$shift): ?>
    <div class="grid grid-side-main">
        <div class="card accent">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Buka Shift Kasir</div>
                    <div class="card-subtitle">Modal awal perlu dicatat untuk rekonsiliasi</div>
                </div>
                <?= icon('unlock', 22) ?>
            </div>
            <div class="card-body">
                <div class="callout">
                    <?= icon('info', 18) ?>
                    <div>Masukkan jumlah uang tunai di laci kasir saat mulai shift. Angka ini jadi dasar perhitungan uang seharusnya</div>
                </div>
                <form method="post" action="<?= url('shift/buka') ?>" class="mt-16">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label" for="shift_ke">Pilihan Shift <span class="req">*</span></label>
                        <select id="shift_ke" name="shift_ke" class="select" required>
                            <option value="1">Shift 1 (Pagi)</option>
                            <option value="2">Shift 2 (Siang/Sore)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="modal_awal">Modal Awal (Rp) <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-prefix">Rp</span>
                            <input type="number" id="modal_awal" name="modal_awal" class="input" min="0" step="1" value="200000" required autofocus>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block mt-16"><?= icon('unlock', 16) ?> Buka Shift</button>
                </form>
                <div class="form-hint mt-12">Setelah shift terbuka, halaman ini akan menampilkan katalog produk dan keranjang</div>
            </div>
        </div>
        <div class="card">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Alur Kasir</div>
                    <div class="card-subtitle">Tiga langkah melayani pembeli</div>
                </div>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item green">
                        <div class="timeline-dot"></div>
                        <div class="timeline-head">1. Buka shift</div>
                        <div class="timeline-body">Catat modal awal uang tunai di laci</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-head">2. Pilih barang & bayar</div>
                        <div class="timeline-body">Klik produk, atur jumlah, lalu pilih metode tunai, QRIS, atau transfer</div>
                    </div>
                    <div class="timeline-item red">
                        <div class="timeline-dot"></div>
                        <div class="timeline-head">3. Cetak struk</div>
                        <div class="timeline-body">Struk langsung terbuka dan bisa dicetak ulang dari riwayat</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div id="posApp" class="pos-shell" data-checkout-url="<?= url('kasir/checkout') ?>">
        <input type="hidden" id="csrfToken" value="<?= e(csrf_token()) ?>">
        <input type="hidden" id="checkoutToken" value="<?= e($checkoutToken) ?>">

        <div class="card pos-products-card">
            <div class="pos-toolbar">
                <div class="search-box pos-search">
                    <?= icon('search', 17) ?>
                    <input type="search" id="productSearch" class="input" placeholder="Cari nama atau kode barang…" aria-label="Cari produk">
                </div>
                <span class="badge badge-success"><?= count($products) ?> produk aktif</span>
            </div>

            <div class="category-chips">
                <button type="button" class="category-chip active" data-category="semua">Semua</button>
                <?php foreach ($categories as $category): ?>
                    <button type="button" class="category-chip" data-category="<?= e($category) ?>"><?= e($category) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="product-grid">
                <?php foreach ($products as $product):
                    $stock = (int) $product['stok'];
                    $isLow = $stock <= (int) $product['stok_minimum'];
                    ?>
                    <button
                        type="button"
                        class="product-card <?= $stock <= 0 ? 'disabled' : '' ?>"
                        data-kode="<?= e($product['kode']) ?>"
                        data-nama="<?= e($product['nama']) ?>"
                        data-harga="<?= e($product['harga_jual']) ?>"
                        data-stok="<?= $stock ?>"
                        data-satuan="<?= e($product['satuan']) ?>"
                        data-kategori="<?= e($product['kategori']) ?>"
                        <?= $stock <= 0 ? 'disabled' : '' ?>
                    >
                        <span class="pc-icon"><?= icon('package', 18) ?></span>
                        <span class="pc-name"><?= e($product['nama']) ?></span>
                        <span class="pc-meta">
                            <span class="pc-price"><?= rupiah($product['harga_jual']) ?></span>
                            <span class="pc-stock <?= $isLow ? 'low' : '' ?>">stok <?= angka($stock) ?><?= $isLow && $stock > 0 ? ' · menipis' : '' ?></span>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div id="productEmpty" class="empty-state hidden" style="border-top:1px solid var(--line)">
                <div class="empty-icon"><?= icon('search', 22) ?></div>
                <h3>Produk tidak ditemukan</h3>
                <p>Ubah kata kunci atau pilih kategori lain</p>
            </div>
        </div>

        <aside class="pos-cart">
            <div class="cart-head">
                <h2><?= icon('cart', 19) ?> Keranjang <span class="cart-count" id="cartCount">0</span></h2>
                <span class="tag"><?= e($shift['kasir'] ?? $currentUser['nama'] ?? 'Kasir') ?></span>
            </div>

            <div class="cart-items" id="cartItems">
                <div class="cart-empty">
                    <div class="big-icon"><?= icon('cart', 23) ?></div>
                    Keranjang kosong<br>Pilih barang untuk memulai transaksi
                </div>
            </div>

            <div class="cart-summary">
                <div class="summary-line">
                    <span>Subtotal</span>
                    <span class="value" id="cartSubtotal">Rp0</span>
                </div>
                <div class="summary-line discount">
                    <span>Diskon (5% &gt; Rp100.000)</span>
                    <span class="value" id="cartDiscount">-Rp0</span>
                </div>
                <div class="summary-total">
                    <span class="label">Total Bayar</span>
                    <span class="value" id="cartTotal">Rp0</span>
                </div>
                <div id="stockWarning" class="callout red hidden mt-12" role="alert" aria-live="assertive"></div>
                <button type="button" class="btn btn-primary btn-block cart-checkout" id="checkoutButton" disabled>
                    <?= icon('wallet', 18) ?> Bayar Sekarang
                </button>
                <div class="cart-note">Transaksi tersimpan otomatis dengan kunci idempoten untuk mencegah duplikasi</div>
            </div>
        </aside>

        <div class="modal-backdrop hidden" id="paymentModal">
            <div class="modal-card">
                <div class="modal-head">
                    <h3>Pembayaran</h3>
                    <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= icon('close', 16) ?></button>
                </div>
                <div class="modal-body">
                    <div class="pay-total">
                        <span>Total yang harus dibayar</span>
                        <strong id="payTotal">Rp0</strong>
                    </div>

                    <input type="hidden" id="metodeDefault">
                    <div class="method-options">
                        <label class="method-option">
                            <input type="radio" name="metode_bayar" value="tunai" checked>
                            <?= icon('banknote', 19) ?>
                            Tunai
                        </label>
                        <label class="method-option">
                            <input type="radio" name="metode_bayar" value="qris">
                            <?= icon('qris', 19) ?>
                            QRIS
                        </label>
                        <label class="method-option">
                            <input type="radio" name="metode_bayar" value="transfer">
                            <?= icon('card', 19) ?>
                            Transfer
                        </label>
                    </div>

                    <div class="reference-fields hidden" id="referenceFields">
                        <div class="form-group">
                            <label class="form-label" for="referensiBayar">Nomor Referensi Non-Tunai <span class="req">*</span></label>
                            <input type="text" id="referensiBayar" class="input" maxlength="100" placeholder="Contoh: QRIS-20261205-8891 / TRF-BCA-778812" autocomplete="off">
                            <div class="form-hint">Isi nomor referensi dari bukti bayar QRIS atau transfer yang sudah diverifikasi kasir</div>
                        </div>
                    </div>

                    <div class="cash-fields" id="cashFields">
                        <div class="form-group">
                            <label class="form-label" for="nominalBayar">Uang Diterima</label>
                            <div class="input-group">
                                <span class="input-prefix">Rp</span>
                                <input type="text" id="nominalBayar" class="input" inputmode="numeric" placeholder="0" autocomplete="off">
                            </div>
                        </div>
                        <div class="quick-cash">
                            <button type="button" data-value="20000">Rp20.000</button>
                            <button type="button" data-value="50000">Rp50.000</button>
                            <button type="button" data-value="100000">Rp100.000</button>
                            <button type="button" data-exact="true">Uang pas</button>
                        </div>
                    </div>

                    <div class="change-box" id="changeBox">
                        <span>Kembalian</span>
                        <strong id="changeValue">Rp0</strong>
                    </div>

                    <div id="modalError" class="callout red hidden mt-12"></div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="button" class="btn btn-primary" id="confirmPayment">
                        <?= icon('printer', 16) ?> <span>Bayar & Cetak Struk</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="card" style="grid-column:1 / -1">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Transaksi Shift Ini</div>
                    <div class="card-subtitle">Aktivitas kasir terbaru</div>
                </div>
                <a class="card-link" href="<?= url('transaksi') ?>">Riwayat <?= icon('arrow-right', 14) ?></a>
            </div>
            <?php if ($recentTransactions === []): ?>
                <div class="empty-state" style="padding:32px 20px">
                    <div class="empty-icon"><?= icon('receipt', 22) ?></div>
                    <h3>Belum ada transaksi</h3>
                    <p>Transaksi yang berhasil dibayar akan muncul di sini</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Waktu</th>
                                <th>Metode</th>
                                <th class="num">Total</th>
                                <th>Status</th>
                                <th class="actions">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTransactions as $row): ?>
                                <tr>
                                    <td class="cell-main mono"><?= e($row['no_transaksi']) ?></td>
                                    <td class="muted"><?= e(tanggal_id($row['waktu'], true)) ?></td>
                                    <td><?= status_badge($row['metode_bayar']) ?></td>
                                    <td class="num strong"><?= rupiah($row['total']) ?></td>
                                    <td><?= status_badge($row['status']) ?></td>
                                    <td class="actions">
                                        <a href="<?= url('kasir/struk/' . $row['id']) ?>" class="btn btn-outline btn-xs"><?= icon('printer', 13) ?> Struk</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>