/**
 * CIMAT E-learning - Filtres et recherche des tableaux administrateurs
 */

document.addEventListener('DOMContentLoaded', () => {
    const normalize = (value) => String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();

    document.querySelectorAll('.admin_filter_bar').forEach((filterBar) => {
        const filterButtons = [...filterBar.querySelectorAll('[data-admin-filter]')];
        const searchInput = filterBar.querySelector('[data-admin-search]');

        if (filterButtons.length === 0 && !searchInput) {
            return;
        }

        let activeFilter = 'all';
        const rowSelector = searchInput?.dataset.adminSearch
            || filterButtons.map((button) => button.dataset.filterTarget).find(Boolean);

        if (!rowSelector) {
            return;
        }

        const rows = [...document.querySelectorAll(rowSelector)];

        const applyFilters = () => {
            const searchValue = normalize(searchInput?.value);

            rows.forEach((row) => {
                const categories = normalize(row.dataset.category).split(/\s+/);
                const matchesCategory = activeFilter === 'all'
                    || categories.includes(normalize(activeFilter));
                const matchesSearch = searchValue === ''
                    || normalize(row.textContent).includes(searchValue);

                row.hidden = !(matchesCategory && matchesSearch);
            });
        };

        filterButtons.forEach((button) => {
            button.setAttribute('aria-pressed', button.classList.contains('active') ? 'true' : 'false');

            button.addEventListener('click', () => {
                activeFilter = normalize(button.dataset.adminFilter);

                filterButtons.forEach((item) => {
                    const isActive = item === button;
                    item.classList.toggle('active', isActive);
                    item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });

                applyFilters();
            });
        });

        searchInput?.addEventListener('input', applyFilters);
    });
});
