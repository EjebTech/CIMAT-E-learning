/**
 * CIMAT E-learning - Filtres combinables des pages d'évaluations de l'apprenant.
 * Type, matière, statut et recherche s'appliquent ensemble (ET logique) aux éléments .homework_item.
 */

document.addEventListener('DOMContentLoaded', () => {
    const toolbar = document.querySelector('[data-evaluation-filters]');

    if (!toolbar) {
        return;
    }

    const searchInput = toolbar.querySelector('#evaluationSearchInput');
    const typeSelect = toolbar.querySelector('#evaluationTypeFilter');
    const moduleSelect = toolbar.querySelector('#evaluationModuleFilter');
    const statusSelect = toolbar.querySelector('#evaluationStatusFilter');
    const counter = toolbar.querySelector('#evaluationFilterCount');
    const resetButton = toolbar.querySelector('#evaluationFilterReset');
    const noResult = document.getElementById('evaluationNoResult');
    const items = [...document.querySelectorAll('.homework_item')];
    const sections = [...document.querySelectorAll('[data-filter-section]')];

    const normalize = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();

    const matchesStatus = (item, status) => {
        switch (status) {
            case 'corrige':
                return item.dataset.corrige === '1';
            case 'pas-corrige':
                return item.dataset.corrige === '0';
            case 'note':
                return item.dataset.note === '1';
            case 'pas-note':
                return item.dataset.note === '0';
            default:
                return true;
        }
    };

    const applyFilters = () => {
        const search = normalize(searchInput.value);
        let visibleCount = 0;

        items.forEach((item) => {
            const text = normalize(`${item.querySelector('.hw_title')?.textContent ?? ''} ${item.dataset.category ?? ''}`);
            const isVisible = (typeSelect.value === 'all' || item.dataset.type === typeSelect.value)
                && (moduleSelect.value === 'all' || item.dataset.category === moduleSelect.value)
                && matchesStatus(item, statusSelect.value)
                && text.includes(search);

            item.style.display = isVisible ? '' : 'none';
            visibleCount += isVisible ? 1 : 0;
        });

        // Une liste dont tous les éléments sont masqués disparaît avec son titre.
        sections.forEach((section) => {
            const sectionItems = [...section.querySelectorAll('.homework_item')];

            section.style.display = sectionItems.length > 0 && sectionItems.every((item) => item.style.display === 'none') ? 'none' : '';
        });

        counter.textContent = `${visibleCount} résultat(s)`;

        if (noResult) {
            noResult.hidden = items.length === 0 || visibleCount > 0;
        }
    };

    [typeSelect, moduleSelect, statusSelect].forEach((select) => select.addEventListener('change', applyFilters));
    searchInput.addEventListener('input', applyFilters);

    resetButton.addEventListener('click', () => {
        searchInput.value = '';
        [typeSelect, moduleSelect, statusSelect].forEach((select) => {
            select.value = 'all';
        });
        applyFilters();
    });

    applyFilters();
});
