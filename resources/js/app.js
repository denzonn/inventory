import './bootstrap';

// Perilaku app shell, diambil dari <script> desain Stitch (public/html/*.html).
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebar-toggle');
    if (sidebar && toggleBtn) {
        const toggleIcon = document.getElementById('sidebar-toggle-icon');
        const labels = sidebar.querySelectorAll('.sidebar-label');
        const apply = (collapsed) => {
            sidebar.classList.toggle('w-64', !collapsed);
            sidebar.classList.toggle('w-20', collapsed);
            toggleBtn.setAttribute('aria-expanded', String(!collapsed));
            toggleIcon.textContent = collapsed ? 'menu' : 'dock_to_left';
            labels.forEach((el) => el.classList.toggle('hidden', collapsed));
            // Mode ikon: semua grup tampil (CSS), jadi item harus bisa diklik.
            sidebar.querySelectorAll('.group-panel').forEach((p) => { p.inert = !collapsed && !p.classList.contains('is-open'); });
        };
        apply(localStorage.getItem('sidebar-collapsed') === '1');
        toggleBtn.addEventListener('click', () => {
            const collapsed = !sidebar.classList.contains('w-20');
            localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
            apply(collapsed);
        });
    }

    document.querySelectorAll('.group-toggle').forEach((btn) => {
        btn.addEventListener('click', () => {
            const panel = btn.closest('[data-menu-group]').querySelector('.group-panel');
            const icon = btn.querySelector('.material-symbols-outlined');
            const open = btn.getAttribute('aria-expanded') !== 'true';
            btn.setAttribute('aria-expanded', String(open));
            panel.classList.toggle('is-open', open);
            panel.inert = !open; // item di grup tertutup tidak bisa di-tab
            icon?.classList.toggle('-rotate-90', !open);
        });
    });

    // Dropdown generik: [data-dropdown] > .dropdown-trigger + .dropdown-menu
    const dropdowns = document.querySelectorAll('[data-dropdown]');
    const closeAll = () => dropdowns.forEach((dd) => {
        dd.querySelector('.dropdown-menu')?.classList.add('hidden');
        dd.querySelector('.dropdown-trigger')?.setAttribute('aria-expanded', 'false');
    });
    dropdowns.forEach((dd) => {
        const trigger = dd.querySelector('.dropdown-trigger');
        const menu = dd.querySelector('.dropdown-menu');
        if (!trigger || !menu) return;
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const wasHidden = menu.classList.contains('hidden');
            closeAll();
            if (wasHidden) {
                menu.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
        menu.addEventListener('click', (e) => e.stopPropagation());
    });
    document.addEventListener('click', closeAll);

    // Tampil/sembunyikan password (inventra_masuk.html)
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.querySelector('.material-symbols-outlined').textContent = show ? 'visibility_off' : 'visibility';
        });
    });

    // Switch (role=switch) dengan hidden input 1/0 di dalamnya (components/switch.blade.php)
    document.querySelectorAll('[data-switch]').forEach((sw) => {
        sw.addEventListener('click', () => {
            const next = sw.getAttribute('aria-checked') !== 'true';
            sw.setAttribute('aria-checked', String(next));
            sw.classList.toggle('bg-primary', next);
            sw.classList.toggle('bg-outline', !next);
            const knob = sw.querySelector('.switch-knob');
            knob?.classList.toggle('translate-x-5', next);
            knob?.classList.toggle('translate-x-0', !next);
            const input = sw.querySelector('input[type=hidden]');
            if (input) input.value = next ? '1' : '0';
        });
    });

    // Tab generik: [data-tabs] > [data-tab-target="panel-id"]; kelas aktif/nonaktif di data-on / data-off
    document.querySelectorAll('[data-tabs]').forEach((group) => {
        const buttons = group.querySelectorAll('[data-tab-target]');
        buttons.forEach((btn) => btn.addEventListener('click', () => {
            buttons.forEach((b) => {
                const active = b === btn;
                b.setAttribute('aria-selected', String(active));
                (b.dataset.on || '').split(' ').filter(Boolean).forEach((c) => b.classList.toggle(c, active));
                (b.dataset.off || '').split(' ').filter(Boolean).forEach((c) => b.classList.toggle(c, !active));
                const panel = document.getElementById(b.dataset.tabTarget);
                if (panel) panel.hidden = !active;
            });
        }));
    });

    // Konfirmasi sebelum submit form berbahaya (hapus/nonaktifkan)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // Filter yang langsung submit saat berubah
    document.querySelectorAll('[data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form.submit());
    });
});
