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
                <h1>Travaux rendus</h1>
                <p>Consultez les rendus de vos apprenants, attribuez une note et laissez un commentaire.</p>
            </div>
        </section>

        <section class="evaluation_summary" aria-label="Résumé des travaux rendus">
            <article><span class="evaluation_summary_icon summary-orange"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span><div><strong>{{ $pendingCount }}</strong><span>Rendus à corriger</span></div></article>
            <article><span class="evaluation_summary_icon summary-green"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span><div><strong>{{ $correctedCount }}</strong><span>Rendus corrigés</span></div></article>
        </section>

        <section class="submissions_panel" aria-labelledby="submissions-title">
            <header class="evaluation_section_header">
                <div>
                    <h2 id="submissions-title">Travaux rendus</h2>
                    <p>Ouvrez un rendu pour attribuer une note et laisser un commentaire.</p>
                </div>
                <form class="evaluation_section_tools" method="GET" action="{{ url()->current() }}">
                    @foreach (['groupe', 'type', 'statut'] as $kept)
                        @if (request($kept))
                            <input type="hidden" name="{{ $kept }}" value="{{ request($kept) }}">
                        @endif
                    @endforeach
                    <div class="evaluation_search">
                        <label for="evaluation-search">Rechercher un élève, un devoir ou un exercice</label>
                        <div><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input id="evaluation-search" type="search" name="q" value="{{ request('q') }}" placeholder="Nom ou titre..."></div>
                    </div>
                </form>
            </header>

            <div class="course_filters" aria-label="Filtrer les travaux rendus" style="margin-bottom: 15px;">
                @foreach (['' => 'Tous', 'exercice' => 'Exercices', 'devoir' => 'Devoirs'] as $typeValue => $typeLabel)
                    <a class="course_filter {{ (request('type') ?? '') === $typeValue ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['type' => $typeValue ?: null, 'page' => null]) }}">{{ $typeLabel }}</a>
                @endforeach
                <span style="border-left: 1px solid var(--color-border); margin-inline: 4px;"></span>
                @foreach (['pending' => 'À corriger', 'corrected' => 'Corrigés'] as $statusValue => $statusLabel)
                    <a class="course_filter {{ request('statut') === $statusValue ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['statut' => request('statut') === $statusValue ? null : $statusValue, 'page' => null]) }}">{{ $statusLabel }}</a>
                @endforeach
            </div>

            <div class="submission_list">
                @forelse ($submissions as $submission)
                    @php
                        $student = $submission->etudiant;
                        $evaluation = $submission->evaluation;
                        $correction = $submission->correction;
                        $studentName = trim(($student?->PrenomEtud ?? '').' '.($student?->NomEtud ?? ''));
                    @endphp
                    <article class="submission_row">
                        <span class="submission_avatar avatar-blue" aria-hidden="true">{{ mb_strtoupper(mb_substr($student?->PrenomEtud ?? '?', 0, 1).mb_substr($student?->NomEtud ?? '', 0, 1)) }}</span>
                        <div class="submission_student"><h3>{{ $studentName }}</h3><span>{{ $student?->groupesActuels->pluck('NomGroupe')->join(', ') }}</span></div>
                        <div class="submission_assignment"><span class="evaluation_type" style="margin-bottom: 3px; display:inline-block;">{{ ucfirst($evaluation->TypeEval) }}</span><strong>{{ $evaluation->TitreEval }}</strong><span>Rendu le {{ $submission->created_at?->translatedFormat('j M Y') }}</span></div>
                        <span class="submission_status {{ $correction ? 'status-corrected' : 'status-pending' }}">{{ $correction ? 'Corrigé · '.rtrim(rtrim(number_format((float) $correction->Note, 2, '.', ''), '0'), '.') : 'À corriger' }}</span>
                        <a class="submission_view_button" href="{{ Storage::disk('public')->url($submission->FichierRendu) }}" target="_blank" rel="noopener noreferrer" aria-label="Consulter le rendu"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>
                        @if (in_array($evaluation->IdGroupe, $finishedGroupIds, true))
                            <span class="submission_status status-pending">Terminé</span>
                        @else
                        <details class="grading_disclosure">
                            <summary><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> {{ $correction ? 'Voir la correction' : 'Corriger & commenter' }}</summary>
                            <form class="grading_form" method="POST" action="{{ route('Professeur.corrections.enregistrer', ['rendu' => $submission->CodeRendu]) }}">
                                @csrf
                                <label>Note<input type="number" name="Note" min="0" max="999.99" step="0.25" value="{{ $correction?->Note }}" required></label>
                                <label>Commentaire<textarea name="Commentaire" rows="3" placeholder="Votre retour à l’apprenant...">{{ $correction?->Commentaire }}</textarea></label>
                                <button class="grading_submit" type="submit">{{ $correction ? 'Modifier la correction' : 'Enregistrer la correction' }}</button>
                            </form>
                        </details>
                        @endif
                    </article>
                @empty
                    <p style="padding:1.5rem;text-align:center;color:#64748b;">Aucun travail rendu pour le moment.</p>
                @endforelse
            </div>
        
            {{ $submissions->links('partials.pagination') }}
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
@endsection
