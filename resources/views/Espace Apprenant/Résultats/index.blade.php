@extends('template-student')

@section('content')
<div class="contenu_dashboard student_results_page">
    <header class="top dashboard">
        <div class="title-section">
            <i class="fa-solid fa-chart-line"></i>
            <h3>Mes résultats</h3>
        </div>

        <div class="nav">
            <div class="notif">
                <a href="#" class="notification-icon">
                    <i class="fa-solid fa-bell"></i>
                    <span class="badge">3</span>
                </a>
            </div>
            @include('partials.student-pill')
        </div>
    </header>

    <main class="results_content">
        <section class="section_header results_banner">
            <div class="section_header_text">
                <h1>Résultats Académiques</h1>
                <p>Consultez vos notes, suivez votre progression et analysez vos performances par matière tout au long de la session.</p>
            </div>
            @if ($hasCurrentGroup)
                <div class="badge_pnc">
                    <i class="fa-solid fa-plane-departure"></i> {{ $etudiant->groupesActuels->pluck('NomGroupe')->join(', ') }}
                </div>
            @endif
        </section>

        @if ($finalResults->isNotEmpty())
            <section class="results_stats" aria-label="Résultat final des groupes terminés">
                @foreach ($finalResults as $group)
                    <article class="stat result_stat_card group_final_result">
                        <div class="icon"><i class="fa-solid fa-flag-checkered"></i></div>
                        <div class="info_stat">
                            <p>Résultat du groupe {{ $group->NomGroupe }}</p>
                            <p class="stat_num">{{ number_format((float) $group->pivot->Moyenne, 2, ',', '') }} / 20
                                <span class="badge_status {{ $group->pivot->Resultat === 'reussi' ? 'badge_success' : 'badge_danger' }}">{{ $group->pivot->Resultat === 'reussi' ? 'Réussi' : 'Échoué' }}</span>
                            </p>
                            <p class="stat_period neutral">Résultat final du groupe : toutes les évaluations comptent, une évaluation non rendue compte 0.</p>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif

        @if ($hasCurrentGroup)
            <section class="results_stats" aria-label="Synthèse des résultats">
                <article class="stat result_stat_card">
                    <div class="icon"><i class="fa-solid fa-star"></i></div>
                    <div class="info_stat">
                        <p>Moyenne générale</p>
                        <p class="stat_num">{{ $average !== null ? number_format($average, 2, ',', '') : '—' }}</p>
                        <p class="stat_period neutral">Les travaux non rendus dont l'échéance est dépassée comptent 0.</p>
                    </div>
                </article>
                <article class="stat result_stat_card">
                    <div class="icon"><i class="fa-solid fa-award"></i></div>
                    <div class="info_stat">
                        <p>Meilleure note</p>
                        <p class="stat_num">{{ $best ? number_format((float) $best->correction->Note, 1, ',', '') : '—' }}</p>
                        <p class="stat_period neutral">{{ $best?->evaluation->TitreEval }}</p>
                    </div>
                </article>
                <article class="stat result_stat_card">
                    <div class="icon"><i class="fa-solid fa-list-check"></i></div>
                    <div class="info_stat">
                        <p>Évaluations</p>
                        <p class="stat_num">{{ $corrected->count() }}</p>
                        <p class="stat_period neutral">{{ $totalHomeworks }} devoirs • {{ $totalExercises }} exercices</p>
                    </div>
                </article>
                <article class="stat result_stat_card">
                    <div class="icon"><i class="fa-solid fa-ranking-star"></i></div>
                    <div class="info_stat">
                        <p>Classement</p>
                        <p class="stat_num">{{ $rank ?? '—' }}@if ($rank)<sup>{{ $rank === 1 ? 'er' : 'e' }}</sup>@endif</p>
                        <p class="stat_period neutral">Sur {{ $classSize }} apprenants</p>
                    </div>
                </article>
            </section>

            <section class="results_main_grid">
                <article class="results_panel grade_list_panel">
                    <div class="results_panel_header">
                        <div>
                            <h2>Notes obtenues</h2>
                            <p>Évaluations corrigées</p>
                        </div>
                    </div>

                    <div class="grade_list">
                        @forelse ($corrected as $rendu)
                            @php
                                $isExercise = mb_strtolower($rendu->evaluation->TypeEval) === 'exercice';
                            @endphp
                            <div class="grade_item">
                                <div class="grade_status good"><i class="fa-solid fa-check"></i></div>
                                <div class="grade_info">
                                    <div><h3>{{ $rendu->evaluation->TitreEval }}</h3><span class="grade_type {{ $isExercise ? 'exercice' : 'devoir' }}">{{ $isExercise ? 'Exercice' : 'Devoir' }}</span></div>
                                    <p>{{ $rendu->evaluation->module?->NomMod }} • Remis le {{ $rendu->created_at?->format('d/m/Y') }}</p>
                                </div>
                                <div class="grade_score"><strong>{{ number_format((float) $rendu->correction->Note, 1, ',', '') }}</strong></div>
                            </div>
                        @empty
                            <p style="padding: 16px; color: var(--color-text-muted);">Aucun travail corrigé pour le moment.</p>
                        @endforelse
                    </div>
                </article>

                <div class="results_side">
                    <article class="results_panel subject_panel">
                        <div class="results_panel_header">
                            <div><h2>Moyennes par matière</h2><p>Moyenne des notes</p></div>
                        </div>
                        <div class="subject_grades">
                            @forelse ($averageByModule as $moduleName => $moduleAverage)
                                <div class="subject_grade">
                                    <div><span>{{ $moduleName }}</span><strong>{{ number_format($moduleAverage, 2, ',', '') }}</strong></div>
                                </div>
                            @empty
                                <p style="color: var(--color-text-muted);">Aucune moyenne disponible.</p>
                            @endforelse
                        </div>
                    </article>

                    <article class="results_panel progression_panel">
                        <div class="results_panel_header">
                            <div><h2>Progression</h2><p>Depuis votre première note</p></div>
                        </div>
                        <div class="progress_overview">
                            <div class="progress_score">
                                <strong>{{ $average !== null ? number_format($average, 2, ',', '') : '—' }}</strong>
                            </div>
                            @if ($average !== null && $firstScore !== null)
                                @php($gain = $average - $firstScore)
                                <div class="progress_gain">
                                    <i class="fa-solid {{ $gain >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }}"></i>
                                    <strong>{{ $gain >= 0 ? '+' : '' }}{{ number_format($gain, 1, ',', '') }} point</strong>
                                    <span>par rapport à votre première note ({{ number_format($firstScore, 1, ',', '') }})</span>
                                </div>
                            @endif
                        </div>
                    </article>
                </div>
            </section>
        @else
            <article class="results_panel">
                <p style="padding: 16px; color: var(--color-text-muted);">Aucun groupe actuel</p>
            </article>
        @endif

        @if ($formerResults->isNotEmpty())
            <div class="results_panel_header">
                <div>
                    <h2>Groupes précédents</h2>
                    <p>Consultation seule</p>
                </div>
            </div>

            @foreach ($formerResults as $result)
                @php($group = $result['group'])
                <article class="results_panel grade_list_panel">
                    <div class="results_panel_header">
                        <div>
                            <h2>{{ $group->NomGroupe }}</h2>
                            <p>{{ $group->formation?->NomForm ?? '—' }}{{ $group->periodeLibelle() ? ' · '.$group->periodeLibelle() : '' }} · du {{ \Illuminate\Support\Carbon::parse($group->pivot->DateDebut)->format('d/m/Y') }} au {{ \Illuminate\Support\Carbon::parse($group->pivot->DateFin)->format('d/m/Y') }}</p>
                        </div>
                        <div class="grade_score"><strong>{{ $result['average'] !== null ? number_format($result['average'], 1, ',', '') : '—' }}</strong></div>
                    </div>

                    <div class="grade_list">
                        @forelse ($result['submissions'] as $rendu)
                            <div class="grade_item">
                                <div class="grade_status good"><i class="fa-solid fa-check"></i></div>
                                <div class="grade_info">
                                    <div><h3>{{ $rendu->evaluation->TitreEval }}</h3></div>
                                    <p>{{ $rendu->evaluation->module?->NomMod ?? 'Autre' }}</p>
                                </div>
                                <div class="grade_score"><strong>{{ number_format((float) $rendu->correction->Note, 1, ',', '') }}</strong></div>
                            </div>
                        @empty
                            <p style="padding: 16px; color: var(--color-text-muted);">—</p>
                        @endforelse
                    </div>
                </article>
            @endforeach
        @endif
    </main>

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
