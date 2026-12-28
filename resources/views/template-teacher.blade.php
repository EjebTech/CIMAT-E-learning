<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Espace Étudiant - CIMAT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('Elements/style_formateur.css') }}">
    <link rel="stylesheet" href="{{ asset('Elements/responsive.css') }}">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <div class="container teacher" id="TeacherContainer">
        <nav class="menu_section" id="menuSection">
            <div class="top">
                <div class="brand_block">
                    <div class="logo_presentation">
                        <img src="{{ asset('Elements/images/logo.png') }}" alt="Logo CIMAT">
                    </div>
                    <p class="space_title">Espace formateur</p>
                </div>
                <button class="open_close" id="toggleBtn">
                    <i class="fa-solid fa-circle-chevron-left"></i>
                </button>
            </div>

            <div class="sidebar">

                <a href="{{route('Professeur.tableau-de-bord')}}" class="link {{request()->routeIs('Professeur.tableau-de-bord') ? 'active' : ''}}">
                    <span><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24px" width="24px" fill="currentColor"><path d="M13,9V3h8V9H13ZM3,13V3h8V13H3Zm10,8V11h8V21H13ZM3,21V15h8v6H3ZM5,11H9V5H5v6Zm10,8h4V13H15v6ZM15,7h4V5H15V7ZM5,19H9V17H5v2Zm4-8Zm6-4Zm0,6ZM9,17Z"/></svg></span>
                    <h3>Dashboard</h3>
                </a>
                <a href="{{route('Professeur.groupes')}}" class="link {{request()->routeIs('Professeur.groupes') ? 'active' : ''}}">
                    <span><i class="fa-solid fa-users"></i></span>
                    <h3>Mes groupes</h3>
                </a>
                <a href="{{route('Professeur.cours-et-ressources')}}" class="link {{request()->routeIs('Professeur.cours-et-ressources*', 'Professeur.formations') ? 'active' : ''}}">
                    <span><i class="fa-solid fa-folder-open"></i></span>
                    <h3>Cours et ressources</h3>
                </a>
                <a href="{{route('Professeur.evaluations')}}" class="link {{request()->routeIs('Professeur.evaluations*', 'Professeur.creer-correction') ? 'active' : ''}}">
                    <span><i class="fa-solid fa-book-open"></i></span>
                    <h3>Devoirs et evaluations</h3>
                </a>
                <a href="{{route('Professeur.rendus')}}" class="link {{request()->routeIs('Professeur.rendus') ? 'active' : ''}}">
                    <span><i class="fa-solid fa-pen-to-square"></i></span>
                    <h3>Travaux rendus</h3>
                </a>
                @if ($professeur->aTermineUnGroupe())
                    <a href="{{route('Professeur.bilan')}}" class="link {{request()->routeIs('Professeur.bilan') ? 'active' : ''}}">
                        <span><i class="fa-solid fa-chart-column"></i></span>
                        <h3>Bilan</h3>
                    </a>
                @endif
                <a href="{{route('Professeur.profil')}}" class="link {{request()->routeIs('Professeur.profil*') ? 'active' : ''}}">
                    <span><i class="fa-regular fa-circle-user"></i></span>
                    <h3>Profil</h3>
                </a>
                <a href="{{route('Professeur.visioconference')}}" class="link {{request()->routeIs('Professeur.visioconference') ? 'active' : ''}}">
                    <span><i class="fa-solid fa-tower-broadcast"></i></span>
                    <h3>Visioconférence</h3>
                </a>

                <div class="footer_sidebar">

                    <form method="POST" action="{{ route('Deconnexion') }}" class="logout_form">
                        @csrf
                        <button type="submit" class="link logout">
                            <span><i class="fa-solid fa-arrow-right-from-bracket"></i></span>
                            <h3>Déconnexion</h3>
                        </button>
                    </form>
                </div>
            </div>
        </nav>
        
        @yield('content-teacher')

    </div>

    <script src="{{ asset('Elements/js/navigation.js') }}"></script>
    <script src="{{ asset('Elements/js/file-size.js') }}"></script>
    <script src="{{ asset('Elements/js/courses.js') }}"></script>
    <script src="{{ asset('Elements/js/video-modal.js') }}"></script>
    <script src="{{ asset('Elements/js/homework.js') }}"></script>
    <script src="{{ asset('Elements/js/videoconference.js') }}"></script>
    <script src="{{ asset('Elements/js/profile-preview.js') }}"></script>
</body>
</html>
