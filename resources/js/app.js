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
            const items = btn.closest('[data-menu-group]').querySelector('.group-items');
            const icon = btn.querySelector('.material-symbols-outlined');
            const expanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', String(!expanded));
            items.classList.toggle('hidden', expanded);
            icon?.classList.toggle('-rotate-90', expanded);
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
});
