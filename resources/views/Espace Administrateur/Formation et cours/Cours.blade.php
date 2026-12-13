@extends('template-admin')
@section('title', 'Cours & Ressources')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_course_id');
    @endphp

    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Cours &amp; Ressources pédagogiques</h1>
            <p>Gérez les cours, leurs modules, leurs professeurs et leurs supports.</p>
        </div>
        <div class="admin_page_actions">
            <button class="btn_admin_primary" type="button" data-modal-open="createCourseModal">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Ajouter un cours
            </button>
        </div>
    </div>

    <section class="admin_stats_grid" aria-label="Statistiques des cours">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-book"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_courses }}</span>
                <span class="admin_stat_lbl">Total des cours</span>
            </div>
        </div>
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_orange"><i class="fa-regular fa-file-pdf"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_pdf }}</span>
                <span class="admin_stat_lbl">Cours PDF</span>
            </div>
        </div>
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_green"><i class="fa-solid fa-play"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_video }}</span>
                <span class="admin_stat_lbl">Cours vidéo</span>
            </div>
        </div>
    </section>

    <div class="admin_filter_bar">
        <div class="admin_filter_group">
            <button class="admin_filter_pill active" type="button" data-admin-filter="all"
                data-filter-target=".course_item_row">Tous ({{ $total_courses }})</button>
            <button class="admin_filter_pill" type="button" data-admin-filter="pdf"
                data-filter-target=".course_item_row">PDF ({{ $total_pdf }})</button>
            <button class="admin_filter_pill" type="button" data-admin-filter="video"
                data-filter-target=".course_item_row">Vidéos ({{ $total_video }})</button>
        </div>
        <div class="admin_filter_search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" placeholder="Rechercher un cours par titre..." data-admin-search=".course_item_row">
        </div>
    </div>

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-layer-group"></i> Liste des cours</h2>
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Titre du cours</th>
                        <th>Type</th>
                        <th>Module</th>
                        <th>Professeur</th>
                        <th>Groupes</th>
                        <th>Date d'ajout</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($courses as $course)
                        <tr class="course_item_row" data-category="{{ strtolower($course->TypeCours) }}">
                            <td>
                                <div class="table_user_cell">
                                    <span class="table_avatar" style="background:#e0f2fe;color:#0284c7;">
                                        <i class="fa-solid fa-book-open"></i>
                                    </span>
                                    <div>
                                        <strong>{{ $course->TitreCours }}</strong>
                                        @if ($course->DescCours)
                                            <small>{{ Str::limit($course->DescCours, 60) }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge_status badge_info">{{ strtoupper($course->TypeCours) }}</span></td>
                            <td>{{ $course->module?->NomMod ?? '—' }}</td>
                            <td>{{ $course->professeur?->nom_complet ?? '—' }}</td>
                            <td>{{ $course->groupes->pluck('NomGroupe')->implode(', ') ?: 'Aucun groupe' }}</td>
                            <td>{{ $course->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <div class="table_actions">
                                    @if ($course->FichierCours)
                                        <a href="{{ Storage::disk('public')->url($course->FichierCours) }}"
                                            target="_blank" rel="noopener noreferrer" class="action_icon_btn" title="Consulter le fichier">
                                            <i class="fa-regular fa-eye"></i>
                                        </a>
                                    @elseif ($course->UrlCours)
                                        <a href="{{ $course->UrlCours }}" target="_blank" rel="noopener noreferrer"
                                            class="action_icon_btn" title="Ouvrir l’URL du cours">
                                            <i class="fa-regular fa-eye"></i>
                                        </a>
                                    @endif
                                    <button
                                        type="button"
                                        class="action_icon_btn btn_edit_course"
                                        data-modal-open="editCourseModal"
                                        data-id="{{ $course->IdCours }}"
                                        data-title="{{ $course->TitreCours }}"
                                        data-description="{{ $course->DescCours }}"
                                        data-type="{{ $course->TypeCours }}"
                                        data-module="{{ $course->IdMod }}"
                                        data-professor="{{ $course->MatProf }}"
                                        data-url="{{ $course->UrlCours }}"
                                        data-groups="{{ $course->groupes->pluck('IdGroupe')->implode(',') }}"
                                        title="Modifier">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('Administrateur.supprimer-cours', $course) }}" method="POST"
                                        onsubmit="return confirm('Supprimer ce cours définitivement ?');">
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
                                <i class="fa-solid fa-book-open" style="font-size:2rem;opacity:.3;"></i>
                                <p style="margin-top:.8rem;">Aucun cours n'a encore été ajouté.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-center">{{ $courses->links() }}</div>
    </div>

    <div class="admin_modal" id="createCourseModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-book-open"></i>
                    <div>
                        <h2>Ajouter un cours</h2>
                        <p>Renseignez le cours et ses éléments associés.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createCourseModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Administrateur.creer-cours') }}" enctype="multipart/form-data">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="create_course_title">Titre du cours</label>
                            <input id="create_course_title" type="text" name="TitreCours" value="{{ old('TitreCours') }}" required>
                            @error('TitreCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="create_course_description">Description</label>
                            <textarea id="create_course_description" name="DescCours" rows="3">{{ old('DescCours') }}</textarea>
                            @error('DescCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="create_course_type">Type du cours</label>
                            <select id="create_course_type" name="TypeCours" required>
                                <option value="pdf" @selected(old('TypeCours') === 'pdf')>PDF</option>
                                <option value="video" @selected(old('TypeCours') === 'video')>Vidéo</option>
                            </select>
                            @error('TypeCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="create_course_module">Module</label>
                            <select id="create_course_module" name="IdMod" required>
                                <option value="">-- Choisir un module --</option>
                                @foreach ($modules as $module)
                                    <option value="{{ $module->IdMod }}" @selected(old('IdMod') == $module->IdMod)>
                                        {{ $module->NomMod }}
                                    </option>
                                @endforeach
                            </select>
                            @error('IdMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="create_course_professor">Professeur</label>
                            <select id="create_course_professor" name="MatProf" required>
                                <option value="">-- Choisir un professeur --</option>
                                @foreach ($professeurs as $professeur)
                                    <option value="{{ $professeur->MatProf }}" @selected(old('MatProf') == $professeur->MatProf)>
                                        {{ $professeur->PrenomProf }} {{ $professeur->NomProf }}
                                    </option>
                                @endforeach
                            </select>
                            @error('MatProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="create_course_file">Fichier (facultatif)</label>
                            <input id="create_course_file" type="file" name="FichierCours" accept=".pdf,video/*" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF ou vidéo · Taille maximale : 5 Mo</small>
                            @error('FichierCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        @include('Espace Administrateur.partials.course-groups', ['professeurs' => $professeurs, 'checked' => $editFailed ? [] : (array) old('Groupes', [])])
                        <div class="admin_form_group col_full">
                            <label for="create_course_url">URL (facultative)</label>
                            <input id="create_course_url" type="url" name="UrlCours" value="{{ old('UrlCours') }}">
                            @error('UrlCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createCourseModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Enregistrer le cours</button>
                </footer>
            </form>
        </div>
    </div>

    <div class="admin_modal" id="editCourseModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <div>
                        <h2>Modifier le cours</h2>
                        <p>Modifiez les informations ou remplacez le fichier.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editCourseModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editCourseForm" action="" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="editing_course_id" id="edit_course_id">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="edit_course_title">Titre du cours</label>
                            <input id="edit_course_title" type="text" name="TitreCours" required>
                            @error('TitreCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_course_description">Description</label>
                            <textarea id="edit_course_description" name="DescCours" rows="3"></textarea>
                            @error('DescCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_course_type">Type du cours</label>
                            <select id="edit_course_type" name="TypeCours" required>
                                <option value="pdf">PDF</option>
                                <option value="video">Vidéo</option>
                            </select>
                            @error('TypeCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_course_module">Module</label>
                            <select id="edit_course_module" name="IdMod" required>
                                @foreach ($modules as $module)
                                    <option value="{{ $module->IdMod }}">{{ $module->NomMod }}</option>
                                @endforeach
                            </select>
                            @error('IdMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_course_professor">Professeur</label>
                            <select id="edit_course_professor" name="MatProf" required>
                                @foreach ($professeurs as $professeur)
                                    <option value="{{ $professeur->MatProf }}">
                                        {{ $professeur->PrenomProf }} {{ $professeur->NomProf }}
                                    </option>
                                @endforeach
                            </select>
                            @error('MatProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_course_file">Remplacer le fichier (facultatif)</label>
                            <input id="edit_course_file" type="file" name="FichierCours" accept=".pdf,video/*" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF ou vidéo · Taille maximale : 5 Mo</small>
                            @error('FichierCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        @include('Espace Administrateur.partials.course-groups', ['professeurs' => $professeurs, 'checked' => []])
                        <div class="admin_form_group col_full">
                            <label for="edit_course_url">URL (facultative)</label>
                            <input id="edit_course_url" type="url" name="UrlCours">
                            @error('UrlCours')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="editCourseModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Enregistrer les modifications</button>
                </footer>
            </form>
        </div>
    </div>

    <script src="{{ asset('Elements/js/course-groups.js') }}"></script>
    <script>
        document.querySelectorAll('.btn_edit_course').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('editCourseForm');
                form.action = `/Admin/Update-courses/${button.dataset.id}`;
                form.querySelector('#edit_course_id').value = button.dataset.id ?? '';
                form.querySelector('#edit_course_title').value = button.dataset.title ?? '';
                form.querySelector('#edit_course_description').value = button.dataset.description ?? '';
                form.querySelector('#edit_course_type').value = button.dataset.type ?? 'pdf';
                form.querySelector('#edit_course_module').value = button.dataset.module ?? '';
                form.querySelector('#edit_course_professor').value = button.dataset.professor ?? '';
                form.querySelector('#edit_course_url').value = button.dataset.url ?? '';
                const selectedGroups = (button.dataset.groups ?? '').split(',');
                form.querySelectorAll('input[name="Groupes[]"]').forEach((box) => {
                    box.checked = selectedGroups.includes(box.value);
                });
                window.refreshCourseGroups(form);
            });
        });
        @if ($errors->any())
            @if ($editFailed)
                const editCourseForm = document.getElementById('editCourseForm');
                editCourseForm.action = `/Admin/Update-courses/${@json(old('editing_course_id'))}`;
                editCourseForm.querySelector('#edit_course_id').value = @json(old('editing_course_id'));
                editCourseForm.querySelector('#edit_course_title').value = @json(old('TitreCours', ''));
                editCourseForm.querySelector('#edit_course_description').value = @json(old('DescCours', ''));
                editCourseForm.querySelector('#edit_course_type').value = @json(old('TypeCours', 'pdf'));
                editCourseForm.querySelector('#edit_course_module').value = @json(old('IdMod', ''));
                editCourseForm.querySelector('#edit_course_professor').value = @json(old('MatProf', ''));
                editCourseForm.querySelector('#edit_course_url').value = @json(old('UrlCours', ''));
                const failedGroups = @json(array_map('strval', (array) old('Groupes', [])));
                editCourseForm.querySelectorAll('input[name="Groupes[]"]').forEach((box) => {
                    box.checked = failedGroups.includes(box.value);
                });
                document.getElementById('editCourseModal')?.removeAttribute('hidden');
            @else
                document.getElementById('createCourseModal')?.removeAttribute('hidden');
            @endif
        @endif
    </script>
@endsection
