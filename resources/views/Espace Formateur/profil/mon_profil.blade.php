@extends('template-teacher')

@section('content-teacher')
    <div class="teacher_profile_page">
        <!-- En-tête supérieur du tableau de bord -->
        <header class="top_dashboard_teacher">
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

        <!-- Contenu principal du profil -->
        <main class="student_profile_content">
            @include('Espace Formateur.partials.flash')
            <header class="student_profile_header">
                <div>
                    <h1>Mon profil</h1>
                    <p>Consultez et mettez à jour vos informations professionnelles et personnelles.</p>
                </div>
            </header>

            <form class="student_profile_form" method="POST" action="{{ route('Professeur.profil.modifier') }}">
                @csrf
                @method('PUT')

                <!-- Carte de l'avatar et identité -->
                <section class="student_profile_card student_profile_identity">
                    <div class="student_profile_avatar">
                        <img id="profilePhotoPreview" src="/Elements/images/OIP-2658464322.jpg" alt="Photo de profil formateur">
                    </div>
                    <div class="student_profile_identity_text">
                        <h2>Prof. {{ $professeur->nom_complet }}</h2>
                        <p>{{ $professeur->specialite?->NomMod ?? 'Formateur' }} · {{ $groupes->pluck('NomGroupe')->join(', ') ?: 'Aucun groupe' }}</p>
                        <label for="photo" class="student_profile_photo_button">
                            <i class="fa-solid fa-camera" aria-hidden="true"></i> Modifier la photo
                        </label>
                        <input class="student_profile_file_input" type="file" id="photo" name="photo" accept="image/*">
                    </div>
                </section>

                <!-- Carte des informations modifiables -->
                <section class="student_profile_card">
                    <div class="student_profile_card_header">
                        <h2><i class="fa-solid fa-user" aria-hidden="true"></i> Informations professionnelles</h2>
                        <p>Vos informations affichées sur la plateforme formateur.</p>
                    </div>

                    <div class="student_profile_fields">
                        <div class="student_profile_field">
                            <label for="last_name">Nom</label>
                            <input id="last_name" name="NomProf" type="text" value="{{ old('NomProf', $professeur->NomProf) }}" required>
                        </div>
                        <div class="student_profile_field">
                            <label for="first_name">Prénom</label>
                            <input id="first_name" name="PrenomProf" type="text" value="{{ old('PrenomProf', $professeur->PrenomProf) }}" required>
                        </div>
                        <div class="student_profile_field">
                            <label for="email">Adresse e-mail professionnelle</label>
                            <input id="email" name="EmailProf" type="email" value="{{ old('EmailProf', $professeur->EmailProf) }}" required>
                        </div>
                        <div class="student_profile_field">
                            <label for="phone">Téléphone</label>
                            <input id="phone" name="TelProf" type="tel" value="{{ old('TelProf', $professeur->TelProf) }}" placeholder="+225 XX XX XX XX XX">
                        </div>
                        <div class="student_profile_field">
                            <label for="current_password">Mot de passe actuel</label>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" placeholder="Requis pour changer le mot de passe">
                            @error('current_password')<small style="color:#b91c1c;">{{ $message }}</small>@enderror
                        </div>
                        <div class="student_profile_field">
                            <label for="password">Nouveau mot de passe</label>
                            <input id="password" name="MdpProf" type="password" minlength="8" autocomplete="new-password" placeholder="Laisser vide pour ne pas changer">
                            <small style="color:#94a3b8;">8 caractères minimum</small>
                        </div>
                        <div class="student_profile_field">
                            <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
                            <input id="password_confirmation" name="MdpProf_confirmation" type="password" minlength="8" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="student_profile_actions">
                        <button class="student_profile_reset" type="reset">Annuler</button>
                        <button class="student_profile_save" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Enregistrer</button>
                    </div>
                </section>
            </form>
        </main>

        <!-- Pied de page -->
        <footer class="teacher_footer">
            <p>&copy; {{ date('Y') }} <a href="#">Groupe Komptech Cimat</a>. Tous droits réservés.</p>
            <div class="footer_socials">
                <a href="#" aria-label="Facebook" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></a>
                <a href="#" aria-label="LinkedIn" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-linkedin-in" aria-hidden="true"></i></a>
                <a href="#" aria-label="Instagram" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>
            </div>
        </footer>
    </div>
@endsection
