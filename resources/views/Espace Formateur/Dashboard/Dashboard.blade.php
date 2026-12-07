@extends('template-teacher')
@section('content-teacher')
    <div class="dashboard_teacher">
        <header class="top_dashboard_teacher">
            <div class="left">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" placeholder="Recherche un élève, un cours, un devoir...">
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
        <div class="banner_welcome">
            <div class="banner_left">
                <div class="session_ac">
                    <span>SESSION ACADEMIQUE  2026-2027</span>
                </div>
                <h1>Bonjour, Prof. {{ $professeur->nom_complet }}</h1>
                <p>Vous avez {{ $totalPending }} {{ Str::plural('copie', $totalPending) }} en attente d'évaluation.</p>
            </div>
            <div class="banner_right">
                <div class="icon_visio">
                    <i class="fa-solid fa-video"></i>
                    <span class="badge"></span>
                </div>
                <div class="description">
                    <p class="time">Dans 25 minutes (10H15)</p>
                    <p class="class_name">PNC 1ère année </p>
                    <p class="location">Salle PNC . 9 élèves attendus</p>
                </div>
            </div>
        </div>

        <div class="statistics">
            <div class="stat1">
                <div class="top_stat"><h3>Effectifs de mes groupes</h3><i class="fa-solid fa-users"></i></div>
                <div class="main_stat"><div class="chiffre">{{ $effectif }}</div><div class="description">élèves inscrits</div></div>
                <div class="bottom_stat"></div>
            </div>
            <div class="stat2">
                <div class="top_stat"><h3>Copies en attente</h3><i class="fa-solid fa-file-circle-exclamation"></i></div>
                <div class="main_stat"><div class="chiffre">{{ $totalPending }}</div><div class="description">Action requise</div></div>
                <div class="bottom_stat"></div>
            </div>
            <div class="stat3">
                <div class="top_stat"><h3>Mes contenus</h3><i class="fa-solid fa-book-open"></i></div>
                <div class="main_stat"><div class="chiffre">{{ $totalCourses }}</div><div class="description">cours · {{ $totalEvaluations }} devoirs/exercices</div></div>
                <div class="bottom_stat"></div>
            </div>
        </div>
        <div class="list_groups">
            <div class="top">
                <h2>Groupes sous responsabilité</h2>
                <p>Performances collectives et gestion des devoirs</p>
            </div>
            <div class="groups">
                @forelse ($groupes as $groupe)
                    @php($stats = $statsByGroup[$groupe->IdGroupe])
                    <div class="group">
                        <div class="group_name"><h3>{{ mb_strtoupper($groupe->NomGroupe) }}</h3></div>
                        <div class="stat_group">
                            <div class="number"><p>Élèves</p><p>{{ $groupe->etudiants_count }}</p></div>
                            <div class="average"><p>Moyenne</p><p>{{ $stats['average'] !== null ? number_format((float) $stats['average'], 1, ',', '').'/20' : '—' }}</p></div>
                            <div class="devoir"><p>En attente</p><p>{{ $stats['pending'] }} copie(s)</p></div>
                        </div>
                        <div>
                            <a href="{{ route('Professeur.groupes', ['groupe' => $groupe->IdGroupe]) }}"><button type="button">Voir la classe</button></a>
                        </div>
                    </div>
                @empty
                    <p style="padding:1rem;color:#64748b;">Aucun groupe ne vous est encore affecté.</p>
                @endforelse
            </div>
        </div>

        <div class="dashboard_panels">
            <section class="dashboard_panel corrections_panel" aria-labelledby="corrections-title">
                <div class="dashboard_panel-header">
                    <div>
                        <h2 id="corrections-title">Copies &amp; Projets Récents <span class="panel_badge panel_badge-alert">{{ $totalPending }} à évaluer</span></h2>
                        <p>Dernières soumissions étudiantes nécessitant vos retours pédagogiques</p>
                    </div>
                    <div class="panel_controls">
                        <label class="visually_hidden" for="corrections-group">Filtrer par groupe</label>
                        <select id="corrections-group" aria-label="Filtrer les copies par groupe">
                            <option>Tous les groupes</option>
                            <option>Fret Aérien</option>
                            <option>PNC-1ère année</option>
                        </select>
                    </div>
                </div>

                <div class="review_list">
                    @forelse ($recentSubmissions as $submission)
                        @php($student = $submission->etudiant)
                        <article class="review_row">
                            <span class="student_avatar avatar-blue" aria-hidden="true">{{ mb_strtoupper(mb_substr($student?->PrenomEtud ?? '?', 0, 1).mb_substr($student?->NomEtud ?? '', 0, 1)) }}</span>
                            <div class="review_student">
                                <div class="student_identity"><strong>{{ $student?->PrenomEtud }} {{ $student?->NomEtud }}</strong></div>
                                <a href="{{ route('Professeur.evaluations') }}"><i class="fa-regular fa-file-lines" aria-hidden="true"></i> {{ $submission->evaluation->TitreEval }}</a>
                            </div>
                            <div class="review_action">
                                @if ($submission->correction)
                                    <span class="panel_badge panel_badge-success">{{ rtrim(rtrim(number_format((float) $submission->correction->Note, 2, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format((float) $submission->evaluation->NoteMaxEval, 2, '.', ''), '0'), '.') }}</span>
                                @else
                                    <span class="panel_badge panel_badge-alert">À corriger</span>
                                @endif
                                <small>Remis {{ $submission->created_at?->diffForHumans() }}</small>
                            </div>
                            <a class="{{ $submission->correction ? 'secondary_button' : 'primary_button' }}" href="{{ route('Professeur.evaluations') }}"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> {{ $submission->correction ? 'Voir' : 'Noter & Commenter' }}</a>
                        </article>
                    @empty
                        <p style="padding:1rem;color:#64748b;">Aucun rendu pour le moment.</p>
                    @endforelse
                </div>
                <a class="panel_footer-link" href="{{ route('Professeur.evaluations') }}">Ouvrir l'atelier de correction global ({{ $totalPending }} restants) <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            </section>

            <section class="dashboard_panel schedule_panel" aria-labelledby="schedule-title">
                <div class="dashboard_panel-header compact_header">
                    <h2 id="schedule-title"><i class="fa-regular fa-calendar-days" aria-hidden="true"></i> Planning de la journée</h2>
                    <span class="panel_badge">24 Mars</span>
                </div>
                <ol class="schedule_list">
                    <li class="schedule_item active">
                        <div class="schedule_time"><span>10:15 – 11:45</span><span class="panel_badge panel_badge-alert">Imminent</span></div>
                        <h3>Procédures de sécurité et évacuation</h3>
                        <p>Groupe PNC</p>
                    </li>
                    <li class="schedule_item">
                        <div class="schedule_time"><span>14:00 – 16:00</span><span>Présentiel</span></div>
                        <h3>Service à bord et relation passager</h3>
                        <p>Groupe PNC</p>
                    </li>
                    <li class="schedule_item">
                        <div class="schedule_time"><span>16:30 – 17:30</span><span class="panel_badge">Conseil</span></div>
                        <h3>Premiers secours en milieu aéronautique</h3>
                        <p>Groupe PNC</p>
                    </li>
                </ol>
                <a class="calendar_button" href="{{ route('Professeur.groupes') }}"><i class="fa-solid fa-table-cells-large" aria-hidden="true"></i> Consulter le calendrier complet</a>
            </section>

            <section class="dashboard_panel resources_panel" aria-labelledby="resources-title">
                <div class="dashboard_panel-header">
                    <div>
                        <h2 id="resources-title">Ressources &amp; Supports de Cours</h2>
                        <p>Derniers supports diffusés aux étudiants et replays enregistrés</p>
                    </div>
                    <a class="secondary_button" href="{{ route('Professeur.cours-et-ressources') }}"><i class="fa-regular fa-file-lines" aria-hidden="true"></i> Ajouter support</a>
                </div>
                <div class="resource_list">
                    @forelse ($recentCourses as $course)
                        @php($resourceUrl = $course->FichierCours ? Storage::disk('public')->url($course->FichierCours) : $course->UrlCours)
                        <article class="resource_item">
                            <span class="resource_icon {{ $course->TypeCours === 'pdf' ? 'resource_icon-pdf' : 'resource_icon-video' }}"><i class="{{ $course->TypeCours === 'pdf' ? 'fa-regular fa-file-pdf' : 'fa-regular fa-circle-play' }}" aria-hidden="true"></i></span>
                            <div class="resource_content">
                                <div class="resource_meta"><span class="panel_badge">{{ $course->TypeCours === 'pdf' ? 'PDF' : 'Vidéo' }}</span></div>
                                <h3>{{ $course->TitreCours }}</h3>
                                <p>{{ Str::limit($course->DescCours ?? '', 80) }}</p>
                                <div class="resource_actions"><a href="{{ $resourceUrl ?? route('Professeur.cours-et-ressources') }}"><i class="fa-regular fa-eye" aria-hidden="true"></i> Consulter</a></div>
                            </div>
                        </article>
                    @empty
                        <p style="padding:1rem;color:#64748b;">Aucun support pour le moment.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <footer class="teacher_footer">
            <p>&copy; {{ date('Y') }} <a href="{{ route('Professeur.tableau-de-bord') }}">Groupe Komptech Cimat</a>. Tous droits réservés.</p>
            <div class="footer_socials">
                <a href="#" aria-label="Facebook" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></a>
                <a href="#" aria-label="LinkedIn" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-linkedin-in" aria-hidden="true"></i></a>
                <a href="#" aria-label="Instagram" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>
            </div>
        </footer>
    </div>
@endsection
