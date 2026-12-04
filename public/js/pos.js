/* Sinar Mart — kasir / point of sale */
(() => {
    const root = document.getElementById('posApp');
    if (!root) return;

    const currency = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });

    const cart = new Map();
    const cartItems = document.getElementById('cartItems');
    const cartCount = document.getElementById('cartCount');
    const subtotalEl = document.getElementById('cartSubtotal');
    const discountEl = document.getElementById('cartDiscount');
    const totalEl = document.getElementById('cartTotal');
    const checkoutButton = document.getElementById('checkoutButton');
    const modal = document.getElementById('paymentModal');
    const payTotal = document.getElementById('payTotal');
    const payMethodInputs = document.querySelectorAll('input[name="metode_bayar"]');
    const cashFields = document.getElementById('cashFields');
    const referenceFields = document.getElementById('referenceFields');
    const referenceInput = document.getElementById('referensiBayar');
    const cashInput = document.getElementById('nominalBayar');
    const changeValue = document.getElementById('changeValue');
    const changeBox = document.getElementById('changeBox');
    const modalError = document.getElementById('modalError');
    const confirmButton = document.getElementById('confirmPayment');
    const checkoutToken = document.getElementById('checkoutToken')?.value || '';
    const csrfToken = document.getElementById('csrfToken')?.value || '';
    const checkoutUrl = root.dataset.checkoutUrl || '/kasir/checkout';

    const format = (value) => currency.format(Math.round(value));
    const parseNumber = (value) => {
        const digits = String(value).replace(/[^0-9]/g, '');
        return digits ? Number(digits) : 0;
    };

    const currentMethod = () => {
        const checked = document.querySelector('input[name="metode_bayar"]:checked');
        return checked ? checked.value : 'tunai';
    };

    const totals = () => {
        let subtotal = 0;
        let quantity = 0;

        cart.forEach((item) => {
            subtotal += item.harga * item.jumlah;
            quantity += item.jumlah;
        });

        const discount = subtotal > 100000 ? Math.round(subtotal * 0.05) : 0;

        return {
            subtotal,
            discount,
            total: subtotal - discount,
            quantity,
        };
    };

    const renderCart = () => {
        const summary = totals();

        if (cartItems) {
            if (cart.size === 0) {
                cartItems.innerHTML = `
                    <div class="cart-empty">
                        <div class="big-icon">
                            <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                        </div>
                        Keranjang kosong.<br>Pilih barang untuk memulai transaksi.
                    </div>`;
            } else {
                cartItems.innerHTML = '';
                cart.forEach((item) => {
                    const row = document.createElement('div');
                    row.className = 'cart-item';
                    row.innerHTML = `
                        <div class="cart-item-info">
                            <div class="cart-item-name">${escapeHtml(item.nama)}</div>
                            <div class="cart-item-price">${format(item.harga)} / ${escapeHtml(item.satuan || 'pcs')}</div>
                            <div class="cart-item-line">${format(item.harga * item.jumlah)}</div>
                        </div>
                        <div class="qty-control">
                            <button type="button" data-action="minus" data-kode="${escapeHtml(item.kode)}" aria-label="Kurangi">−</button>
                            <span>${item.jumlah}</span>
                            <button type="button" data-action="plus" data-kode="${escapeHtml(item.kode)}" aria-label="Tambah">+</button>
                        </div>
                        <button type="button" class="cart-remove" data-action="remove" data-kode="${escapeHtml(item.kode)}" aria-label="Hapus">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>`;
                    cartItems.appendChild(row);
                });
            }
        }

        if (cartCount) cartCount.textContent = String(summary.quantity);
        if (subtotalEl) subtotalEl.textContent = format(summary.subtotal);
        if (discountEl) discountEl.textContent = '-' + format(summary.discount);
        if (totalEl) totalEl.textContent = format(summary.total);
        if (checkoutButton) checkoutButton.disabled = cart.size === 0;
        if (payTotal) payTotal.textContent = format(summary.total);

        updateChange();
    };

    const updateChange = () => {
        if (!cashInput || !changeValue) return;

        const summary = totals();
        const method = currentMethod();
        const paid = method === 'tunai' ? parseNumber(cashInput.value) : summary.total;
        const change = paid - summary.total;

        changeValue.textContent = format(Math.max(change, 0));
        changeBox?.classList.toggle('negative', change < 0);
        confirmButton?.classList.toggle('disabled', method === 'tunai' && change < 0);

        if (confirmButton && method === 'tunai') {
            confirmButton.disabled = change < 0;
        }
    };

    const addItem = (product) => {
        const existing = cart.get(product.kode);
        const stock = Number(product.stok || 0);

        if (stock <= 0) {
            showModalError('Jumlah melebihi stok yang tersedia. Stok barang ini habis');
            return;
        }

        if (existing) {
            if (existing.jumlah + 1 > stock) {
                showModalError(`Jumlah melebihi stok yang tersedia. Stok ${product.nama} hanya ${stock}`);
                return;
            }
            existing.jumlah += 1;
        } else {
            cart.set(product.kode, {
                kode: product.kode,
                nama: product.nama,
                harga: Number(product.harga),
                stok: stock,
                satuan: product.satuan,
                jumlah: 1,
            });
        }

        renderCart();
    };

    const changeQuantity = (kode, delta) => {
        const item = cart.get(kode);
        if (!item) return;

        item.jumlah += delta;

        if (item.jumlah <= 0) {
            cart.delete(kode);
        } else if (item.jumlah > item.stok) {
            item.jumlah = item.stok;
            showModalError(`Jumlah melebihi stok yang tersedia. Stok ${item.nama} hanya ${item.stok}`);
        }

        renderCart();
    };

    const escapeHtml = (value) => String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const showModalError = (message) => {
        if (!modalError) return;
        modalError.textContent = message;
        modalError.classList.remove('hidden');
        window.setTimeout(() => modalError.classList.add('hidden'), 4000);
    };

    document.querySelectorAll('.product-card').forEach((card) => {
        card.addEventListener('click', () => {
            addItem({
                kode: card.dataset.kode,
                nama: card.dataset.nama,
                harga: card.dataset.harga,
                stok: card.dataset.stok,
                satuan: card.dataset.satuan,
            });
        });
    });

    cartItems?.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;

        const kode = button.dataset.kode;
        if (button.dataset.action === 'plus') changeQuantity(kode, 1);
        if (button.dataset.action === 'minus') changeQuantity(kode, -1);
        if (button.dataset.action === 'remove') {
            cart.delete(kode);
            renderCart();
        }
    });

    // Pencarian produk.
    const searchInput = document.getElementById('productSearch');
    const productCards = Array.from(document.querySelectorAll('.product-card'));
    const categoryChips = document.querySelectorAll('.category-chip');
    let activeCategory = 'semua';

    const applyFilter = () => {
        const query = (searchInput?.value || '').toLowerCase().trim();

        productCards.forEach((card) => {
            const matchesQuery = !query
                || card.dataset.nama.toLowerCase().includes(query)
                || card.dataset.kode.toLowerCase().includes(query);
            const matchesCategory = activeCategory === 'semua' || card.dataset.kategori === activeCategory;
            card.style.display = matchesQuery && matchesCategory ? '' : 'none';
        });

        document.getElementById('productEmpty')?.classList.toggle(
            'hidden',
            productCards.some((card) => card.style.display !== 'none')
        );
    };

    searchInput?.addEventListener('input', applyFilter);

    categoryChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            activeCategory = chip.dataset.category || 'semua';
            categoryChips.forEach((other) => other.classList.toggle('active', other === chip));
            applyFilter();
        });
    });

    checkoutButton?.addEventListener('click', () => {
        if (cart.size === 0) return;

        const summary = totals();
        if (payTotal) payTotal.textContent = format(summary.total);
        if (cashInput) cashInput.value = '';
        if (changeValue) changeValue.textContent = format(0);
        if (referenceInput) referenceInput.value = '';
        cashFields?.classList.toggle('hidden', currentMethod() !== 'tunai');
        referenceFields?.classList.toggle('hidden', currentMethod() === 'tunai');
        if (modalError) modalError.classList.add('hidden');
        modal?.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        window.setTimeout(() => {
            if (currentMethod() === 'tunai') {
                cashInput?.focus();
            } else {
                referenceInput?.focus();
            }
        }, 120);
    });

    document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
            modal?.classList.add('hidden');
            document.body.style.overflow = '';
        });
    });

    modal?.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    });

    payMethodInputs.forEach((input) => {
        input.addEventListener('change', () => {
            const isCash = currentMethod() === 'tunai';
            cashFields?.classList.toggle('hidden', !isCash);
            referenceFields?.classList.toggle('hidden', isCash);
            if (isCash && referenceInput) referenceInput.value = '';
            const submitLabel = confirmButton?.querySelector('span');
            if (submitLabel) submitLabel.textContent = isCash ? 'Bayar & Cetak Struk' : 'Konfirmasi Pembayaran';
            if (confirmButton) {
                confirmButton.disabled = false;
            }
            updateChange();
            if (isCash) {
                window.setTimeout(() => cashInput?.focus(), 80);
            } else {
                window.setTimeout(() => referenceInput?.focus(), 80);
            }
        });
    });

    cashInput?.addEventListener('input', () => {
        const digits = cashInput.value.replace(/[^0-9]/g, '');
        cashInput.value = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
        updateChange();
    });

    document.querySelectorAll('.quick-cash button').forEach((button) => {
        button.addEventListener('click', () => {
            const summary = totals();
            const value = button.dataset.exact === 'true'
                ? summary.total
                : parseNumber(button.dataset.value || '0');

            if (cashInput) {
                cashInput.value = new Intl.NumberFormat('id-ID').format(value);
                updateChange();
            }
        });
    });

    confirmButton?.addEventListener('click', async () => {
        const summary = totals();
        if (cart.size === 0) return;

        const method = currentMethod();
        const paid = method === 'tunai' ? parseNumber(cashInput?.value || '') : summary.total;
        const reference = (referenceInput?.value || '').trim();

        if (method === 'tunai' && paid < summary.total) {
            showModalError('Nominal tunai kurang dari total belanja');
            return;
        }

        if (method !== 'tunai' && reference.length < 3) {
            showModalError('Nomor referensi pembayaran non-tunai harus diisi');
            referenceInput?.focus();
            return;
        }

        const items = Array.from(cart.values()).map((item) => ({
            kode: item.kode,
            jumlah: item.jumlah,
        }));

        const formData = new URLSearchParams();
        formData.set('_token', csrfToken);
        formData.set('items', JSON.stringify(items));
        formData.set('metode_bayar', method);
        formData.set('nominal_bayar', String(paid));
        formData.set('referensi_bayar', reference);
        formData.set('kunci_idempoten', checkoutToken);

        confirmButton.classList.add('pay-loading');
        confirmButton.disabled = true;
        if (modalError) modalError.classList.add('hidden');

        try {
            const response = await fetch(checkoutUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData.toString(),
            });

            const data = await response.json().catch(() => null);

            if (!response.ok || !data?.ok) {
                showModalError(data?.message || 'Transaksi gagal disimpan. Coba lagi');
                confirmButton.classList.remove('pay-loading');
                confirmButton.disabled = false;
                return;
            }

            window.location.href = data.redirect;
        } catch (error) {
            showModalError('Koneksi ke server gagal. Periksa jaringan lalu coba lagi');
            confirmButton.classList.remove('pay-loading');
            confirmButton.disabled = false;
        }
    });

    renderCart();
})();