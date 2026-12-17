@extends('template-student')

@section('content')
<div class="contenu_dashboard">

    <!-- Top Dashboard Header -->
    <header class="top dashboard">
        <div class="title-section">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24px" width="24px" fill="currentColor">
                <path d="M19,2H5C3.89,2,3,2.89,3,4V20C3,21.11,3.89,22,5,22H19C20.11,22,21,21.11,21,20V4C21,2.89,20.11,2,19,2M19,20H5V4H19V20M7,6H17V8H7V6M7,10H17V12H7V10M7,14H14V16H7V14Z"/>
            </svg>
            <h3>Devoirs et exercices</h3>
        </div>
        <div class="nav">
            <div class="notif">
                <a href="#" class="notification-icon">
                    <i class="fa-solid fa-bell"></i>
                    
                </a>
            </div>
            @include('partials.student-pill')
        </div>
    </header>

    <!-- Contenu de la page Devoirs et Exercices -->
    <div class="homework_container">

        <!-- Entête Thématique Aviation -->
        <div class="section_header">
            <div class="section_header_text">
                <h1>Suivi des Devoirs & Exercices</h1>
                <p>Retrouvez les devoirs et exercices de votre groupe, soumettez vos fichiers en ligne et suivez leur correction.</p>
            </div>
            <div class="badge_pnc">
                <i class="fa-solid fa-plane-departure"></i> Académie PNC
            </div>
        </div>

        <div class="filter_toolbar">
            <div class="course_search_box">
                <i class="fa-solid fa-magnifying-glass" style="color: var(--color-text-muted);"></i>
                <input type="text" id="homeworkSearchInput" placeholder="Filtrer par module ou titre...">
            </div>
            <div class="filter_categories">
                <button class="filter_btn active" data-filter="all">Tous</button>
                @foreach ($modules as $module)
                    <button class="filter_btn" data-filter="{{ $module->NomMod }}">{{ $module->NomMod }}</button>
                @endforeach
            </div>
        </div>

        <div class="homework_list" id="homeworkList">
            @forelse ($evaluations as $evaluation)
                @php
                    $rendu = $submissions->get($evaluation->CodeEval);
                    $correction = $rendu?->correction;
                    $isExercise = mb_strtolower($evaluation->TypeEval) === 'exercice';
                    $moduleName = $evaluation->module?->NomMod ?? 'Autre';
                    $isReadOnly = ! $currentGroupIds->contains($evaluation->IdGroupe);
                    $isLate = $evaluation->estEchue();
                    $isDueSoon = $evaluation->DateEcheance && ! $isLate && now()->diffInHours($evaluation->DateEcheance) < 24;
                @endphp
                <div class="homework_item" data-category="{{ $moduleName }}">
                    <div class="hw_type_icon {{ $isExercise ? 'exercice' : 'devoir' }}">
                        <i class="fa-solid {{ $isExercise ? 'fa-dumbbell' : 'fa-file-pen' }}"></i>
                    </div>
                    <div class="hw_info_section">
                        <div class="hw_badges">
                            <span class="type_badge {{ $isExercise ? 'exercice' : 'devoir' }}">{{ $isExercise ? 'Exercice' : 'Devoir noté' }}</span>
                            <span class="category_tag">{{ $moduleName }}</span>
                            @if ($correction)
                                <span class="deadline_badge normal"><i class="fa-solid fa-circle-check"></i> Note : {{ rtrim(rtrim(number_format((float) $correction->Note, 2, ',', ''), '0'), ',') }}</span>
                            @elseif ($rendu)
                                <span class="deadline_badge warning"><i class="fa-regular fa-clock"></i> Rendu envoyé, en attente de correction</span>
                            @elseif (! $evaluation->DateEcheance)
                                <span class="deadline_badge urgent"><i class="fa-regular fa-clock"></i> À rendre</span>
                            @endif
                            @if ($evaluation->DateEcheance && ($rendu || ! $isLate))
                                <span class="deadline_badge {{ $isDueSoon ? 'warning' : 'normal' }}"><i class="fa-regular fa-calendar"></i> À rendre avant le {{ $evaluation->DateEcheance->format('d/m/Y \à H:i') }}</span>
                            @endif
                            @if ($isReadOnly)
                                <span class="deadline_badge normal"><i class="fa-solid fa-lock"></i> Ancien groupe · lecture seule</span>
                            @endif
                        </div>
                        <h4 class="hw_title">{{ $evaluation->TitreEval }}</h4>
                        <p>{{ $evaluation->Instructions }}</p>
                        <small>Par {{ $evaluation->professeur?->nom_complet }}</small>
                    </div>
                    <div class="hw_actions">
                        @if ($evaluation->FichierEval)
                            <a class="btn_action btn_pdf" href="{{ Storage::disk('public')->url($evaluation->FichierEval) }}" target="_blank" rel="noopener">
                                <i class="fa-solid fa-file-arrow-down"></i> Sujet
                            </a>
                        @endif
                        @if ($evaluation->FichierCorrection)
                            <a class="btn_action btn_pdf" href="{{ Storage::disk('public')->url($evaluation->FichierCorrection) }}" target="_blank" rel="noopener">
                                <i class="fa-solid fa-file-circle-check"></i> Voir le corrigé
                            </a>
                        @endif
                        @if ($rendu)
                            <a class="btn_action btn_pdf" href="{{ Storage::disk('public')->url($rendu->FichierRendu) }}" target="_blank" rel="noopener">
                                <i class="fa-solid fa-eye"></i> Mon rendu
                            </a>
                        @endif
                        @if (! $rendu && $isLate)
                            <span class="deadline_badge urgent deadline_missed" role="alert"><i class="fa-solid fa-triangle-exclamation"></i> Vous n'avez pas rendu le corrigé à temps.</span>
                        @elseif ($rendu && $isLate && ! $correction)
                            <small class="deadline_over">Délai dépassé</small>
                        @endif
                        @if (! $correction && ! $isReadOnly && ! $isLate)
                            <button type="button" class="btn_action btn_video"
                                onclick="openSubmissionForm(@js($evaluation->TitreEval), @js($rendu ? route('Etudiant.rendus.modifier', $rendu) : route('Etudiant.rendus.creer', $evaluation)), {{ $rendu ? 'true' : 'false' }})">
                                <i class="fa-solid fa-upload"></i> {{ $rendu ? 'Remplacer' : 'Soumettre' }}
                            </button>
                        @endif
                        @if ($rendu && ! $correction && ! $isReadOnly && ! $isLate)
                            <form method="POST" action="{{ route('Etudiant.rendus.supprimer', $rendu) }}" onsubmit="return confirm('Supprimer votre rendu ?');" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn_action btn_pdf"><i class="fa-solid fa-trash"></i> Supprimer</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p style="padding: 24px; color: var(--color-text-muted);">Aucun devoir ni exercice n'a encore été publié pour votre groupe.</p>
            @endforelse
        </div>
    </div>

    <div class="modal_video_overlay" id="homeworkModal">
        <form method="POST" id="submissionForm" enctype="multipart/form-data" class="modal_content submission_modal">
            @csrf
            <input type="hidden" name="_method" id="submissionMethod" value="PUT" disabled>
            <div class="modal_header">
                <h3><i class="fa-solid fa-cloud-arrow-up" style="color: var(--color-accent);"></i> <span id="modalHeading">Soumettre votre travail</span></h3>
                <button type="button" class="close_modal_btn" onclick="closeSubmissionForm()" aria-label="Fermer">&times;</button>
            </div>
            <div class="submission_body">
                <p id="modalHwTitle" class="submission_title"></p>
                <div class="submission_dropzone">
                    <label for="hwFileBrowse">Fichier à envoyer</label>
                    <input type="file" name="FichierRendu" id="hwFileBrowse" required data-max-mb="5" accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip,.jpg,.jpeg,.png">
                    <small class="file_hint">Formats acceptés : PDF, Word, PowerPoint, TXT, ZIP, JPG, PNG. Taille maximale : 5 Mo.</small>
                </div>
            </div>
            <div class="modal_footer">
                <button type="button" class="btn_action btn_pdf" onclick="closeSubmissionForm()">Annuler</button>
                <button type="submit" class="btn_action btn_video">Confirmer l'envoi</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const filterBtns = document.querySelectorAll('.filter_btn');
            const homeworkItems = document.querySelectorAll('.homework_item');
            const searchInput = document.getElementById('homeworkSearchInput');
            let activeFilter = 'all';

            const applyFilters = () => {
                const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : '';

                homeworkItems.forEach(item => {
                    const matchesCategory = activeFilter === 'all' || item.dataset.category === activeFilter;
                    const text = item.querySelector('.hw_title').textContent.toLowerCase() + ' ' + item.dataset.category.toLowerCase();
                    item.style.display = matchesCategory && text.includes(searchValue) ? 'flex' : 'none';
                });
            };

            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeFilter = btn.dataset.filter;
                    applyFilters();
                });
            });

            searchInput?.addEventListener('input', applyFilters);
        });

        const modal = document.getElementById('homeworkModal');

        function openSubmissionForm(homeworkTitle, action, isReplacement) {
            document.getElementById('modalHwTitle').textContent = homeworkTitle;
            document.getElementById('modalHeading').textContent = isReplacement ? 'Remplacer votre rendu' : 'Soumettre votre travail';
            const form = document.getElementById('submissionForm');
            form.action = action;
            const method = document.getElementById('submissionMethod');
                        method.disabled = !isReplacement;
            form.reset();
            modal.classList.add('active');
        }

        function closeSubmissionForm() {
            modal.classList.remove('active');
        }

        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeSubmissionForm();
            }
        });
    </script>

    <!-- Footer Solidaire -->
    <footer class="student_footer">
        <div class="footer_content">
            <p>&copy; 2026 <a href="#">Groupe Komptech Cimat</a>. Tous droits réservés.</p>
            <div class="footer_socials">
                <a href="#" aria-label="Facebook" target="_blank"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="LinkedIn" target="_blank"><i class="fa-brands fa-linkedin-in"></i></a>
                <a href="#" aria-label="Instagram" target="_blank"><i class="fa-brands fa-instagram"></i></a>
            </div>
        </div>
    </footer>
</div>
@endsection
