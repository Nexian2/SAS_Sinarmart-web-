/* Sinar Mart — interaksi umum */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    const closeSidebar = () => {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('visible');
        document.body.style.overflow = '';
    };

    menuToggle?.addEventListener('click', () => {
        const opening = !sidebar?.classList.contains('open');
        sidebar?.classList.toggle('open', opening);
        backdrop?.classList.toggle('visible', opening);
        document.body.style.overflow = opening ? 'hidden' : '';
    });

    backdrop?.addEventListener('click', closeSidebar);

    document.querySelectorAll('.sidebar .nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 980) closeSidebar();
        });
    });

    // Tutup flash message.
    document.querySelectorAll('.alert').forEach((alert) => {
        const close = alert.querySelector('.alert-close');
        close?.addEventListener('click', () => alert.remove());

        if (alert.dataset.autohide !== 'false') {
            window.setTimeout(() => {
                alert.style.transition = 'opacity 220ms ease, transform 220ms ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(12px)';
                window.setTimeout(() => alert.remove(), 240);
            }, 6500);
        }
    });

    // Konfirmasi aksi penting.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        });
    });

    // Tombol tampil / sembunyikan password.
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.getElementById(button.dataset.togglePassword);
            if (!target) return;

            const show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            button.innerHTML = show
                ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>'
                : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';
        });
    });

    // Filter otomatis saat select berubah.
    document.querySelectorAll('[data-auto-submit]').forEach((field) => {
        field.addEventListener('change', () => field.closest('form')?.submit());
    });

    // Tombol cetak.
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    // Modal generik.
    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const modal = document.getElementById(button.dataset.modalOpen);
            modal?.classList.remove('hidden');
            modal?.querySelector('input, select, textarea, button')?.focus();
            document.body.style.overflow = 'hidden';
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('.modal-backdrop')?.classList.add('hidden');
            document.body.style.overflow = '';
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdropElement) => {
        backdropElement.addEventListener('click', (event) => {
            if (event.target === backdropElement) {
                backdropElement.classList.add('hidden');
                document.body.style.overflow = '';
            }
        });
    });
});