/**
 * Affiche uniquement les cases des groupes du professeur choisi dans le formulaire d'un cours.
 */
window.refreshCourseGroups = function (form) {
    const block = form.querySelector('[data-course-groups]');
    const professorId = form.querySelector('select[name="MatProf"]').value;
    let visibleCount = 0;

    block.querySelectorAll('input[name="Groupes[]"]').forEach((box) => {
        const isManaged = box.dataset.professeurs.split(',').includes(professorId);
        box.closest('label').style.display = isManaged ? 'flex' : 'none';

        if (isManaged) {
            visibleCount++;
        } else {
            box.checked = false;
        }
    });

    const emptyMessage = block.querySelector('[data-course-groups-empty]');
    emptyMessage.textContent = professorId
        ? 'Ce professeur ne gère aucun groupe.'
        : "Choisissez d'abord un professeur";
    emptyMessage.hidden = visibleCount > 0;
};

document.addEventListener('change', (event) => {
    if (event.target.matches('select[name="MatProf"]') && event.target.form.querySelector('[data-course-groups]')) {
        window.refreshCourseGroups(event.target.form);
    }
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-course-groups]').forEach((block) => {
        window.refreshCourseGroups(block.closest('form'));
    });
});
