/**
 * CIMAT E-learning - Formulaire de création d'un groupe (Espace Administrateur)
 */

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('createGroupForm');
    const data = window.groupFormData;

    if (!form || !data) {
        return;
    }

    const formationSelect = form.querySelector('#group_formation');
    const monthSelect = form.querySelector('#group_session_month');
    const yearSelect = form.querySelector('#group_session_year');
    const endMonthSelect = form.querySelector('#group_session_end_month');
    const endYearSelect = form.querySelector('#group_session_end_year');
    const nameInput = form.querySelector('#group_name');
    const studentList = form.querySelector('#studentList');
    const studentPlaceholder = form.querySelector('#studentPlaceholder');
    const studentCounter = form.querySelector('#studentCounter');
    const toggleStudents = form.querySelector('#toggleStudents');
    const teacherFields = form.querySelector('#teacherFields');
    const teacherPlaceholder = form.querySelector('#teacherPlaceholder');
    const submitButton = form.querySelector('#submitGroup');
    const missingFields = form.querySelector('#missingFields');

    const selectedFormation = () => data.formations.find(
        (formation) => String(formation.IdForm) === formationSelect.value,
    );
    const sessionIsChosen = () => Boolean(
        selectedFormation() && monthSelect.value && yearSelect.value && endMonthSelect.value && endYearSelect.value,
    );
    const studentBoxes = () => [...studentList.querySelectorAll('input[type=checkbox]:not(:disabled)')];
    const chosenSession = () => (monthSelect.value && yearSelect.value ? `${yearSelect.value}-${monthSelect.value}` : null);
    const teacherSelects = () => [...teacherFields.querySelectorAll('select')];

    const defaultName = () => sessionIsChosen()
        ? `${selectedFormation().NomForm} `
        : '';

    const registrationLabel = (session) => {
        const [year, month] = String(session ?? '').split('-');

        return data.mois[month]
            ? `Inscrit en ${data.mois[month].toLowerCase()} ${year}`
            : 'Inscription non renseignée';
    };

    const renderStudents = (checkedIds = null) => {
        studentList.replaceChildren();

        const students = selectedFormation()
            ? data.etudiants.filter((student) => String(student.IdForm) === formationSelect.value)
            : [];

        students.forEach((student) => {
            const label = document.createElement('label');
            const box = document.createElement('input');
            const registration = document.createElement('small');

            box.type = 'checkbox';
            box.name = 'Etudiants[]';
            box.value = student.MatEtud;
            const hasFailedSession = chosenSession() !== null && (student.SessionsEchouees ?? []).includes(chosenSession());

            box.checked = !hasFailedSession && (checkedIds === null || checkedIds.includes(String(student.MatEtud)));
            box.disabled = hasFailedSession;
            registration.style.color = hasFailedSession ? '#b91c1c' : '#64748b';
            registration.textContent = hasFailedSession
                ? 'A échoué à cette session : il/elle doit rejoindre une autre session'
                : registrationLabel(student.SessionInscription);
            label.append(box, ` ${student.NomEtud} ${student.PrenomEtud} `, registration);
            studentList.append(label);
        });

        studentPlaceholder.textContent = selectedFormation()
            ? "Aucun étudiant de cette formation n'est sans groupe."
            : 'Choisissez une formation.';
        studentPlaceholder.hidden = students.length > 0;
    };

    const fillTeacherSelect = (select, selectedId) => {
        const moduleId = select.dataset.module;
        const teachers = data.professeurs.filter((teacher) => String(teacher.IdMod) === moduleId);

        select.replaceChildren(new Option('-- Choisir un professeur --', ''));
        teachers.forEach((teacher) => select.add(new Option(teacher.nom, teacher.MatProf)));
        select.value = teachers.some((teacher) => String(teacher.MatProf) === selectedId) ? selectedId : '';
    };

    const renderTeachers = (selected = {}) => {
        const formation = selectedFormation();
        const moduleIds = formation ? formation.modules.map(String) : [];

        teacherFields.replaceChildren();
        moduleIds.forEach((moduleId) => {
            const group = document.createElement('div');
            const label = document.createElement('label');
            const select = document.createElement('select');

            group.className = 'admin_form_group';
            select.id = `group_teacher_${moduleId}`;
            select.name = `Professeurs[${moduleId}]`;
            select.dataset.module = moduleId;
            label.htmlFor = select.id;
            label.textContent = data.modules[moduleId];
            group.append(label, select);
            teacherFields.append(group);
            fillTeacherSelect(select, String(selected[moduleId] ?? ''));
        });

        teacherPlaceholder.textContent = formation
            ? "Cette formation n'a aucun module."
            : 'Choisissez une formation.';
        teacherPlaceholder.hidden = moduleIds.length > 0;
    };

    const setStepState = (step, complete) => {
        const badge = form.querySelector(`[data-step="${step}"]`);

        badge.classList.toggle('is_complete', complete);
        badge.textContent = complete ? '✓' : step;
    };

    const refresh = () => {
        const boxes = studentBoxes();
        const checkedCount = boxes.filter((box) => box.checked).length;
        const teachersComplete = teacherSelects().every((select) => select.value !== '');
        const hasName = nameInput.value.trim() !== '';

        studentCounter.textContent = `${checkedCount} étudiants sélectionnés sur ${boxes.length}`;
        studentCounter.hidden = boxes.length === 0;
        toggleStudents.textContent = checkedCount === boxes.length ? 'Tout désélectionner' : 'Tout sélectionner';
        toggleStudents.hidden = boxes.length === 0;

        setStepState(1, sessionIsChosen() && hasName);
        setStepState(2, checkedCount > 0);
        setStepState(3, Boolean(selectedFormation()) && teachersComplete);

        const missing = [];

        if (!sessionIsChosen()) {
            missing.push('choisir la formation, la session de début et la session de fin');
        }
        if (!hasName) {
            missing.push('saisir le nom du groupe');
        }
        if (checkedCount === 0) {
            missing.push('cocher au moins un étudiant');
        }
        if (!teachersComplete) {
            missing.push('choisir un professeur pour chaque module');
        }

        submitButton.disabled = missing.length > 0;
        missingFields.textContent = missing.length > 0 ? `Il reste à : ${missing.join(', ')}.` : '';
    };

    // Le nom suit la formation et la session tant qu'il n'a pas été modifié à la main.
    let nameIsAutomatic = true;

    const updateDefaultName = () => {
        if (nameIsAutomatic) {
            nameInput.value = defaultName();
        }
    };

    formationSelect.addEventListener('change', () => {
        renderStudents();
        renderTeachers();
        updateDefaultName();
        refresh();
    });

    [monthSelect, yearSelect, endMonthSelect, endYearSelect].forEach((select) => {
        select.addEventListener('change', () => {
            if (select === monthSelect || select === yearSelect) {
                renderStudents(studentBoxes().filter((box) => box.checked).map((box) => box.value));
            }

            updateDefaultName();
            refresh();
        });
    });

    nameInput.addEventListener('input', () => {
        nameIsAutomatic = false;
        refresh();
    });

    toggleStudents.addEventListener('click', () => {
        const boxes = studentBoxes();
        const checkAll = boxes.some((box) => !box.checked);

        boxes.forEach((box) => {
            box.checked = checkAll;
        });
        refresh();
    });

    studentList.addEventListener('change', refresh);
    teacherFields.addEventListener('change', refresh);

    // Rétablit la saisie après une erreur de validation.
    const oldTeachers = data.old?.professeurs ?? {};

    renderStudents(data.old?.etudiants ?? null);
    renderTeachers(oldTeachers);

    if (data.old) {
        nameIsAutomatic = nameInput.value === defaultName();
    } else {
        updateDefaultName();
    }

    refresh();
});
