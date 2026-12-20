@extends('template-teacher')
@section('content-teacher')
	<main class="groups_page">
		<header class="top_dashboard_teacher groups_top_dashboard">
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
		@php
			$totalEvaluations = $evaluations->count();
			$firstStudent = $students->first();
			$fmt = fn ($value) => $value === null ? '—' : rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
			$initials = fn ($student) => mb_strtoupper(mb_substr($student->PrenomEtud, 0, 1).mb_substr($student->NomEtud, 0, 1));
		@endphp
		<header class="groups_page_header">
			<div>
				<p class="groups_overline"></p>
				<h1>Mes groupes</h1>
				<p>Suivi des apprenants de vos groupes</p>
			</div>
			<div class="groups_header_count">
				<strong>{{ $students->count() }}</strong>
				<span>apprenants</span>
			</div>
		</header>
		@if (! $activeGroup)
			<p style="padding:2rem;text-align:center;color:#64748b;">Aucun groupe pour la session en cours.</p>
		@else
		<section class="groups_workspace" aria-label="Groupe {{ $activeGroup->NomGroupe }}">
			<div class="students_panel">
				<div class="students_panel_header">
					<div>
						<h2>Groupe {{ $activeGroup->NomGroupe }}@if ($activeGroup->estTermine()) <span class="group_status_badge">Terminé</span>@endif</h2>
						<p>Élèves du groupe <span class="groups_count_badge">{{ $students->count() }} inscrits</span>{{ $activeGroup->formation ? ' · '.$activeGroup->formation->NomForm : '' }}{{ $activeGroup->periodeLibelle() ? ' · '.$activeGroup->periodeLibelle() : '' }}</p>
					</div>
					<div class="group_finish_actions">
						@if ($activeGroup->estTermine())
							<span class="group_finish_note">Groupe terminé le {{ $activeGroup->TermineLe->format('d/m/Y') }}</span>
						@elseif ($activeGroup->pivot->TermineLe)
							<span class="group_finish_note">Terminé par vous · en attente des autres formateurs ({{ $progression['termines'] }}/{{ $progression['total'] }})</span>
							<form method="POST" action="{{ route('Professeur.groupes.annuler-fin', ['group' => $activeGroup->IdGroupe]) }}">
								@csrf
								@method('DELETE')
								<button type="submit" class="secondary_button">Annuler ma clôture</button>
							</form>
						@else
							<form method="POST" action="{{ route('Professeur.groupes.terminer', ['group' => $activeGroup->IdGroupe]) }}"
								onsubmit="return confirm(@js("Terminer le groupe {$activeGroup->NomGroupe} ? Quand tous les formateurs du groupe auront terminé, vous ne pourrez plus créer de cours ni d'évaluations, ni noter. Cette action ne pourra pas être annulée une fois le groupe devenu inactif."));">
								@csrf
								<button type="submit" class="primary_button"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i> Terminer le groupe</button>
							</form>
						@endif
					</div>
				</div>
				<div class="students_toolbar">
					<label class="student_search">
						<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
						<span class="visually_hidden">Rechercher un apprenant</span>
						<input type="search" id="studentSearch" placeholder="Rechercher un apprenant…">
					</label>
				</div>
				<div class="students_grid">
					@forelse ($students as $student)
						<button class="student_card {{ $loop->first ? 'student_card-selected' : '' }}" type="button"
							data-student-name="{{ $student->PrenomEtud }} {{ $student->NomEtud }}"
							data-student-id="{{ $student->MatEtud }}"
							data-student-initials="{{ $initials($student) }}"
							data-student-average="{{ $fmt($student->moyenne) }}"
							data-student-homework="{{ $student->devoirs_rendus }}"
							aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
							<div class="student_card_identity">
								<span class="student_initials initials-blue" aria-hidden="true">{{ $initials($student) }}</span>
								<div>
									<h3>{{ $student->PrenomEtud }} {{ $student->NomEtud }}</h3>
								</div>
							</div>
							<div class="student_metrics">
								<div><span>Moyenne</span><strong>{{ $fmt($student->moyenne) }}</strong></div>
								<div><span>Devoirs</span><strong>{{ $student->devoirs_rendus }}/{{ $totalEvaluations }}</strong></div>
							</div>
						</button>
					@empty
						<p style="padding:1.5rem;color:#64748b;">Aucun apprenant n’est inscrit dans ce groupe.</p>
					@endforelse
				</div>
			</div>

			<aside class="student_detail_panel" aria-labelledby="student-detail-title">
				<header class="student_detail_header">
					<span class="student_initials student_detail_avatar initials-blue" id="detailInitials" aria-hidden="true">{{ $firstStudent ? $initials($firstStudent) : '' }}</span>
					<div>
						<h2 id="student-detail-title">{{ $firstStudent ? $firstStudent->PrenomEtud.' '.$firstStudent->NomEtud : 'Aucun apprenant' }}</h2>
						<span>Groupe {{ $activeGroup->NomGroupe }}</span>
					</div>
				</header>

				<div class="student_detail_metrics">
					<article>
						<span>Moyenne générale</span>
						<strong class="student_detail_average"><span id="detailAverage">{{ $fmt($firstStudent?->moyenne) }}</span></strong>
						<p>Moyenne du groupe : {{ $fmt($groupAverage) }}</p>
					</article>
					<article>
						<span>Devoirs rendus</span>
						<strong class="student_detail_homework"><span id="detailHomework">{{ $firstStudent?->devoirs_rendus ?? 0 }}</span><small>/{{ $totalEvaluations }}</small></strong>
						<p>Travaux demandés à ce groupe</p>
					</article>
				</div>

				<section class="student_evaluations" aria-labelledby="student-evaluations-title">
					<div class="student_detail_section-heading">
						<h3 id="student-evaluations-title">Évaluations du groupe</h3>
					</div>
					<ul>
						@forelse ($evaluations->take(6) as $evaluation)
							<li>
								<span class="evaluation_marker marker-navy" aria-hidden="true"></span>
								<div><strong>{{ $evaluation->TitreEval }}</strong><small>{{ ucfirst($evaluation->TypeEval) }} · {{ $evaluation->created_at?->translatedFormat('j M Y') }}</small></div>
															</li>
						@empty
							<li><div><small>Aucune évaluation.</small></div></li>
						@endforelse
					</ul>
				</section>
			</aside>
		</section>
		@endif
		<footer class="teacher_footer">
			<p>&copy; {{ date('Y') }} <a href="{{ route('Professeur.tableau-de-bord') }}">Groupe Komptech Cimat</a>. Tous droits réservés.</p>
			<div class="footer_socials">
				<a href="#" aria-label="Facebook" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></a>
				<a href="#" aria-label="LinkedIn" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-linkedin-in" aria-hidden="true"></i></a>
				<a href="#" aria-label="Instagram" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>
			</div>
		</footer>
	</main>

	<script>
		const studentCards = document.querySelectorAll('.student_card');
		studentCards.forEach((card) => {
			card.addEventListener('click', () => {
				studentCards.forEach((studentCard) => {
					studentCard.classList.remove('student_card-selected');
					studentCard.setAttribute('aria-pressed', 'false');
				});

				card.classList.add('student_card-selected');
				card.setAttribute('aria-pressed', 'true');

				document.getElementById('student-detail-title').textContent = card.dataset.studentName;
				document.getElementById('detailInitials').textContent = card.dataset.studentInitials;
				document.getElementById('detailAverage').textContent = card.dataset.studentAverage;
				document.getElementById('detailHomework').textContent = card.dataset.studentHomework;
			});
		});

		document.getElementById('studentSearch')?.addEventListener('input', (event) => {
			const term = event.target.value.toLowerCase().trim();
			studentCards.forEach((card) => {
				card.style.display = card.dataset.studentName.toLowerCase().includes(term) ? '' : 'none';
			});
		});
	</script>
@endsection
