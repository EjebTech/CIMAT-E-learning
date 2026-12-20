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
                <h1>Bilan</h1>
                <p>Résultats de votre module dans les groupes que vous avez terminés.</p>
            </div>
        </section>

        <form class="bilan_group_picker" method="GET" action="{{ route('Professeur.bilan') }}">
            <label for="bilan-group">Groupe</label>
            <select id="bilan-group" name="groupe" onchange="this.form.submit()">
                @foreach ($groupes as $option)
                    <option value="{{ $option->IdGroupe }}" @selected($option->IdGroupe === $group->IdGroupe)>{{ $option->NomGroupe }}{{ $option->periodeLibelle() ? ' · '.$option->periodeLibelle() : '' }}</option>
                @endforeach
            </select>
        </form>

        <section class="bilan_state {{ $group->estTermine() ? 'is_finished' : '' }}" aria-label="État du groupe">
            <strong>
                @if ($group->estTermine())
                    Groupe terminé le {{ $group->TermineLe->format('d/m/Y') }}
                @else
                    Groupe en cours de clôture : {{ $progression['termines'] }} formateur{{ $progression['termines'] > 1 ? 's' : '' }} sur {{ $progression['total'] }} {{ $progression['termines'] > 1 ? 'ont' : 'a' }} terminé
                @endif
            </strong>
            <span>{{ $group->formation?->NomForm }}{{ $group->periodeLibelle() ? ' · '.$group->periodeLibelle() : '' }} · Module : {{ $module?->NomMod }}</span>
        </section>

        <section class="evaluation_summary" aria-label="Résumé du module">
            <article><span class="evaluation_summary_icon summary-blue"><i class="fa-solid fa-users" aria-hidden="true"></i></span><div><strong>{{ $summary['students'] }}</strong><span>Étudiants</span></div></article>
            <article><span class="evaluation_summary_icon summary-green"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span><div><strong>{{ $summary['passed'] }}</strong><span>Réussis</span></div></article>
            <article><span class="evaluation_summary_icon summary-orange"><i class="fa-solid fa-circle-xmark" aria-hidden="true"></i></span><div><strong>{{ $summary['failed'] }}</strong><span>Échoués</span></div></article>
            <article><span class="evaluation_summary_icon summary-blue"><i class="fa-solid fa-percent" aria-hidden="true"></i></span><div><strong>{{ $summary['rate'] !== null ? $summary['rate'].' %' : '—' }}</strong><span>Taux de réussite</span></div></article>
            <article><span class="evaluation_summary_icon summary-blue"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i></span><div><strong>{{ $summary['average'] !== null ? number_format($summary['average'], 2, ',', '') : '—' }}</strong><span>Moyenne du module /20</span></div></article>
        </section>

        <section class="submissions_panel" aria-labelledby="bilan-title">
            <header class="evaluation_section_header">
                <div>
                    <h2 id="bilan-title">Résultats par étudiant</h2>
                    <p>Moyenne de votre module, calculée en direct (un travail non rendu dont l'échéance est dépassée compte 0).</p>
                </div>
            </header>

            <div class="course_filters" aria-label="Filtrer les résultats du module" style="margin-bottom: 15px;">
                @foreach (['' => 'Tous', 'reussi' => 'Réussis', 'echoue' => 'Échoués'] as $statusValue => $statusLabel)
                    <a class="course_filter {{ ($status ?? '') === $statusValue ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['statut' => $statusValue ?: null]) }}">{{ $statusLabel }}</a>
                @endforeach
            </div>

            <div class="bilan_table_wrap">
                <table class="bilan_table">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Moyenne du module /20</th>
                            <th>Résultat du module</th>
                            <th>Résultat final de l'étudiant (tous modules)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td data-label="Étudiant">{{ $row['student']->PrenomEtud }} {{ $row['student']->NomEtud }}</td>
                                @if ($row['average'] === null)
                                    <td data-label="Moyenne du module /20" colspan="2" class="bilan_muted">Aucune évaluation</td>
                                @else
                                    <td data-label="Moyenne du module /20">{{ number_format($row['average'], 2, ',', '') }}</td>
                                    <td data-label="Résultat du module"><span class="bilan_badge {{ $row['result'] === 'reussi' ? 'is_passed' : 'is_failed' }}">{{ $row['result'] === 'reussi' ? 'Réussi' : 'Échoué' }}</span></td>
                                @endif
                                <td data-label="Résultat final de l'étudiant (tous modules)">
                                    @if (! $group->estTermine())
                                        <span class="bilan_muted">En attente de la clôture du groupe par tous les formateurs</span>
                                    @elseif ($row['finalResult'] === null)
                                        <span class="bilan_muted">Aucune évaluation</span>
                                    @else
                                        {{ number_format((float) $row['finalAverage'], 2, ',', '') }} <span class="bilan_badge {{ $row['finalResult'] === 'reussi' ? 'is_passed' : 'is_failed' }}">{{ $row['finalResult'] === 'reussi' ? 'Réussi' : 'Échoué' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="bilan_muted" style="text-align:center;">Aucun étudiant à afficher.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="bilan_note">Résultat du module : moyenne de l'étudiant dans votre matière. Résultat final : moyenne de l'étudiant sur tous les modules de la formation, enregistrée quand tous les formateurs ont terminé.</p>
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
