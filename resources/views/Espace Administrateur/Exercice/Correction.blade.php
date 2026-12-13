@extends('template-admin')
@section('title', 'Corrections & Notations')

@section('content')
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Corrections &amp; Suivi des Notations</h1>
            <p>Consultez les devoirs rendus par les apprenants, leurs notes et leurs commentaires.</p>
        </div>
        <div class="admin_page_actions">
            <a href="{{ route('Administrateur.liste-evaluations') }}" class="btn_admin_secondary">
                <i class="fa-solid fa-arrow-left"></i> Liste des devoirs
            </a>
            <button class="btn_admin_primary" type="button" data-modal-open="createCorrectionModal">
                <i class="fa-solid fa-file-circle-check" aria-hidden="true"></i> Publier un corrigé type
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" style="margin-bottom:1rem;color:#dc2626;">
            @foreach ($errors->all() as $error)
                <p style="margin:0;">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Barre de filtrage -->
    <div class="admin_filter_bar">
        <div class="admin_filter_group">
            <button class="admin_filter_pill active" type="button" data-filter="all">Toutes les copies</button>
            <button class="admin_filter_pill" type="button" data-filter="pending">En attente de note</button>
            <button class="admin_filter_pill" type="button" data-filter="graded">Corrigées &amp; notées</button>
        </div>

        <div class="admin_filter_search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" id="correctionSearchInput" placeholder="Rechercher par apprenant ou devoir...">
        </div>
    </div>

    <!-- Liste des copies soumises -->
    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-clipboard-check"></i> Copies soumises par les étudiants</h2>
        </div>
        <div class="submission_list" id="submissionList">
            @forelse ($submissions as $rendu)
                @php
                    $student = $rendu->etudiant;
                    $evaluation = $rendu->evaluation;
                    $correction = $rendu->correction;
                    $isPreviousGroup = ! $student->groupesActuels->contains('IdGroupe', $evaluation->IdGroupe);
                @endphp
                <article class="submission_row" data-category="{{ $correction ? 'graded' : 'pending' }}">
                    <span class="submission_avatar avatar-blue" aria-hidden="true">{{ mb_strtoupper(mb_substr($student->PrenomEtud, 0, 1).mb_substr($student->NomEtud, 0, 1)) }}</span>
                    <div class="submission_student">
                        <h3>{{ $student->PrenomEtud }} {{ $student->NomEtud }}</h3>
                        <span>{{ $evaluation->groupe?->NomGroupe }}{{ $isPreviousGroup ? ' (ancien groupe)' : '' }}</span>
                    </div>
                    <div class="submission_assignment">
                        <strong>{{ $evaluation->TitreEval }}</strong>
                        <span>{{ $evaluation->module?->NomMod }}</span>
                        <span>Rendu le {{ $rendu->created_at?->format('d/m/Y à H\hi') }}</span>
                        @if ($correction)
                            <span>Corrigé par {{ $correction->professeur?->nom_complet ?? 'l’administration' }}</span>
                        @endif
                        <a class="submission_file" href="{{ Storage::disk('public')->url($rendu->FichierRendu) }}" target="_blank" rel="noopener"><i class="fa-regular fa-file" aria-hidden="true"></i> Voir le travail</a>
                    </div>
                    @if ($correction)
                        <span class="submission_status status-corrected">Noté · {{ (float) $correction->Note }}</span>
                    @else
                        <span class="submission_status status-pending">À noter</span>
                    @endif
                    <a class="submission_view_button" href="{{ Storage::disk('public')->url($rendu->FichierRendu) }}" target="_blank" rel="noopener" aria-label="Consulter la copie de {{ $student->PrenomEtud }} {{ $student->NomEtud }}"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>
                    <details class="grading_disclosure">
                        <summary><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> {{ $correction ? 'Voir la correction' : 'Corriger & commenter' }}</summary>
                        <form class="grading_form" method="POST" action="{{ route('Administrateur.enregistrer-correction', ['rendu' => $rendu->CodeRendu]) }}">
                            @csrf
                            <label>Note<input type="number" name="Note" min="0" max="999.99" step="0.25" value="{{ $correction?->Note }}" required></label>
                            <label>Commentaire<textarea name="Commentaire" rows="3" placeholder="Votre retour à l’apprenant...">{{ $correction?->Commentaire }}</textarea></label>
                            <button class="grading_submit" type="submit">{{ $correction ? 'Modifier la note' : 'Noter' }}</button>
                        </form>
                    </details>
                </article>
            @empty
                <p style="padding: 24px;">Aucun travail n'a encore été rendu.</p>
            @endforelse
        </div>
    </div>

    <!-- Modale : Publier un corrigé type -->
    <div class="admin_modal" id="createCorrectionModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-file-circle-check"></i>
                    <div>
                        <h2>Publier un corrigé type</h2>
                        <p>Mettez à disposition la solution détaillée pour les apprenants.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createCorrectionModal" aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="#" enctype="multipart/form-data">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="corr_exercise">Devoir rattaché</label>
                            <select id="corr_exercise" name="exercise_id" required>
                                <option value="1">Étude de cas : Dépressurisation cabine (PNC 2026-A)</option>
                                <option value="2">Évaluation Blanche CCA : Réglementation &amp; Sécurité</option>
                                <option value="3">Gestion de passager perturbateur (PNC 2026-B)</option>
                            </select>
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="corr_title">Titre du corrigé</label>
                            <input type="text" id="corr_title" name="title" placeholder="Ex: Corrigé officiel et barème détaillé" required>
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="corr_teacher">Professeur correcteur référent</label>
                            <select id="corr_teacher" name="teacher_id" required>
                                <option value="1">M. Alain N'Dri (Sécurité Sauvetage Cabine)</option>
                                <option value="2">Mme. Claire Diop (Relation Client &amp; Service)</option>
                                <option value="3">M. Robert Kouassi (Réglementation IATA &amp; DGR)</option>
                                <option value="4">Dr. Kouassi (Premiers Secours Aéronautiques)</option>
                                <option value="admin">Direction des Études (Administration)</option>
                            </select>
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="corr_notes">Commentaires &amp; Remarques générales</label>
                            <textarea id="corr_notes" name="notes" placeholder="Points clés où la majorité des apprenants ont rencontré des difficultés..."></textarea>
                        </div>
                        <div class="admin_form_group col_full">
                            <label>Fichier du corrigé type (PDF)</label>
                            <input type="file" name="video_file" accept="video/*" >
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createCorrectionModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary"><i class="fa-solid fa-check-double"></i> Diffuser le corrigé</button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Script de filtrage et recherche des corrections -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterPills = document.querySelectorAll('.admin_filter_pill');
            const submissionRows = document.querySelectorAll('.submission_row');
            const searchInput = document.getElementById('correctionSearchInput');

            let currentFilter = 'all';

            function filterSubmissions() {
                const searchTerm = searchInput.value.toLowerCase().trim();

                submissionRows.forEach(row => {
                    const category = row.getAttribute('data-category');
                    const textContent = row.textContent.toLowerCase();

                    const matchesCategory = (currentFilter === 'all' || category === currentFilter);
                    const matchesSearch = textContent.includes(searchTerm);

                    if (matchesCategory && matchesSearch) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            filterPills.forEach(pill => {
                pill.addEventListener('click', function () {
                    filterPills.forEach(p => p.classList.remove('active'));
                    this.classList.add('active');
                    currentFilter = this.getAttribute('data-filter');
                    filterSubmissions();
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', filterSubmissions);
            }
        });
    </script>
@endsection
