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
    const nameInput = form.querySelector('#group_name');
    const studentList = form.querySelector('#studentList');
    const studentPlaceholder = form.querySelector('#studentPlaceholder');
    const studentCounter = form.querySelector('#studentCounter');
    const toggleStudents = form.querySelector('#toggleStudents');
    const showAllTeachers = form.querySelector('#showAllTeachers');
    const teacherFields = form.querySelector('#teacherFields');
    const teacherPlaceholder = form.querySelector('#teacherPlaceholder');
    const submitButton = form.querySelector('#submitGroup');
    const missingFields = form.querySelector('#missingFields');

    const selectedFormation = () => data.formations.find(
        (formation) => String(formation.IdForm) === formationSelect.value,
    );
    const sessionIsChosen = () => Boolean(selectedFormation() && monthSelect.value && yearSelect.value);
    const studentBoxes = () => [...studentList.querySelectorAll('input[type=checkbox]')];
    const teacherSelects = () => [...teacherFields.querySelectorAll('select')];

    const defaultName = () => sessionIsChosen()
        ? `${selectedFormation().NomForm} – ${data.mois[monthSelect.value]} ${yearSelect.value}`
        : '';

    const renderStudents = (checkedIds = null) => {
        studentList.replaceChildren();

        const session = `${yearSelect.value}-${monthSelect.value}`;
        const students = sessionIsChosen()
            ? data.etudiants.filter((student) => String(student.IdForm) === formationSelect.value
                && student.SessionInscription === session)
            : [];

        students.forEach((student) => {
            const label = document.createElement('label');
            const box = document.createElement('input');

            box.type = 'checkbox';
            box.name = 'Etudiants[]';
            box.value = student.MatEtud;
            box.checked = checkedIds === null || checkedIds.includes(String(student.MatEtud));
            label.append(box, ` ${student.PrenomEtud} ${student.NomEtud}`);
            studentList.append(label);
        });

        studentPlaceholder.textContent = sessionIsChosen()
            ? "Aucun étudiant n'est inscrit à cette formation pour cette session."
            : 'Choisissez une formation, un mois et une année.';
        studentPlaceholder.hidden = students.length > 0;
    };

    const fillTeacherSelect = (select, selectedId) => {
        const moduleId = select.dataset.module;
        const teachers = data.professeurs.filter(
            (teacher) => showAllTeachers.checked || String(teacher.IdMod) === moduleId,
        );

        select.replaceChildren(new Option('-- Choisir un professeur --', ''));
        teachers.forEach((teacher) => {
            const specialty = data.modules[teacher.IdMod] ?? 'sans spécialité';
            const label = showAllTeachers.checked ? `${teacher.nom} — ${specialty}` : teacher.nom;

            select.add(new Option(label, teacher.MatProf));
        });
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

        setStepState(1, sessionIsChosen());
        setStepState(2, checkedCount > 0);
        setStepState(3, Boolean(selectedFormation()) && teachersComplete);
        setStepState(4, hasName);

        const missing = [];

        if (!sessionIsChosen()) {
            missing.push('choisir la formation, le mois et l’année');
        }
        if (checkedCount === 0) {
            missing.push('cocher au moins un étudiant');
        }
        if (!teachersComplete) {
            missing.push('choisir un professeur pour chaque module');
        }
        if (!hasName) {
            missing.push('saisir le nom du groupe');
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

    [monthSelect, yearSelect].forEach((select) => {
        select.addEventListener('change', () => {
            renderStudents();
            updateDefaultName();
            refresh();
        });
    });

    nameInput.addEventListener('input', () => {
        nameIsAutomatic = false;
        refresh();
    });

    showAllTeachers.addEventListener('change', () => {
        teacherSelects().forEach((select) => fillTeacherSelect(select, select.value));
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

    showAllTeachers.checked = Object.entries(oldTeachers).some(([moduleId, teacherId]) => data.professeurs.some(
        (teacher) => String(teacher.MatProf) === String(teacherId) && String(teacher.IdMod) !== moduleId,
    ));
    renderStudents(data.old?.etudiants ?? null);
    renderTeachers(oldTeachers);

    if (data.old) {
        nameIsAutomatic = nameInput.value === defaultName();
    } else {
        updateDefaultName();
    }

    refresh();
});
