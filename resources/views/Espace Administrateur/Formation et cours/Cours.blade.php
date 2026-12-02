@extends('template-admin')
@section('title', 'Cours & Ressources')

@section('content')
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Cours &amp; Ressources Pédagogiques</h1>
            <p>Gérez l'ensemble des modules, manuels PDF et leçons vidéo dispensés aux étudiants.</p>
        </div>
        <div class="admin_page_actions">
            <button class="btn_admin_secondary" type="button" data-modal-open="createPdfCourseModal">
                <i class="fa-regular fa-file-pdf" aria-hidden="true"></i> Ajouter un cours PDF
            </button>
            <button class="btn_admin_primary" type="button" data-modal-open="createVideoCourseModal">
                <i class="fa-solid fa-video" aria-hidden="true"></i> Ajouter une vidéo
            </button>
        </div>
    </div>

    {{-- Message de succès --}}
    @if (session('success'))
        <div class="admin_alert admin_alert_success">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    {{-- Statistiques rapides --}}
    <section class="admin_stats_grid">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-book"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_courses }}</span>
                <span class="admin_stat_lbl">Total supports actifs</span>
            </div>
        </div>
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_orange"><i class="fa-regular fa-file-pdf"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_pdf }}</span>
                <span class="admin_stat_lbl">Documents &amp; Manuels PDF</span>
            </div>
        </div>
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_green"><i class="fa-solid fa-play"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_video }}</span>
                <span class="admin_stat_lbl">Leçons vidéo interactives</span>
            </div>
        </div>
    </section>

    {{-- Filtres & Recherche --}}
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

    {{-- Tableau des cours --}}
    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-layer-group"></i> Liste des supports pédagogiques</h2>
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Titre du cours</th>
                        <th>Formation</th>
                        <th>Format</th>
                        <th>Auteur / Formateur</th>
                        <th>Date d'ajout</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($courses as $course)
                        <tr class="course_item_row" data-category="{{ strtolower($course->TypeCourse) }}">
                            <td>
                                <div class="table_user_cell">
                                    @if ($course->TypeCourse === 'pdf')
                                        <span class="table_avatar" style="background:#fff3e0;color:#e65100;">
                                            <i class="fa-regular fa-file-pdf"></i>
                                        </span>
                                    @else
                                        <span class="table_avatar" style="background:#e8f5e9;color:#2e7d32;">
                                            <i class="fa-solid fa-play"></i>
                                        </span>
                                    @endif
                                    <div>
                                        <strong>{{ $course->TitleCourse }}</strong>
                                        @if ($course->DescCourse)
                                            <small>{{ Str::limit($course->DescCourse, 60) }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>{{ $course->ProgramCourse ?? '—' }}</td>
                            <td>
                                <span class="badge_status badge_info">
                                    {{ strtoupper($course->TypeCourse) }}
                                </span>
                            </td>
                            <td>{{ $course->AuthorCourse ?? '—' }}</td>
                            <td>{{ $course->created_at->format('d/m/Y') }}</td>
                            <td>
                                <div class="table_actions">
                                    {{-- Consulter le fichier --}}
                                    @if ($course->FileCourse)
                                        <a href="{{ asset('storage/' . $course->FileCourse) }}"
                                            target="_blank"
                                            class="action_icon_btn" title="Consulter">
                                            <i class="fa-regular fa-eye"></i>
                                        </a>
                                    @elseif ($course->UrlCourse)
                                        <a href="{{ $course->UrlCourse }}" target="_blank"
                                            class="action_icon_btn" title="Regarder">
                                            <i class="fa-regular fa-eye"></i>
                                        </a>
                                    @endif

                                    {{-- Modifier --}}
                                    <button
                                        class="action_icon_btn btn_edit_course"
                                        title="Modifier"
                                        data-id="{{ $course->IdCourse }}"
                                        data-action="{{ route('Admin.update-course', $course->IdCourse) }}"
                                        data-title="{{ $course->TitleCourse }}"
                                        data-desc="{{ $course->DescCourse }}"
                                        data-type="{{ $course->TypeCourse }}"
                                        data-author="{{ $course->AuthorCourse }}"
                                        data-program="{{ $course->ProgramCourse }}"
                                        data-url="{{ $course->UrlCourse }}">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </button>

                                    {{-- Supprimer --}}
                                    <form action="{{ route('Admin.delete-course', $course->IdCourse) }}"
                                        method="POST" style="display:inline;"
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
                            <td colspan="6" style="text-align:center;padding:2.5rem;color:#64748b;">
                                <i class="fa-solid fa-book-open" style="font-size:2rem;opacity:.3;"></i>
                                <p style="margin-top:.8rem;">Aucun cours n'a encore été ajouté.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-center">
            {{ $courses->links() }}
        </div>
    </div>

    {{-- ===== MODALE : Ajouter un cours PDF ===== --}}
    <div class="admin_modal" id="createPdfCourseModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-regular fa-file-pdf"></i>
                    <div>
                        <h2>Ajouter un cours PDF</h2>
                        <p>Téléversez un manuel ou support de cours au format PDF.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createPdfCourseModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Admin.create-course') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="TypeCourse" value="pdf">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="pdf_title">Titre du cours</label>
                            <input type="text" id="pdf_title" name="TitleCourse"
                                placeholder="Ex: Manuel de sécurité sauvetage cabine"
                                value="{{ old('TitleCourse') }}" required>
                            @error('TitleCourse')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="pdf_program">Formation / Programme</label>
                            <input type="text" id="pdf_program" name="ProgramCourse"
                                placeholder="Ex: Personnel Navigant Commercial (PNC)"
                                value="{{ old('ProgramCourse') }}">
                        </div>
                        <div class="admin_form_group">
                            <label for="pdf_author">Formateur responsable</label>
                            <input type="text" id="pdf_author" name="AuthorCourse"
                                placeholder="Ex: M. Alain N'Dri"
                                value="{{ old('AuthorCourse') }}">
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="pdf_desc">Description / Plan du cours</label>
                            <textarea id="pdf_desc" name="DescCourse" rows="3"
                                placeholder="Courte synthèse des chapitres abordés...">{{ old('DescCourse') }}</textarea>
                        </div>
                        <div class="admin_form_group col_full">
                            <label>Fichier PDF <span style="color:red;">*</span></label>
                            <input type="file" name="FileCourse" accept=".pdf" required>
                            @error('FileCourse')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel"
                        data-modal-close="createPdfCourseModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">
                        <i class="fa-solid fa-upload"></i> Publier le cours PDF
                    </button>
                </footer>
            </form>
        </div>
    </div>

    {{-- ===== MODALE : Ajouter une vidéo de cours ===== --}}
    <div class="admin_modal" id="createVideoCourseModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-video"></i>
                    <div>
                        <h2>Ajouter une vidéo de cours</h2>
                        <p>Intégrez une capsule vidéo ou un enregistrement pédagogique.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createVideoCourseModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Admin.create-course') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="TypeCourse" value="video">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="video_title">Titre de la vidéo</label>
                            <input type="text" id="video_title" name="TitleCourse"
                                placeholder="Ex: Démonstration pratique des masques à oxygène"
                                value="{{ old('TitleCourse') }}" required>
                            @error('TitleCourse')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="video_program">Formation concernée</label>
                            <input type="text" id="video_program" name="ProgramCourse"
                                placeholder="Ex: Agent d'Escale Aéroportuaire"
                                value="{{ old('ProgramCourse') }}">
                        </div>
                        <div class="admin_form_group">
                            <label for="video_author">Formateur responsable</label>
                            <input type="text" id="video_author" name="AuthorCourse"
                                placeholder="Ex: Dr. Kouassi"
                                value="{{ old('AuthorCourse') }}">
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="video_desc">Description</label>
                            <textarea id="video_desc" name="DescCourse" rows="2"
                                placeholder="Contenu abordé dans cette vidéo...">{{ old('DescCourse') }}</textarea>
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="video_url">Lien vidéo (YouTube, Vimeo, hébergement privé)</label>
                            <input type="url" id="video_url" name="UrlCourse"
                                placeholder="https://www.youtube.com/watch?v=..."
                                value="{{ old('UrlCourse') }}">
                            @error('UrlCourse')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label>Ou téléverser un fichier vidéo local</label>
                            <input type="file" name="VideoCourse" accept="video/*">
                            @error('VideoCourse')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel"
                        data-modal-close="createVideoCourseModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">
                        <i class="fa-solid fa-play"></i> Enregistrer la vidéo
                    </button>
                </footer>
            </form>
        </div>
    </div>

    {{-- ===== MODALE : Modifier un cours ===== --}}
    <div class="admin_modal" id="editCourseModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <div>
                        <h2>Modifier le cours</h2>
                        <p>Mettre à jour les informations ou remplacer le fichier.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editCourseModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editCourseForm" action="" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="CourseEditAction" id="edit_course_action">
                <input type="hidden" name="TypeCourse" id="edit_course_type">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="edit_course_title">Titre du cours</label>
                            <input type="text" id="edit_course_title" name="TitleCourse" required>
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_course_program">Formation / Programme</label>
                            <input type="text" id="edit_course_program" name="ProgramCourse">
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_course_author">Formateur responsable</label>
                            <input type="text" id="edit_course_author" name="AuthorCourse">
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_course_desc">Description</label>
                            <textarea id="edit_course_desc" name="DescCourse" rows="3"></textarea>
                        </div>
                        {{-- Champ PDF (affiché seulement si TypeCourse = pdf) --}}
                        <div class="admin_form_group col_full" id="edit_pdf_zone">
                            <label>Remplacer le fichier PDF (optionnel)</label>
                            <input type="file" name="FileCourse" accept=".pdf">
                        </div>
                        {{-- Champs Vidéo (affichés seulement si TypeCourse = video) --}}
                        <div class="admin_form_group col_full" id="edit_video_url_zone">
                            <label for="edit_course_url">Lien vidéo externe</label>
                            <input type="url" id="edit_course_url" name="UrlCourse"
                                placeholder="https://www.youtube.com/watch?v=...">
                        </div>
                        <div class="admin_form_group col_full" id="edit_video_file_zone">
                            <label>Remplacer le fichier vidéo local (optionnel)</label>
                            <input type="file" name="VideoCourse" accept="video/*">
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel"
                        data-modal-close="editCourseModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">
                        <i class="fa-solid fa-floppy-disk"></i> Enregistrer les modifications
                    </button>
                </footer>
            </form>
        </div>
    </div>

    {{-- Réouvrir la modale si erreurs de validation --}}
    @if ($errors->any())
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                const type = '{{ old('TypeCourse') }}';

                if ('{{ old('CourseEditAction') }}') {
                    const editForm = document.getElementById('editCourseForm');
                    editForm.action = '{{ old('CourseEditAction') }}';
                    editForm.querySelector('#edit_course_title').value = @json(old('TitleCourse', ''));
                    editForm.querySelector('#edit_course_desc').value = @json(old('DescCourse', ''));
                    editForm.querySelector('#edit_course_program').value = @json(old('ProgramCourse', ''));
                    editForm.querySelector('#edit_course_author').value = @json(old('AuthorCourse', ''));
                    editForm.querySelector('#edit_course_url').value = @json(old('UrlCourse', ''));
                    editForm.querySelector('#edit_course_type').value = type;

                    const pdfZone = editForm.querySelector('#edit_pdf_zone');
                    const vidUrlZone = editForm.querySelector('#edit_video_url_zone');
                    const vidFilZone = editForm.querySelector('#edit_video_file_zone');
                    pdfZone.style.display = type === 'pdf' ? '' : 'none';
                    vidUrlZone.style.display = type === 'video' ? '' : 'none';
                    vidFilZone.style.display = type === 'video' ? '' : 'none';

                    window.openAdminModal('editCourseModal');
                    return;
                }

                if (type === 'pdf') window.openAdminModal('createPdfCourseModal');
                if (type === 'video') window.openAdminModal('createVideoCourseModal');
            });
        </script>
    @endif

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const editModal  = document.getElementById('editCourseModal');
            const editForm   = document.getElementById('editCourseForm');
            const fTitle     = editForm.querySelector('#edit_course_title');
            const fDesc      = editForm.querySelector('#edit_course_desc');
            const fProgram   = editForm.querySelector('#edit_course_program');
            const fAuthor    = editForm.querySelector('#edit_course_author');
            const fUrl       = editForm.querySelector('#edit_course_url');
            const fType      = editForm.querySelector('#edit_course_type');
            const fAction    = editForm.querySelector('#edit_course_action');
            const pdfZone    = editForm.querySelector('#edit_pdf_zone');
            const vidUrlZone = editForm.querySelector('#edit_video_url_zone');
            const vidFilZone = editForm.querySelector('#edit_video_file_zone');

            document.querySelectorAll('.btn_edit_course').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();

                    const type = this.dataset.type ?? 'pdf';

                    // Remplissage
                    fTitle.value   = this.dataset.title   ?? '';
                    fDesc.value    = this.dataset.desc     ?? '';
                    fProgram.value = this.dataset.program  ?? '';
                    fAuthor.value  = this.dataset.author   ?? '';
                    fUrl.value     = this.dataset.url      ?? '';
                    fType.value    = type;

                    // Afficher/masquer les zones selon le type
                    pdfZone.style.display    = type === 'pdf'   ? '' : 'none';
                    vidUrlZone.style.display = type === 'video' ? '' : 'none';
                    vidFilZone.style.display = type === 'video' ? '' : 'none';

                    // Action du formulaire
                    editForm.action = this.dataset.action;
                    fAction.value = this.dataset.action;

                    window.openAdminModal('editCourseModal');
                });
            });
        });
    </script>
@endsection
