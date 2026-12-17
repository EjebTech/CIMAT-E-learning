@extends('template-teacher')
@section('content-teacher')
    <main class="evaluations_page">
        <header class="top_dashboard_teacher evaluations_top_dashboard">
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
        @include('Espace Formateur.partials.group-banner')

        @include('Espace Formateur.partials.flash')

        <section class="evaluations_heading">
            <div>
                <h1>Devoirs &amp; évaluations</h1>
                <p>Créez des exercices et des devoirs, suivez les rendus et donnez vos retours aux apprenants.</p>
            </div>
            <div class="evaluation_create_actions">
                <button class="secondary_button" type="button" data-modal-open="exerciseModal"><i class="fa-regular fa-square-check" aria-hidden="true"></i> Créer un exercice</button>
                <button class="primary_button" type="button" data-modal-open="homeworkModal"><i class="fa-solid fa-file-pen" aria-hidden="true"></i> Créer un devoir</button>
            </div>
        </section>

        <section class="evaluation_summary" aria-label="Résumé des évaluations">
            <article><span class="evaluation_summary_icon summary-orange"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span><div><strong>{{ $submissions->filter(fn ($submission) => $submission->correction === null)->count() }}</strong><span>Rendus à corriger</span></div></article>
            <article><span class="evaluation_summary_icon summary-blue"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span><div><strong>{{ $evaluations->count() }}</strong><span>Exercices et devoirs</span></div></article>
            <article><span class="evaluation_summary_icon summary-green"><i class="fa-solid fa-users" aria-hidden="true"></i></span><div><strong>{{ $groupes->count() }}</strong><span>Groupes</span></div></article>
        </section>

        <section class="submissions_panel" aria-labelledby="submissions-title">
            <header class="evaluation_section_header">
                <div>
                    <h2 id="submissions-title">Travaux rendus</h2>
                    <p>Ouvrez un rendu pour attribuer une note et laisser un commentaire.</p>
                </div>
                <div class="evaluation_section_tools">
                    <div class="evaluation_search">
                        <label for="evaluation-search">Rechercher un élève, un devoir ou un exercice</label>
                        <div><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input id="evaluation-search" type="search" placeholder="Nom ou titre..."></div>
                    </div>
                </div>
            </header>

            <div class="course_filters" aria-label="Filtrer les travaux rendus" style="margin-bottom: 15px;">
                <button class="course_filter active" type="button" data-eval-filter="all" aria-pressed="true">Tous</button>
                <button class="course_filter" type="button" data-eval-filter="exercice" aria-pressed="false">Exercices</button>
                <button class="course_filter" type="button" data-eval-filter="devoir" aria-pressed="false">Devoirs</button>
                <span style="border-left: 1px solid var(--color-border); margin-inline: 4px;"></span>
                <button class="course_filter" type="button" data-eval-filter="pending" aria-pressed="false">À corriger</button>
                <button class="course_filter" type="button" data-eval-filter="corrected" aria-pressed="false">Corrigés</button>
            </div>

            <div class="submission_list">
                @forelse ($submissions as $submission)
                    @php
                        $student = $submission->etudiant;
                        $evaluation = $submission->evaluation;
                        $correction = $submission->correction;
                        $studentName = trim(($student?->PrenomEtud ?? '').' '.($student?->NomEtud ?? ''));
                    @endphp
                    <article class="submission_row" data-submission-row data-type="{{ mb_strtolower($evaluation->TypeEval) }}" data-status="{{ $correction ? 'corrected' : 'pending' }}" data-search="{{ mb_strtolower($studentName.' '.$evaluation->TitreEval) }}">
                        <span class="submission_avatar avatar-blue" aria-hidden="true">{{ mb_strtoupper(mb_substr($student?->PrenomEtud ?? '?', 0, 1).mb_substr($student?->NomEtud ?? '', 0, 1)) }}</span>
                        <div class="submission_student"><h3>{{ $studentName }}</h3><span>{{ $student?->groupesActuels->pluck('NomGroupe')->join(', ') }}</span></div>
                        <div class="submission_assignment"><span class="evaluation_type" style="margin-bottom: 3px; display:inline-block;">{{ ucfirst($evaluation->TypeEval) }}</span><strong>{{ $evaluation->TitreEval }}</strong><span>Rendu le {{ $submission->created_at?->translatedFormat('j M Y') }}</span></div>
                        <span class="submission_status {{ $correction ? 'status-corrected' : 'status-pending' }}">{{ $correction ? 'Corrigé · '.rtrim(rtrim(number_format((float) $correction->Note, 2, '.', ''), '0'), '.') : 'À corriger' }}</span>
                        <a class="submission_view_button" href="{{ Storage::disk('public')->url($submission->FichierRendu) }}" target="_blank" rel="noopener noreferrer" aria-label="Consulter le rendu"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>
                        <details class="grading_disclosure">
                            <summary><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> {{ $correction ? 'Voir la correction' : 'Corriger & commenter' }}</summary>
                            <form class="grading_form" method="POST" action="{{ route('Professeur.corrections.enregistrer', ['rendu' => $submission->CodeRendu]) }}">
                                @csrf
                                <label>Note<input type="number" name="Note" min="0" max="999.99" step="0.25" value="{{ $correction?->Note }}" required></label>
                                <label>Commentaire<textarea name="Commentaire" rows="3" placeholder="Votre retour à l’apprenant...">{{ $correction?->Commentaire }}</textarea></label>
                                <button class="grading_submit" type="submit">{{ $correction ? 'Modifier la correction' : 'Enregistrer la correction' }}</button>
                            </form>
                        </details>
                    </article>
                @empty
                    <p style="padding:1.5rem;text-align:center;color:#64748b;">Aucun travail rendu pour le moment.</p>
                @endforelse
            </div>
        </section>

        <section class="published_evaluations" aria-labelledby="published-evaluations-title">
            <header class="evaluation_section_header">
                <div>
                    <h2 id="published-evaluations-title">Exercices et devoirs</h2>
                    <p>Contenus proposés à vos apprenants.</p>
                </div>
                <div class="evaluation_section_tools">
                    <div class="evaluation_search">
                        <label for="published-search">Rechercher un exercice ou un devoir</label>
                        <div><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input id="published-search" type="search" placeholder="Titre de l'exercice/devoir..."></div>
                    </div>
                </div>
            </header>

            <div class="course_filters" aria-label="Filtrer les exercices et devoirs" style="margin-bottom: 15px;">
                <button class="course_filter active" type="button" data-pub-filter="all" aria-pressed="true">Tous</button>
                <button class="course_filter" type="button" data-pub-filter="exercice" aria-pressed="false">Exercices</button>
                <button class="course_filter" type="button" data-pub-filter="devoir" aria-pressed="false">Devoirs</button>
            </div>

            <div class="published_evaluation_list">
                @forelse ($evaluations as $evaluation)
                    @php($isExercise = mb_strtolower($evaluation->TypeEval) === 'exercice')
                    <article class="published_evaluation" data-pub-row data-type="{{ mb_strtolower($evaluation->TypeEval) }}" data-search="{{ mb_strtolower($evaluation->TitreEval) }}">
                        <span class="published_icon {{ $isExercise ? 'icon-exercise' : 'icon-homework' }}"><i class="{{ $isExercise ? 'fa-regular fa-square-check' : 'fa-solid fa-file-pen' }}" aria-hidden="true"></i></span>
                        <div>
                            <span class="evaluation_type">{{ ucfirst($evaluation->TypeEval) }}</span>
                            <h3>{{ $evaluation->TitreEval }}</h3>
                            @if ($evaluation->FichierCorrection)
                                <span class="submission_status status-corrected">Correction publiée</span>
                            @endif
                            <p>{{ $evaluation->module?->NomMod }}{{ $evaluation->groupe ? ' · '.$evaluation->groupe->NomGroupe : '' }}</p>
                            @if ($evaluation->DateEcheance)
                                <p>Échéance : {{ $evaluation->DateEcheance->format('d/m/Y \à H:i') }}
                                    @if ($evaluation->estEchue())<span class="submission_status" style="background:#fee2e2;color:#b91c1c;">Échue</span>@endif
                                </p>
                            @endif
                            @if ($evaluation->MatProf !== $professeur->MatProf)
                                <p>Créée par {{ $evaluation->professeur?->nom_complet ?? 'l’administration' }}</p>
                            @endif
                        </div>
                        <span class="published_count">{{ $evaluation->rendus_count }} rendu(s)</span>
                        <div class="published_evaluation_actions">
                            @if ($evaluation->FichierEval)
                                <a href="{{ Storage::disk('public')->url($evaluation->FichierEval) }}" target="_blank" rel="noopener noreferrer"><i class="fa-regular fa-file-lines" aria-hidden="true"></i><span>Document</span></a>
                            @endif
                            @if ($evaluation->MatProf === $professeur->MatProf)
                                <button type="button" class="btn_edit_evaluation" data-modal-open="editEvaluationModal"
                                    data-id="{{ $evaluation->CodeEval }}"
                                    data-type="{{ $evaluation->TypeEval }}"
                                    data-title="{{ $evaluation->TitreEval }}"
                                    data-instructions="{{ $evaluation->Instructions }}"
                                    data-module="{{ $evaluation->IdMod }}"
                                    data-correction="{{ $evaluation->FichierCorrection ? Storage::disk('public')->url($evaluation->FichierCorrection) : '' }}"
                                    data-group="{{ $evaluation->IdGroupe }}"
                                    data-deadline="{{ $evaluation->DateEcheance?->format('Y-m-d\TH:i') }}"
                                    aria-label="Modifier"><i class="fa-solid fa-pen" aria-hidden="true"></i><span>Modifier</span></button>
                                <form action="{{ route('Professeur.evaluations.supprimer', ['evaluation' => $evaluation->CodeEval]) }}" method="POST" onsubmit="return confirm('Supprimer définitivement ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="published_delete_button" aria-label="Supprimer"><i class="fa-regular fa-trash-can" aria-hidden="true"></i><span>Supprimer</span></button>
                                </form>
                            @else
                                <form action="{{ route('Professeur.evaluations.corrige', ['evaluation' => $evaluation->CodeEval]) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <input type="file" name="FichierCorrection" accept=".pdf,.doc,.docx" data-max-mb="5" required aria-label="Fichier de correction de {{ $evaluation->TitreEval }}">
                                    <button type="submit"><i class="fa-solid fa-upload" aria-hidden="true"></i><span>{{ $evaluation->FichierCorrection ? 'Remplacer le corrigé' : 'Publier le corrigé' }}</span></button>
                                </form>
                                @if ($evaluation->FichierCorrection)
                                    <a href="{{ Storage::disk('public')->url($evaluation->FichierCorrection) }}" target="_blank" rel="noopener noreferrer"><i class="fa-regular fa-file-lines" aria-hidden="true"></i><span>Corrigé</span></a>
                                @endif
                            @endif
                        </div>
                    </article>
                @empty
                    <p style="padding:1.5rem;text-align:center;color:#64748b;">Aucun exercice ni devoir pour le moment.</p>
                @endforelse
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
    <div class="course_modal" id="exerciseModal" role="dialog" aria-modal="true" aria-labelledby="exerciseModalTitle" hidden>
        <section class="course_modal_panel">
            <header class="course_modal_header"><h2 id="exerciseModalTitle"><i class="fa-regular fa-square-check" aria-hidden="true"></i> Créer un exercice</h2><button class="course_modal_close" type="button" data-modal-close="exerciseModal" aria-label="Fermer">&times;</button></header>
            <form class="course_form" method="POST" action="{{ route('Professeur.evaluations.creer') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="TypeEval" value="exercice">
                <label>Titre de l’exercice<input type="text" name="TitreEval" required></label>
                <label>Consignes<textarea name="Instructions" rows="4" required></textarea><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">Précisez ici le cours concerné (ex. : cours n°3)</small></label>
                <label>Date et heure d’échéance<input type="datetime-local" name="DateEcheance" min="{{ now()->format('Y-m-d\TH:i') }}" required></label>
                <label>Groupe concerné
                    <select name="IdGroupe" required>
                        <option value="">-- Choisir un de mes groupes --</option>
                        @foreach ($createGroups as $groupe)
                            <option value="{{ $groupe->IdGroupe }}" @selected($activeGroupId === $groupe->IdGroupe)>{{ $groupe->NomGroupe }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Module
                    <select name="IdMod" required>
                        <option value="">-- Choisir un module --</option>
                    </select>
                </label>
                <label>Document de référence<input type="file" name="FichierEval" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF, Word, PowerPoint, TXT ou ZIP · Taille maximale : 5 Mo</small></label>
                <footer class="course_form_footer"><button class="course_form_cancel" type="button" data-modal-close="exerciseModal">Annuler</button><button class="course_form_submit" type="submit">Créer l’exercice</button></footer>
            </form>
        </section>
    </div>

    <div class="course_modal" id="homeworkModal" role="dialog" aria-modal="true" aria-labelledby="homeworkModalTitle" hidden>
        <section class="course_modal_panel">
            <header class="course_modal_header"><h2 id="homeworkModalTitle"><i class="fa-solid fa-file-pen" aria-hidden="true"></i> Créer un devoir</h2><button class="course_modal_close" type="button" data-modal-close="homeworkModal" aria-label="Fermer">&times;</button></header>
            <form class="course_form" method="POST" action="{{ route('Professeur.evaluations.creer') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="TypeEval" value="devoir">
                <label>Titre du devoir<input type="text" name="TitreEval" required></label>
                <label>Consignes<textarea name="Instructions" rows="4" required></textarea><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">Précisez ici le cours concerné (ex. : cours n°3)</small></label>
                <label>Date et heure d’échéance<input type="datetime-local" name="DateEcheance" min="{{ now()->format('Y-m-d\TH:i') }}" required></label>
                <label>Groupe concerné
                    <select name="IdGroupe" required>
                        <option value="">-- Choisir un de mes groupes --</option>
                        @foreach ($createGroups as $groupe)
                            <option value="{{ $groupe->IdGroupe }}" @selected($activeGroupId === $groupe->IdGroupe)>{{ $groupe->NomGroupe }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Module
                    <select name="IdMod" required>
                        <option value="">-- Choisir un module --</option>
                    </select>
                </label>
                <label>Document de référence<input type="file" name="FichierEval" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF, Word, PowerPoint, TXT ou ZIP · Taille maximale : 5 Mo</small></label>
                <footer class="course_form_footer"><button class="course_form_cancel" type="button" data-modal-close="homeworkModal">Annuler</button><button class="course_form_submit" type="submit">Créer le devoir</button></footer>
            </form>
        </section>
    </div>

    <div class="course_modal" id="editEvaluationModal" role="dialog" aria-modal="true" aria-labelledby="editEvaluationModalTitle" hidden>
        <section class="course_modal_panel">
            <header class="course_modal_header"><h2 id="editEvaluationModalTitle"><i class="fa-solid fa-pen" aria-hidden="true"></i> Modifier</h2><button class="course_modal_close" type="button" data-modal-close="editEvaluationModal" aria-label="Fermer">&times;</button></header>
            <form class="course_form" method="POST" id="editEvaluationForm" action="" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="TypeEval" id="edit_evaluation_type">
                <label>Titre<input type="text" name="TitreEval" id="edit_evaluation_title" required></label>
                <label>Consignes<textarea name="Instructions" id="edit_evaluation_instructions" rows="4" required></textarea><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">Précisez ici le cours concerné (ex. : cours n°3)</small></label>
                <label>Date et heure d’échéance<small class="file_hint" style="display:block;margin:.25rem 0;color:#64748b;font-size:.8rem;">Laissez vide pour une évaluation sans échéance.</small><input type="datetime-local" name="DateEcheance" id="edit_evaluation_deadline"></label>
                <label>Groupe concerné
                    <select name="IdGroupe" id="edit_evaluation_group" required>
                        <option value="">-- Choisir un de mes groupes --</option>
                        @foreach ($groupes as $groupe)
                            <option value="{{ $groupe->IdGroupe }}" data-current="{{ $groupe->estEnCours() ? 1 : 0 }}">{{ $groupe->NomGroupe }}{{ $groupe->session_libelle ? ' · '.$groupe->session_libelle : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Module
                    <select name="IdMod" required>
                        <option value="">-- Choisir un module --</option>
                    </select>
                </label>
                <label>Remplacer le document (facultatif)<input type="file" name="FichierEval" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF, Word, PowerPoint, TXT ou ZIP · Taille maximale : 5 Mo</small></label>
                <label>Fichier de correction (PDF ou Word, 5 Mo max)<input type="file" name="FichierCorrection" accept=".pdf,.doc,.docx" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF ou Word · Taille maximale : 5 Mo</small></label>
                <div data-current-correction hidden>
                    <a href="#" target="_blank" rel="noopener noreferrer"><i class="fa-regular fa-file-lines" aria-hidden="true"></i> Fichier de correction actuel</a>
                    <label style="display:flex;align-items:center;gap:.4rem;margin-top:.3rem;font-weight:normal;">
                        <input type="checkbox" name="SupprimerFichierCorrection" value="1" style="width:auto;">
                        Retirer le fichier de correction
                    </label>
                </div>
                <footer class="course_form_footer"><button class="course_form_cancel" type="button" data-modal-close="editEvaluationModal">Annuler</button><button class="course_form_submit" type="submit">Enregistrer</button></footer>
            </form>
        </section>
    </div>

    <script type="application/json" data-evaluation-choices>@json($evaluationChoices)</script>
    <script src="{{ asset('Elements/js/evaluation-choices.js') }}"></script>

    <!-- Script JavaScript unifié : Modales + Filtres/Recherche Haut + Filtres/Recherche Bas -->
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


            document.querySelectorAll('.btn_edit_evaluation').forEach(button => {
                button.addEventListener('click', () => {
                    const form = document.getElementById('editEvaluationForm');
                    form.action = `{{ url('Teacher/'.$professeur->MatProf.'/Devoirs-et-evaluations') }}/${button.dataset.id}`;
                    form.querySelector('#edit_evaluation_type').value = button.dataset.type ?? '';
                    form.querySelector('#edit_evaluation_title').value = button.dataset.title ?? '';
                    form.querySelector('#edit_evaluation_instructions').value = button.dataset.instructions ?? '';
                    form.querySelector('#edit_evaluation_deadline').value = button.dataset.deadline ?? '';
                    // Groupes en cours, plus celui de l'évaluation.
                    form.querySelectorAll('#edit_evaluation_group option[data-current]').forEach(option => {
                        option.hidden = option.disabled = option.dataset.current !== '1' && option.value !== button.dataset.group;
                    });
                    form.querySelector('#edit_evaluation_group').value = button.dataset.group ?? '';
                    window.refreshEvaluationChoices(form, button.dataset.module);
                    const currentCorrection = form.querySelector('[data-current-correction]');
                    currentCorrection.hidden = ! button.dataset.correction;
                    currentCorrection.querySelector('a').href = button.dataset.correction || '#';
                    currentCorrection.querySelector('input').checked = false;
                });
            });

            // --- 2. FILTRAGE ET RECHERCHE DE LA LISTE DU HAUT (Travaux rendus) ---
            const filterButtonsTop = document.querySelectorAll('[data-eval-filter]');
            const submissionRows = document.querySelectorAll('[data-submission-row]');
            const searchInputTop = document.getElementById('evaluation-search');
            let currentFilterTop = 'all';

            filterButtonsTop.forEach(button => {
                button.addEventListener('click', () => {
                    filterButtonsTop.forEach(btn => {
                        btn.classList.remove('active');
                        btn.setAttribute('aria-pressed', 'false');
                    });
                    button.classList.add('active');
                    button.setAttribute('aria-pressed', 'true');

                    currentFilterTop = button.getAttribute('data-eval-filter');
                    applyTopFilters();
                });
            });

            if (searchInputTop) {
                searchInputTop.addEventListener('input', () => {
                    applyTopFilters();
                });
            }

            function applyTopFilters() {
                const searchValue = searchInputTop ? searchInputTop.value.toLowerCase().trim() : '';

                submissionRows.forEach(row => {
                    const rowType = row.getAttribute('data-type');
                    const rowStatus = row.getAttribute('data-status');
                    const rowSearchText = row.getAttribute('data-search');

                    let matchesFilter = false;
                    if (currentFilterTop === 'all') matchesFilter = true;
                    else if (currentFilterTop === 'exercice' && rowType === 'exercice') matchesFilter = true;
                    else if (currentFilterTop === 'devoir' && rowType === 'devoir') matchesFilter = true;
                    else if (currentFilterTop === 'pending' && rowStatus === 'pending') matchesFilter = true;
                    else if (currentFilterTop === 'corrected' && rowStatus === 'corrected') matchesFilter = true;

                    const matchesSearch = rowSearchText.includes(searchValue) || searchValue === '';

                    if (matchesFilter && matchesSearch) {
                        row.style.display = 'grid';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }


            // --- 3. FILTRAGE ET RECHERCHE DE LA LISTE DU BAS (Exercices et devoirs publiés) ---
            const filterButtonsBottom = document.querySelectorAll('[data-pub-filter]');
            const pubRows = document.querySelectorAll('[data-pub-row]');
            const searchInputBottom = document.getElementById('published-search');
            let currentFilterBottom = 'all';

            filterButtonsBottom.forEach(button => {
                button.addEventListener('click', () => {
                    filterButtonsBottom.forEach(btn => {
                        btn.classList.remove('active');
                        btn.setAttribute('aria-pressed', 'false');
                    });
                    button.classList.add('active');
                    button.setAttribute('aria-pressed', 'true');

                    currentFilterBottom = button.getAttribute('data-pub-filter');
                    applyBottomFilters();
                });
            });

            if (searchInputBottom) {
                searchInputBottom.addEventListener('input', () => {
                    applyBottomFilters();
                });
            }

            function applyBottomFilters() {
                const searchValue = searchInputBottom ? searchInputBottom.value.toLowerCase().trim() : '';

                pubRows.forEach(row => {
                    const rowType = row.getAttribute('data-type');
                    const rowSearchText = row.getAttribute('data-search');

                    let matchesFilter = false;
                    if (currentFilterBottom === 'all') matchesFilter = true;
                    else if (currentFilterBottom === 'exercice' && rowType === 'exercice') matchesFilter = true;
                    else if (currentFilterBottom === 'devoir' && rowType === 'devoir') matchesFilter = true;

                    const matchesSearch = rowSearchText.includes(searchValue) || searchValue === '';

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
