@extends('template-teacher')
@section('content-teacher')
    <main class="courses_page">
        <header class="top_dashboard_teacher courses_top_dashboard">
            <div class="left">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" aria-label="Recherche globale" placeholder="Recherche un élève, un cours, un devoir...">
                </div>
            </div>
            <div class="admin_topbar_right">
                <div class="admin_date_pill">
                    <i class="fa-regular fa-calendar-days"></i>
                    <span>{{ now()->translatedFormat('d M Y') }}</span>
                </div>

                <div class="admin_notif_wrap">
                    <a href="#" class="admin_notif_btn" aria-label="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span class="admin_notif_count">5</span>
                    </a>
                </div>

                @include('Espace Formateur.partials.profile-pill')
            </div>
        </header>
        @include('Espace Formateur.partials.flash')

        <section class="courses_heading">
            <div>
                <p class="groups_overline"></p>
                <h1>Cours et ressources</h1>
                <p>Supports pédagogiques de vos cours.</p>
            </div>
            <div class="courses_heading_actions">
                <button class="secondary_button" type="button" data-modal-open="pdfCourseModal">
                    <i class="fa-regular fa-file-pdf" aria-hidden="true" ></i> Ajouter un cours PDF
                </button>
                <button class="primary_button" type="button" data-modal-open="videoCourseModal">
                    <i class="fa-solid fa-video" aria-hidden="true"></i> Ajouter une vidéo
                </button>
            </div>
        </section>

        <section class="course_summary" aria-label="Résumé des ressources">
            <div><i class="fa-solid fa-book-open" aria-hidden="true"></i><span><strong>{{ $courses->count() }}</strong> supports</span></div>
            <div><i class="fa-regular fa-file-pdf" aria-hidden="true"></i><span><strong>{{ $courses->where('TypeCours', 'pdf')->count() }}</strong> PDF</span></div>
            <div><i class="fa-solid fa-video" aria-hidden="true"></i><span><strong>{{ $courses->where('TypeCours', 'video')->count() }}</strong> vidéos</span></div>
        </section>

        <section class="course_list_panel" aria-labelledby="course-list-title">
            <header class="course_list_header">
                <div>
                    <h2 id="course-list-title">Supports de formation</h2>
                    <p>Documents et vidéos de vos cours.</p>
                </div>
                <label class="course_search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <span class="visually_hidden">Rechercher dans les cours</span>
                    <input type="search" id="courseSearch" placeholder="Rechercher un cours...">
                </label>
            </header>

            <div class="course_filters" aria-label="Filtrer les supports">
                <button class="course_filter active" type="button" data-course-filter="all" aria-pressed="true">Tous <span>{{ $courses->count() }}</span></button>
                <button class="course_filter" type="button" data-course-filter="pdf" aria-pressed="false">PDF</button>
                <button class="course_filter" type="button" data-course-filter="video" aria-pressed="false">Vidéo</button>
            </div>

            <div class="course_list_table" role="table" aria-label="Liste des cours et ressources">
                <div class="course_list_rows" role="rowgroup">
                    @forelse ($courses as $course)
                        @php($resourceUrl = $course->FichierCours ? Storage::disk('public')->url($course->FichierCours) : $course->UrlCours)
                        <article class="course_row" role="row" data-course-row data-type="{{ $course->TypeCours }}" data-title="{{ mb_strtolower($course->TitreCours) }}">
                            <div class="course_row_title" role="cell">
                                <img src="{{ asset('Elements/images/logo.png') }}" alt="CIMAT">
                                <div>
                                    <h3>{{ $course->TitreCours }}</h3>
                                    <p>{{ $course->DescCours ? Str::limit($course->DescCours, 90) : ($course->module?->NomMod ?? '') }}
                                    </p>
                                    <small>Groupes : {{ $course->groupes->pluck('NomGroupe')->implode(', ') ?: 'Aucun groupe' }}</small>
                                </div>
                            </div>
                            <div class="course_row_type" role="cell"><span class="course_type_badge">{{ $course->TypeCours === 'pdf' ? 'PDF' : 'Vidéo' }}</span></div>
                            <time class="course_row_date" role="cell" datetime="{{ $course->created_at?->toDateString() }}">{{ $course->created_at?->translatedFormat('j M Y') }}</time>
                            <div class="course_row_actions" role="cell">
                                @if ($resourceUrl)
                                    <a class="course_action_button" href="{{ $resourceUrl }}" target="_blank" rel="noopener noreferrer"><i class="fa-regular fa-eye" aria-hidden="true"></i><span>Consulter</span></a>
                                @endif
                                @if ($professeur->peutModifierCours($course))
                                    <button type="button" class="course_action_button btn_edit_course" data-modal-open="editCourseModal"
                                        data-id="{{ $course->IdCours }}"
                                        data-title="{{ $course->TitreCours }}"
                                        data-description="{{ $course->DescCours }}"
                                        data-type="{{ $course->TypeCours }}"
                                        data-module="{{ $course->IdMod }}"
                                        data-url="{{ $course->UrlCours }}"
                                        data-groups="{{ $course->groupes->pluck('IdGroupe')->implode(',') }}"
                                        aria-label="Modifier {{ $course->TitreCours }}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>
                                @else
                                    <span class="course_type_badge">Lecture seule</span>
                                @endif
                                @if ($professeur->peutSupprimerCours($course))
                                    <form action="{{ route('Professeur.cours-et-ressources.supprimer', ['course' => $course->IdCours]) }}" method="POST" onsubmit="return confirm('Supprimer ce cours définitivement ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="course_delete_button" aria-label="Supprimer {{ $course->TitreCours }}"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p style="padding:2rem;text-align:center;color:#64748b;">Aucun cours pour le moment. Les cours que l’administration ou vous-même ajoutez apparaissent ici.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <footer class="teacher_footer">
            <p>&copy; {{ date('Y') }} <a href="{{ route('Professeur.tableau-de-bord') }}">Groupe Komptech Cimat</a>. Tous droits réservés.</p>
            <div class="footer_socials">
                <a href="#" aria-label="Facebook" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></a>
                <a href="#" aria-label="LinkedIn" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-linkedin-in" aria-hidden="true"></i></a>
                <a href="#" aria-label="Instagram" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>
            </div>
        </footer>
    </main>

    <!-- Modales -->
    <div class="course_modal" id="pdfCourseModal" role="dialog" aria-modal="true" aria-labelledby="pdfCourseModalTitle" hidden>
        <section class="course_modal_panel">
            <header class="course_modal_header"><h2 id="pdfCourseModalTitle"><i class="fa-regular fa-file-pdf" aria-hidden="true"></i> Ajouter un cours PDF</h2><button class="course_modal_close" type="button" data-modal-close="pdfCourseModal" aria-label="Fermer">&times;</button></header>
            <form class="course_form" method="POST" action="{{ route('Professeur.cours-et-ressources.creer') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="TypeCours" value="pdf">
                <label>Titre<input type="text" name="TitreCours" required></label>
                <label>Description<textarea name="DescCours" rows="3"></textarea></label>
                @unless ($professeur->IdMod)
                    <label>Module
                        <select name="IdMod" required>
                            <option value="">-- Choisir un module --</option>
                            @foreach ($modules as $module)
                                <option value="{{ $module->IdMod }}">{{ $module->NomMod }}</option>
                            @endforeach
                        </select>
                    </label>
                @endunless
                <label>Fichier PDF<input type="file" name="FichierCours" accept="application/pdf,.pdf" required data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">Format : PDF · Taille maximale : 5 Mo</small></label>
                @include('Espace Formateur.partials.course-groups')
                <footer class="course_form_footer"><button class="course_form_cancel" type="button" data-modal-close="pdfCourseModal">Annuler</button><button class="course_form_submit" type="submit">Ajouter le cours</button></footer>
            </form>
        </section>
    </div>

    <div class="course_modal" id="videoCourseModal" role="dialog" aria-modal="true" aria-labelledby="videoCourseModalTitle" hidden>
        <section class="course_modal_panel">
            <header class="course_modal_header"><h2 id="videoCourseModalTitle"><i class="fa-solid fa-video" aria-hidden="true"></i> Ajouter une vidéo de cours</h2><button class="course_modal_close" type="button" data-modal-close="videoCourseModal" aria-label="Fermer">&times;</button></header>
            <form class="course_form" method="POST" action="{{ route('Professeur.cours-et-ressources.creer') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="TypeCours" value="video">
                <label>Titre<input type="text" name="TitreCours" required></label>
                <label>Description<textarea name="DescCours" rows="3"></textarea></label>
                @unless ($professeur->IdMod)
                    <label>Module
                        <select name="IdMod" required>
                            <option value="">-- Choisir un module --</option>
                            @foreach ($modules as $module)
                                <option value="{{ $module->IdMod }}">{{ $module->NomMod }}</option>
                            @endforeach
                        </select>
                    </label>
                @endunless
                <label>Fichier vidéo<input type="file" name="FichierCours" accept="video/*" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">Format : vidéo (MP4, WebM, OGG, AVI, MOV) · Taille maximale : 5 Mo</small></label>
                <label>Ou lien externe<input type="url" name="UrlCours" placeholder="https://..."></label>
                @include('Espace Formateur.partials.course-groups')
                <footer class="course_form_footer"><button class="course_form_cancel" type="button" data-modal-close="videoCourseModal">Annuler</button><button class="course_form_submit" type="submit">Ajouter la vidéo</button></footer>
            </form>
        </section>
    </div>

    <div class="course_modal" id="editCourseModal" role="dialog" aria-modal="true" aria-labelledby="editCourseModalTitle" hidden>
        <section class="course_modal_panel">
            <header class="course_modal_header"><h2 id="editCourseModalTitle"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Modifier le cours</h2><button class="course_modal_close" type="button" data-modal-close="editCourseModal" aria-label="Fermer">&times;</button></header>
            <form class="course_form" method="POST" id="editCourseForm" action="" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="TypeCours" id="edit_course_type">
                <input type="hidden" name="editing_course_id" id="edit_course_id">
                <label>Titre<input type="text" name="TitreCours" id="edit_course_title" required></label>
                <label>Description<textarea name="DescCours" id="edit_course_description" rows="3"></textarea></label>
                @unless ($professeur->IdMod)
                    <label>Module
                        <select name="IdMod" id="edit_course_module" required>
                            @foreach ($modules as $module)
                                <option value="{{ $module->IdMod }}">{{ $module->NomMod }}</option>
                            @endforeach
                        </select>
                    </label>
                @endunless
                <label>Remplacer le fichier (facultatif)<input type="file" name="FichierCours" id="edit_course_file" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF ou vidéo selon le type du cours · Taille maximale : 5 Mo</small></label>
                <label id="edit_course_url_label">Lien vidéo<input type="url" name="UrlCours" id="edit_course_url" placeholder="https://..."></label>
                @include('Espace Formateur.partials.course-groups')
                <footer class="course_form_footer"><button class="course_form_cancel" type="button" data-modal-close="editCourseModal">Annuler</button><button class="course_form_submit" type="submit">Enregistrer</button></footer>
            </form>
        </section>
    </div>

    <!-- Script JavaScript unifié : gestion des modales, filtres et recherche -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // --- 1. GESTION DES MODALES ---
            const openButtons = document.querySelectorAll('[data-modal-open]');
            const closeButtons = document.querySelectorAll('[data-modal-close]');
            const modals = document.querySelectorAll('.course_modal');

            openButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const modalId = button.getAttribute('data-modal-open');
                    const targetModal = document.getElementById(modalId);
                    if (targetModal) targetModal.removeAttribute('hidden');
                });
            });

            closeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const modalId = button.getAttribute('data-modal-close');
                    const targetModal = document.getElementById(modalId);
                    if (targetModal) {
                        targetModal.setAttribute('hidden', 'true');
                        const form = targetModal.querySelector('form');
                        if (form) form.reset();
                    }
                });
            });

            modals.forEach(modal => {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        modal.setAttribute('hidden', 'true');
                        const form = modal.querySelector('form');
                        if (form) form.reset();
                    }
                });
            });

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    modals.forEach(modal => {
                        modal.setAttribute('hidden', 'true');
                        const form = modal.querySelector('form');
                        if (form) form.reset();
                    });
                }
            });


            // --- Modification d'un cours ---
            function checkGroups(form, groupIds) {
                form.querySelectorAll('input[name="Groupes[]"]').forEach(box => {
                    box.checked = groupIds.includes(box.value);
                });
            }

            function fillEditForm(data) {
                const form = document.getElementById('editCourseForm');
                const isPdf = data.type === 'pdf';
                form.action = `{{ url('Teacher/'.$professeur->MatProf.'/Cours-et-ressources') }}/${data.id}`;
                form.querySelector('#edit_course_id').value = data.id;
                form.querySelector('#edit_course_type').value = data.type;
                form.querySelector('#edit_course_title').value = data.title ?? '';
                form.querySelector('#edit_course_description').value = data.description ?? '';
                form.querySelector('#edit_course_url').value = data.url ?? '';
                form.querySelector('#edit_course_url_label').style.display = isPdf ? 'none' : '';
                form.querySelector('#edit_course_file').accept = isPdf ? 'application/pdf,.pdf' : 'video/*';
                const moduleSelect = form.querySelector('#edit_course_module');
                if (moduleSelect) {
                    moduleSelect.value = data.module ?? '';
                }
                checkGroups(form, (data.groups ?? '').split(','));
            }

            document.querySelectorAll('.btn_edit_course').forEach(button => {
                button.addEventListener('click', () => fillEditForm(button.dataset));
            });

            // --- Réouverture de la fenêtre après une erreur de validation ---
            @if ($errors->any() && old('editing_course_id'))
                fillEditForm({
                    id: @json(old('editing_course_id')),
                    type: @json(old('TypeCours')),
                    title: @json(old('TitreCours')),
                    description: @json(old('DescCours')),
                    url: @json(old('UrlCours')),
                    module: @json(old('IdMod')),
                    groups: @json(array_map('strval', (array) old('Groupes', []))).join(','),
                });
                document.getElementById('editCourseModal').removeAttribute('hidden');
            @elseif ($errors->any() && in_array(old('TypeCours'), ['pdf', 'video']))
                const failedModal = document.getElementById(@json(old('TypeCours').'CourseModal'));
                const failedForm = failedModal.querySelector('form');
                const failedValues = {
                    TitreCours: @json(old('TitreCours')),
                    DescCours: @json(old('DescCours')),
                    UrlCours: @json(old('UrlCours')),
                    IdMod: @json(old('IdMod')),
                };
                Object.entries(failedValues).forEach(([name, value]) => {
                    const field = failedForm.querySelector(`[name="${name}"]`);
                    if (field) {
                        field.value = value ?? '';
                    }
                });
                checkGroups(failedForm, @json(array_map('strval', (array) old('Groupes', []))));
                failedModal.removeAttribute('hidden');
            @endif

            // --- 2. FILTRAGE PAR TYPE ET RECHERCHE ---
            const filterButtons = document.querySelectorAll('[data-course-filter]');
            const courseRows = document.querySelectorAll('[data-course-row]');
            const searchInput = document.getElementById('courseSearch');
            let currentFilter = 'all';

            filterButtons.forEach(button => {
                button.addEventListener('click', () => {
                    filterButtons.forEach(btn => {
                        btn.classList.remove('active');
                        btn.setAttribute('aria-pressed', 'false');
                    });
                    button.classList.add('active');
                    button.setAttribute('aria-pressed', 'true');

                    currentFilter = button.getAttribute('data-course-filter');
                    applyCourseFilters();
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    applyCourseFilters();
                });
            }

            function applyCourseFilters() {
                const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : '';

                courseRows.forEach(row => {
                    const rowType = row.getAttribute('data-type');
                    const rowTitle = row.getAttribute('data-title').toLowerCase();
                    const rowDesc = row.querySelector('.course_row_title div').textContent.toLowerCase();

                    // Validation du filtre par type
                    let matchesFilter = false;
                    if (currentFilter === 'all') matchesFilter = true;
                    else if (currentFilter === 'pdf' && (rowType === 'pdf' || rowType === 'mixed')) matchesFilter = true;
                    else if (currentFilter === 'video' && (rowType === 'video' || rowType === 'mixed')) matchesFilter = true;

                    // Validation de la recherche textuelle
                    const matchesSearch = rowTitle.includes(searchValue) || rowDesc.includes(searchValue) || searchValue === '';

                    // Affichage ou masquage de la ligne selon la grille CSS (.course_row utilise display: grid)
                    if (matchesFilter && matchesSearch) {
                        row.style.display = 'grid';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
        });
    </script>
@endsection
