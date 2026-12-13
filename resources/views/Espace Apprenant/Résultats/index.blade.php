@extends('template-student')

@section('content')
<div class="contenu_dashboard student_results_page">
    <header class="top dashboard">
        <div class="title-section">
            <i class="fa-solid fa-chart-line"></i>
            <h3>Mes résultats</h3>
        </div>

        <div class="nav">
            <div class="search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" placeholder="Rechercher un résultat...">
            </div>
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
            <div class="badge_pnc">
                <i class="fa-solid fa-plane-departure"></i> {{ $etudiant->groupesActuels->pluck('NomGroupe')->join(', ') }}
            </div>
        </section>

        <section class="results_stats" aria-label="Synthèse des résultats">
            <article class="stat result_stat_card">
                <div class="icon"><i class="fa-solid fa-star"></i></div>
                <div class="info_stat">
                    <p>Moyenne générale</p>
                    <p class="stat_num">{{ $average !== null ? number_format($average, 1, ',', '').' / 20' : '—' }}</p>
                    <p class="stat_period neutral">Travaux corrigés</p>
                </div>
            </article>
            <article class="stat result_stat_card">
                <div class="icon"><i class="fa-solid fa-award"></i></div>
                <div class="info_stat">
                    <p>Meilleure note</p>
                    <p class="stat_num">{{ $best ? number_format((float) $best->correction->Note, 1, ',', '').' / '.rtrim(rtrim(number_format((float) $best->evaluation->NoteMaxEval, 2, ',', ''), '0'), ',') : '—' }}</p>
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
                            $max = (float) $rendu->evaluation->NoteMaxEval;
                            $ratio = $max > 0 ? (float) $rendu->correction->Note / $max : 0;
                            $level = $ratio >= 0.8 ? 'excellent' : ($ratio >= 0.6 ? 'good' : 'average');
                            $isExercise = mb_strtolower($rendu->evaluation->TypeEval) === 'exercice';
                        @endphp
                        <div class="grade_item">
                            <div class="grade_status {{ $level }}"><i class="fa-solid {{ $level === 'average' ? 'fa-minus' : 'fa-check' }}"></i></div>
                            <div class="grade_info">
                                <div><h3>{{ $rendu->evaluation->TitreEval }}</h3><span class="grade_type {{ $isExercise ? 'exercice' : 'devoir' }}">{{ $isExercise ? 'Exercice' : 'Devoir' }}</span></div>
                                <p>{{ $rendu->evaluation->cours?->module?->NomMod }} • Remis le {{ $rendu->created_at?->format('d/m/Y') }}</p>
                            </div>
                            <div class="grade_score {{ $level }}"><strong>{{ number_format((float) $rendu->correction->Note, 1, ',', '') }}</strong><span>/{{ rtrim(rtrim(number_format($max, 2, ',', ''), '0'), ',') }}</span></div>
                        </div>
                    @empty
                        <p style="padding: 16px; color: var(--color-text-muted);">Aucun travail corrigé pour le moment.</p>
                    @endforelse
                </div>
            </article>

            <div class="results_side">
                <article class="results_panel subject_panel">
                    <div class="results_panel_header">
                        <div><h2>Moyennes par matière</h2><p>Sur 20</p></div>
                    </div>
                    <div class="subject_grades">
                        @forelse ($averageByModule as $moduleName => $moduleAverage)
                            <div class="subject_grade">
                                <div><span>{{ $moduleName }}</span><strong>{{ number_format($moduleAverage, 1, ',', '') }}</strong></div>
                                <div class="subject_bar"><span style="width: {{ round($moduleAverage / 20 * 100, 1) }}%"></span></div>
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
                            <strong>{{ $average !== null ? number_format($average, 1, ',', '') : '—' }}</strong>
                            <span>/20</span>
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
