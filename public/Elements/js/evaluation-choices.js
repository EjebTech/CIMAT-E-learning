/**
 * Listes enchaînées d'une évaluation. Espace administrateur : Groupe, puis Professeur, qui détermine le module.
 * Espace formateur : Groupe, puis Module.
 */
(() => {
    const choices = JSON.parse(document.querySelector('[data-evaluation-choices]').textContent);

    const fill = (select, items, selected) => {
        const placeholder = select.options[0];
        select.replaceChildren(placeholder, ...items.map((item) => new Option(item.name, item.id)));

        const isAvailable = items.some((item) => String(item.id) === String(selected));

        if (isAvailable) {
            select.value = selected;
        } else {
            select.value = '';
        }
    };

    window.refreshEvaluationChoices = function (form, selectedModule, selectedProfessor) {
        const moduleSelect = form.querySelector('select[name="IdMod"]');
        const professorSelect = form.querySelector('select[name="MatProf"]');
        const modules = choices[form.querySelector('select[name="IdGroupe"]').value] ?? [];

        if (professorSelect) {
            const professors = modules.flatMap((module) => module.professors.map((professor) => ({ id: professor.id, name: `${professor.name} · ${module.name}` })));
            fill(professorSelect, professors, selectedProfessor || (professors.length === 1 ? professors[0].id : ''));

            return;
        }

        // Côté formateur, un groupe n'offre qu'un module : il est présélectionné.
        fill(moduleSelect, modules, selectedModule || (modules.length === 1 ? modules[0].id : ''));
    };

    const forms = [...document.querySelectorAll('form')].filter((form) => form.querySelector('select[name="IdGroupe"]') && form.querySelector('select[name="IdMod"], select[name="MatProf"]'));

    forms.forEach((form) => {
        const moduleSelect = form.querySelector('select[name="IdMod"]');
        const professorSelect = form.querySelector('select[name="MatProf"]');
        const refresh = () => window.refreshEvaluationChoices(form, moduleSelect?.dataset.selected, professorSelect?.dataset.selected);

        form.querySelector('select[name="IdGroupe"]').addEventListener('change', () => window.refreshEvaluationChoices(form));
        moduleSelect?.addEventListener('change', () => window.refreshEvaluationChoices(form, moduleSelect.value));
        form.addEventListener('reset', () => setTimeout(refresh));
        refresh();
    });
})();
