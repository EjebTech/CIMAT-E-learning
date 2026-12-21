@extends('template-student')

@section('content')
    <div class="contenu_dashboard student_profile_page">
        <header class="top dashboard">
            <div class="title-section">
                <i class="fa-solid fa-circle-user"></i>
                <h3>Mon profil</h3>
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

        <main class="student_profile_content">
        <header class="student_profile_header">
            <div>

                <h1>Mon profil</h1>
                <p>Consultez et mettez à jour vos informations personnelles.</p>
            </div>
        </header>

        <form class="student_profile_form" method="POST" action="{{ route('Etudiant.profil.modifier') }}">
            @csrf
            @method('PUT')

            <section class="student_profile_card student_profile_identity">
                <div class="student_profile_avatar" style="display:flex;align-items:center;justify-content:center;background:var(--color-primary);color:#fff;font-size:2rem;font-weight:700;">
                    {{ mb_strtoupper(mb_substr($etudiant->prenom, 0, 1).mb_substr($etudiant->nom, 0, 1)) }}
                </div>
                <div class="student_profile_identity_text">
                    <h2>{{ $etudiant->prenom }} {{ $etudiant->nom }}</h2>
                    <p>Apprenant — {{ $etudiant->groupesActuels->pluck('NomGroupe')->join(', ') ?: 'Aucun groupe' }}</p>
                </div>
            </section>

            <section class="student_profile_card">
                <div class="student_profile_card_header">
                    <h2><i class="fa-solid fa-user"></i> Informations personnelles</h2>
                    <p>Vos informations utilisées sur la plateforme.</p>
                </div>

                @if ($errors->any())
                    <ul style="color:#b42318;margin:0 0 12px 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                <div class="student_profile_fields">
                    <div class="student_profile_field">
                        <label for="nom">Nom</label>
                        <input id="nom" name="nom" type="text" value="{{ old('nom', $etudiant->nom) }}" required>
                    </div>
                    <div class="student_profile_field">
                        <label for="prenom">Prénom</label>
                        <input id="prenom" name="prenom" type="text" value="{{ old('prenom', $etudiant->prenom) }}" required>
                    </div>
                    <div class="student_profile_field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $etudiant->email) }}" required>
                    </div>
                    <div class="student_profile_field">
                        <label for="tel">Téléphone</label>
                        <input id="tel" name="tel" type="tel" value="{{ old('tel', $etudiant->tel) }}" placeholder="+225 000000000">
                    </div>
                    <div class="student_profile_field">
                        <label for="current_password">Mot de passe actuel</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" placeholder="Requis pour changer le mot de passe">
                        @error('current_password')<small style="color:#b91c1c;">{{ $message }}</small>@enderror
                    </div>
                    <div class="student_profile_field">
                        <label for="password">Nouveau mot de passe</label>
                        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Laisser vide pour ne pas changer">
                        <small style="color:#94a3b8;">8 caractères minimum</small>
                    </div>
                    <div class="student_profile_field">
                        <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password">
                    </div>
                </div>

                <div class="student_profile_actions">
                    <button class="student_profile_reset" type="reset">Annuler</button>
                    <button class="student_profile_save" type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
                </div>
            </section>
        </form>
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
