@extends('template-admin')
@section('title', 'Devoirs & Évaluations')

@section('content')
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Gestion des Devoirs &amp; Évaluations</h1>
            <p>Supervisez les travaux pratiques, devoirs de maison et examens blancs des apprenants.</p>
        </div>
        <div class="admin_page_actions">
            <a href="{{ route('Admin.list-correction') }}" class="btn_admin_secondary">
                <i class="fa-solid fa-list-check"></i> Voir les corrections
            </a>
            <button class="btn_admin_primary" type="button" data-modal-open="createExerciseModal">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Créer un devoir / évaluation
            </button>
        </div>
    </div>

    <section class="admin_stats_grid">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-clipboard-question"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_exercises }}</span>
                <span class="admin_stat_lbl">Devoirs et évaluations</span>
            </div>
        </div>
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_green"><i class="fa-solid fa-circle-check"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $active_exercises }}</span>
                <span class="admin_stat_lbl">En cours</span>
            </div>
        </div>
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_orange"><i class="fa-solid fa-file-pen"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_evaluations }}</span>
                <span class="admin_stat_lbl">Évaluations / QCM</span>
            </div>
        </div>
    </section>

    <div class="admin_filter_bar">
        <div class="admin_filter_group">
            <button class="admin_filter_pill active" type="button" data-filter="all">Tous les devoirs</button>
            <button class="admin_filter_pill" type="button" data-filter="active">En cours</button>
            <button class="admin_filter_pill" type="button" data-filter="exam">Évaluations / Examens</button>
            <button class="admin_filter_pill" type="button" data-filter="finished">Clôturés</button>
        </div>
        <div class="admin_filter_search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" id="exerciseSearchInput" placeholder="Rechercher un devoir ou une évaluation...">
        </div>
    </div>

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-pen-ruler"></i> Liste des devoirs &amp; examens</h2>
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Intitulé</th>
                        <th>Module / Type</th>
                        <th>Groupe cible</th>
                        <th>Date limite</th>
                        <th>Copies rendues</th>
                        <th>Statut</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($exercises as $exercise)
                        @php
                            $isFinished = $exercise->deadline->lt(today());
                            $typeCategory = $exercise->type === 'homework' ? '' : 'exam';
                            $statusCategory = $isFinished ? 'finished' : 'active';
                        @endphp
                        <tr class="exercise_item_row" data-category="{{ trim($typeCategory . ' ' . $statusCategory) }}">
                            <td>
                                <div class="table_user_cell">
                                    <span class="table_avatar" style="background: #e0f2fe; color: #0284c7;">
                                        <i class="fa-solid fa-clipboard-list"></i>
                                    </span>
                                    <div>
                                        <strong>{{ $exercise->title }}</strong>
                                        @if ($exercise->instructions)
                                            <small>{{ Str::limit($exercise->instructions, 70) }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge_status badge_info">{{ $exercise->module }}</span>
                                <small style="display:block;">{{ strtoupper($exercise->type) }} · {{ $exercise->max_score }} pts</small>
                            </td>
                            <td>{{ $exercise->target_group }}</td>
                            <td><strong>{{ $exercise->deadline->format('d/m/Y') }}</strong></td>
                            <td>—</td>
                            <td>
                                @if ($isFinished)
                                    <span class="badge_status badge_info">Clôturé</span>
                                @else
                                    <span class="badge_status badge_success">En cours</span>
                                @endif
                            </td>
                            <td>
                                <div class="table_actions">
                                    @if ($exercise->attachment_path)
                                        <a href="{{ asset('storage/' . $exercise->attachment_path) }}"
                                            class="action_icon_btn" title="Télécharger le sujet"
                                            target="_blank" rel="noopener noreferrer">
                                            <i class="fa-regular fa-file-lines"></i>
                                        </a>
                                    @endif
                                    <button
                                        class="action_icon_btn btn_edit_exercise"
                                        type="button"
                                        title="Modifier"
                                        data-id="{{ $exercise->id }}"
                                        data-action="{{ route('Admin.update-exercise', $exercise) }}"
                                        data-title="{{ $exercise->title }}"
                                        data-module="{{ $exercise->module }}"
                                        data-target-group="{{ $exercise->target_group }}"
                                        data-type="{{ $exercise->type }}"
                                        data-deadline="{{ $exercise->deadline->format('Y-m-d') }}"
                                        data-max-score="{{ $exercise->max_score }}"
                                        data-teacher-name="{{ $exercise->teacher_name }}"
                                        data-instructions="{{ $exercise->instructions }}">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('Admin.delete-exercise', $exercise) }}"
                                        method="POST" style="display:inline;"
                                        onsubmit="return confirm('Supprimer ce devoir définitivement ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action_icon_btn btn_delete" title="Supprimer">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:2.5rem;color:#64748b;">
                                <i class="fa-solid fa-clipboard-question" style="font-size:2rem;opacity:.3;"></i>
                                <p style="margin-top:.8rem;">Aucun devoir ou examen n'a encore été créé.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-center">
            {{ $exercises->links() }}
        </div>
    </div>

    <div class="admin_modal" id="createExerciseModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-clipboard-question"></i>
                    <div>
                        <h2>Créer un devoir ou une évaluation</h2>
                        <p>Définissez un travail à rendre ou un test pour les apprenants.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createExerciseModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Admin.create-exercise') }}" enctype="multipart/form-data">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="hw_title">Titre du devoir ou de l'épreuve</label>
                            <input type="text" id="hw_title" name="title" value="{{ old('title') }}" required>
                            @error('title')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="hw_module">Module</label>
                            <input type="text" id="hw_module" name="module" value="{{ old('module') }}" required>
                            @error('module')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="hw_group">Groupe concerné</label>
                            <input type="text" id="hw_group" name="target_group" value="{{ old('target_group') }}" required>
                            @error('target_group')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="hw_type">Type de devoir</label>
                            <select id="hw_type" name="type" required>
                                <option value="homework" @selected(old('type') === 'homework')>Devoir de maison</option>
                                <option value="exam" @selected(old('type') === 'exam')>Évaluation / Examen</option>
                                <option value="qcm" @selected(old('type') === 'qcm')>QCM en ligne</option>
                            </select>
                            @error('type')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="hw_deadline">Date limite</label>
                            <input type="date" id="hw_deadline" name="deadline"
                                value="{{ old('deadline', today()->addDays(7)->toDateString()) }}" required>
                            @error('deadline')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="hw_max_score">Note maximale</label>
                            <input type="number" id="hw_max_score" name="max_score"
                                value="{{ old('max_score', 20) }}" min="1" max="100" step="0.5" required>
                            @error('max_score')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="hw_teacher">Professeur responsable</label>
                            <input type="text" id="hw_teacher" name="teacher_name" value="{{ old('teacher_name') }}" required>
                            @error('teacher_name')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="hw_instructions">Instructions détaillées</label>
                            <textarea id="hw_instructions" name="instructions" rows="3">{{ old('instructions') }}</textarea>
                            @error('instructions')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="hw_attachment">Sujet ou document ressource (facultatif)</label>
                            <input type="file" id="hw_attachment" name="attachment"
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip">
                            @error('attachment')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createExerciseModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">
                        <i class="fa-solid fa-paper-plane"></i> Publier
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <div class="admin_modal" id="editExerciseModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <div>
                        <h2>Modifier le devoir ou l'évaluation</h2>
                        <p>Modifiez les informations, la date limite ou le sujet joint.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editExerciseModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editExerciseForm" action="" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="ExerciseEditId" id="exercise_edit_id">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="edit_hw_title">Titre</label>
                            <input type="text" id="edit_hw_title" name="title" required>
                            @error('title')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_hw_module">Module</label>
                            <input type="text" id="edit_hw_module" name="module" required>
                            @error('module')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_hw_group">Groupe concerné</label>
                            <input type="text" id="edit_hw_group" name="target_group" required>
                            @error('target_group')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_hw_type">Type</label>
                            <select id="edit_hw_type" name="type" required>
                                <option value="homework">Devoir de maison</option>
                                <option value="exam">Évaluation / Examen</option>
                                <option value="qcm">QCM en ligne</option>
                            </select>
                            @error('type')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_hw_deadline">Date limite</label>
                            <input type="date" id="edit_hw_deadline" name="deadline" required>
                            @error('deadline')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_hw_max_score">Note maximale</label>
                            <input type="number" id="edit_hw_max_score" name="max_score"
                                min="1" max="100" step="0.5" required>
                            @error('max_score')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_hw_teacher">Professeur responsable</label>
                            <input type="text" id="edit_hw_teacher" name="teacher_name" required>
                            @error('teacher_name')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_hw_instructions">Instructions</label>
                            <textarea id="edit_hw_instructions" name="instructions" rows="3"></textarea>
                            @error('instructions')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_hw_attachment">Remplacer le sujet (facultatif)</label>
                            <input type="file" id="edit_hw_attachment" name="attachment"
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip">
                            @error('attachment')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="editExerciseModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">
                        <i class="fa-solid fa-floppy-disk"></i> Enregistrer
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterButtons = document.querySelectorAll('.admin_filter_bar [data-filter]');
            const exerciseRows = document.querySelectorAll('.exercise_item_row');
            const searchInput = document.getElementById('exerciseSearchInput');
            let currentFilter = 'all';

            function filterExercises() {
                const searchTerm = searchInput.value.toLowerCase().trim();

                exerciseRows.forEach((row) => {
                    const categories = (row.dataset.category || '').split(/\s+/);
                    const matchesCategory = currentFilter === 'all' || categories.includes(currentFilter);
                    const matchesSearch = row.textContent.toLowerCase().includes(searchTerm);
                    row.hidden = !(matchesCategory && matchesSearch);
                });
            }

            filterButtons.forEach((button) => {
                button.addEventListener('click', function () {
                    filterButtons.forEach((filterButton) => filterButton.classList.remove('active'));
                    this.classList.add('active');
                    currentFilter = this.dataset.filter;
                    filterExercises();
                });
            });

            searchInput.addEventListener('input', filterExercises);

            const editForm = document.getElementById('editExerciseForm');
            const editFields = {
                title: 'edit_hw_title',
                module: 'edit_hw_module',
                targetGroup: 'edit_hw_group',
                type: 'edit_hw_type',
                deadline: 'edit_hw_deadline',
                maxScore: 'edit_hw_max_score',
                teacherName: 'edit_hw_teacher',
                instructions: 'edit_hw_instructions',
            };

            document.querySelectorAll('.btn_edit_exercise').forEach((button) => {
                button.addEventListener('click', function () {
                    editForm.action = this.dataset.action;
                    document.getElementById('exercise_edit_id').value = this.dataset.id;

                    Object.entries(editFields).forEach(([dataKey, fieldId]) => {
                        document.getElementById(fieldId).value = this.dataset[dataKey] || '';
                    });

                    window.openAdminModal('editExerciseModal');
                });
            });

            @if ($errors->any())
                const editId = @json(old('ExerciseEditId'));

                if (editId) {
                    editForm.action = @json(route('Admin.update-exercise', old('ExerciseEditId', 0)));
                    document.getElementById('exercise_edit_id').value = editId;

                    const oldEditValues = {
                        title: @json(old('title', '')),
                        module: @json(old('module', '')),
                        targetGroup: @json(old('target_group', '')),
                        type: @json(old('type', '')),
                        deadline: @json(old('deadline', '')),
                        maxScore: @json(old('max_score', '')),
                        teacherName: @json(old('teacher_name', '')),
                        instructions: @json(old('instructions', '')),
                    };

                    Object.entries(editFields).forEach(([fieldName, fieldId]) => {
                        document.getElementById(fieldId).value = oldEditValues[fieldName] || '';
                    });
                    document.getElementById('editExerciseModal').removeAttribute('hidden');
                    document.getElementById('editExerciseModal').classList.add('active');
                    document.body.classList.add('modal-open');
                } else {
                    document.getElementById('createExerciseModal').removeAttribute('hidden');
                    document.getElementById('createExerciseModal').classList.add('active');
                    document.body.classList.add('modal-open');
                }
            @endif
        });
    </script>
@endsection
