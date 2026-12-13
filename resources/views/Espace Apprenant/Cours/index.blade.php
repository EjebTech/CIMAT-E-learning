@extends('template-student')

@section('content')
    <div class="contenu_dashboard">

        <header class="top dashboard">
            <div class="title-section">
                <i class="fa-solid fa-graduation-cap"></i>
                <h3>Formations et cours</h3>
            </div>

            <div class="nav">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" placeholder="Rechercher un cours...">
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


        <main class="courses_container">
            <section class="section_header">
                <div class="section_header_text">
                    <h1>Catalogue Pédagogique</h1>
                    <p>Consultez les cours dispensés par les formateurs de votre groupe : supports PDF à consulter ou vidéos à visionner.</p>
                </div>
                <div class="badge_pnc">
                    <i class="fa-solid fa-plane-departure"></i> {{ $etudiant->groupesActuels->pluck('NomGroupe')->join(', ') ?: 'Aucun groupe' }}
                </div>
            </section>

            <div class="filter_toolbar">
                <div class="course_search_box">
                    <i class="fa-solid fa-magnifying-glass" style="color: var(--color-text-muted);"></i>
                    <input type="text" id="courseSearchInput" placeholder="Rechercher par titre de cours...">
                </div>

                <div class="filter_categories">
                    <button class="filter_btn active" data-filter="all">Tous les cours</button>
                    @foreach ($modules as $module)
                        <button class="filter_btn" data-filter="{{ $module->NomMod }}">{{ $module->NomMod }}</button>
                    @endforeach
                </div>
            </div>

            <div class="courses_grid" id="coursesGrid">
                @forelse ($courses as $course)
                    @php
                        $isVideo = $course->TypeCours === 'video';
                        $resourceUrl = $isVideo ? $course->UrlCours : Storage::disk('public')->url($course->FichierCours);
                    @endphp
                    <article class="course_card" data-category="{{ $course->module?->NomMod }}">
                        <div class="card_body">
                            <span class="category_tag">{{ $course->module?->NomMod }}</span>
                            <h3 class="course_title">{{ $course->TitreCours }}</h3>
                            <p class="course_description">{{ $course->DescCours }}</p>
                            <div class="course_info">
                                <span><i class="fa-regular fa-user"></i> {{ $course->professeur?->nom_complet }}</span>
                                <span><i class="fa-regular fa-calendar"></i> {{ $course->created_at?->format('d/m/Y') }}</span>
                            </div>
                            <div class="card_actions">
                                <a class="btn_action {{ $isVideo ? 'btn_video' : 'btn_pdf' }}" href="{{ $resourceUrl }}" target="_blank" rel="noopener">
                                    @if ($isVideo)
                                        <i class="fa-solid fa-circle-play"></i> Voir la vidéo
                                    @else
                                        <i class="fa-regular fa-file-pdf"></i> Consulter le PDF
                                    @endif
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <p style="padding: 24px; color: var(--color-text-muted);">Aucun cours n'est encore disponible pour votre groupe.</p>
                @endforelse
            </div>
        </main>
    </div>


    <!-- FENÊTRE MODALE DE VISIONNAGE VIDÉO -->
    <div class="modal_video_overlay" id="videoModal">
        <div class="modal_content">
            <div class="modal_header">
                <h3 id="modalCourseTitle"><i class="fa-solid fa-circle-play" style="color: var(--color-accent);"></i> Titre du cours</h3>
                <button class="close_modal_btn" onclick="closeVideoModal()" title="Fermer la vidéo">&times;</button>
            </div>
            <div class="video_wrapper">
                <iframe id="modalVideoFrame" src="" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            </div>
            <div class="modal_footer">
                <span><i class="fa-solid fa-graduation-cap"></i> Espace Pédagogique CIMAT</span>
                <span>Instructeur qualifié PNC</span>
            </div>
        </div>
    </div>
    <script>
        const filterBtn = document.querySelectorAll('.filter_btn');
        const courses = document.querySelectorAll('.course_card');
        const searchInput = document.getElementById("courseSearchInput");

        // 1. Gestion des filtres par catégorie
        filterBtn.forEach(btn => {
            btn.addEventListener('click', () => {
                // Retirer la classe active de tous les boutons
                filterBtn.forEach(b => b.classList.remove('active'));
                // Ajouter la classe active sur le bouton cliqué
                btn.classList.add('active');

                const filter = btn.getAttribute('data-filter');

                // Afficher ou masquer les cartes selon la catégorie
                courses.forEach(card => {
                    const category = card.getAttribute('data-category');
                    if (filter === 'all' || filter === category) {
                        card.style.display = 'flex';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        // 2. Gestion de la barre de recherche en temps réel (insensible à la casse)
        searchInput.addEventListener('input', () => {
            const searchValue = searchInput.value.toLowerCase().trim();

            courses.forEach(card => {
                const titleElement = card.querySelector('.course_title');
                const titleText = titleElement.textContent.toLowerCase();

                if (titleText.includes(searchValue) || searchValue === '') {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>
@endsection
