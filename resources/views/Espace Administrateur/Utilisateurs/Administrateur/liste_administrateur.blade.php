@extends('template-admin')
@section('title', 'Gestion des Administrateurs')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_admin_id');
    @endphp
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Équipe d'Administration &amp; Gestion</h1>
            <p>Gérez les droits d'accès, les niveaux de privilèges et les comptes administrateurs de la plateforme.</p>
        </div>
        <div class="admin_page_actions">
            <button class="btn_admin_primary" type="button" data-modal-open="createAdminModal">
                <i class="fa-solid fa-user-shield" aria-hidden="true"></i> Ajouter un administrateur
            </button>
        </div>
    </div>

    <!-- Statistiques des administrateurs -->
    <section class="admin_stats_grid">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_purple"><i class="fa-solid fa-user-shield"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{$total_admin}}</span>
                <span class="admin_stat_lbl">Total comptes admin</span>
            </div>
        </div>
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-crown"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{$total_super_admin}}</span>
                <span class="admin_stat_lbl">Super Administrateur</span>
            </div>
        </div>

    </section>

    @if ($errors->any() && ! $editFailed)
        <div class="admin_card" style="padding:14px 20px;color:red;">
            @foreach ($errors->all() as $message)
                <p style="margin:0;">{{ $message }}</p>
            @endforeach
        </div>
    @endif

    <div class="admin_filter_bar">
        @include('Espace Administrateur.partials.list-search', ['route' => 'Administrateur.liste-administrateurs', 'placeholder' => 'Rechercher un administrateur...'])
    </div>

    <!-- Tableau des administrateurs -->
    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-shield-halved"></i> Comptes avec accès d'administration</h2>
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Administrateur</th>
                        <th>E-mail</th>
                        <th>Rôle &amp; Privilèges</th>
                        <th>Dernière connexion</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($Administrators as $Administrator)
                        <tr>
                            <td>
                                <div class="table_user_cell">
                                    <span class="table_avatar" style="background: linear-gradient(135deg, #0f4c81, #062642); color: #fff;">{{ mb_strtoupper(mb_substr($Administrator->PrenomAdmin, 0, 1).mb_substr($Administrator->NomAdmin, 0, 1)) }}</span>
                                    <div>
                                        <strong>{{$Administrator->PrenomAdmin}} {{$Administrator->NomAdmin}}</strong>

                                    </div>
                                </div>
                            </td>
                            <td>{{$Administrator->EmailAdmin}}</td>
                            <td>
                                @if ($Administrator->RoleAdmin=='super_admin')
                                    <span class="badge_status badge_accent"><i class="fa-solid fa-crown"></i> Super Administrateur</span>
                                @else
                                    <span style="background-color: rgba(15, 76, 129, 0.12);
                                    color: #0f4c81;" class="badge_status badge_admin"><i class="fa-solid fa-user-shield"></i> Administrateur</span>
                                @endif
                            </td>
                            <td>{{ $Administrator->DerniereConnexion ? $Administrator->DerniereConnexion->format('d/m/Y à H:i') : 'jamais connecté' }}</td>

                            <td>
                                <div class="table_actions">
                                    <button class="action_icon_btn" title="Modifier mot de passe"><i class="fa-solid fa-lock"></i></button>
                                    <button
                                        data-id="{{ $Administrator->MatAdmin}}"
                                        data-action="{{ route('Administrateur.modifier-administrateur', $Administrator->MatAdmin) }}"
                                        data-prenom="{{ $Administrator->PrenomAdmin}}"
                                        data-nom="{{ $Administrator->NomAdmin}}"
                                        data-email="{{ $Administrator->EmailAdmin}}"

                                        data-role="{{ $Administrator->RoleAdmin }}"
                                        data-telephone="{{ $Administrator->TelAdmin}}"

                                        class="action_icon_btn btn_edit_admin"
                                        title="Modifier">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </button>

                                    {{-- Bouton Supprimer --}}
                                    <form action="{{ route('Administrateur.supprimer-administrateur', $Administrator->MatAdmin) }}"
                                        method="POST" style="display:inline;"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer cet administrateur ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action_icon_btn btn_delete" title="Supprimer">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty

                        <tr><td colspan="5">{{ $search !== '' ? "Aucun résultat pour « {$search} »" : 'Aucun Administrateur enregistré pour le moment' }}</td></tr>
                    @endforelse


                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-center">{{ $Administrators->links() }}</div>
    </div>

    <!-- Modale : Ajouter un administrateur -->
    <div class="admin_modal" id="createAdminModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-user-shield"></i>
                    <div>
                        <h2>Ajouter un nouvel administrateur</h2>
                        <p>Déléguez des accès de gestion administrative ou pédagogique.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createAdminModal" aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{route('Administrateur.creer-administrateur')}}">
                @csrf

                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group">
                            <label for="adm_last_name">Nom</label>
                            <input type="text" id="adm_last_name" name="NomAdmin" placeholder="Ex: Konan" required>
                        </div>
                        <div class="admin_form_group">
                            <label for="adm_first_name">Prénom</label>
                            <input type="text" id="adm_first_name" name="PrenomAdmin" placeholder="Ex: Fatou" required>
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="adm_email">Adresse e-mail</label>
                            <input type="email" id="adm_email" name="EmailAdmin" placeholder="utilisateur@cimat-ci.net" required>
                        </div>
                        <div class="admin_form_group">
                            <label for="adm_role">Rôle</label>
                            <select id="adm_role" name="RoleAdmin" required>
                                <option value="">--- Choississez un rôle ---</option>
                                <option value="super_admin">Super Administrateur</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                        <div class="admin_form_group">
                            <label for="adm_phone">Téléphone</label>
                            <input type="tel" id="adm_phone" name="TelAdmin" placeholder="+225 XX XX XX XX XX">
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="adm_password">Mot de passe</label>
                            <input type="password" id="adm_password" name="MdpAdmin" placeholder="••••••••••••" minlength="8" required>
                            <small style="color:#94a3b8;">8 caractères minimum</small>
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createAdminModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary"><i class="fa-solid fa-shield-halved"></i> Créer l'accès administrateur</button>
                </footer>
            </form>
        </div>
    </div>
    {{-- ===== Modale : Modifier un administrateur ===== --}}
    <div class="admin_modal" id="editAdminModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-user-shield"></i>
                    <div>
                        <h2>Modifier un administrateur</h2>
                        <p>Mettre à jour les informations et les droits d'accès.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editAdminModal" aria-label="Fermer">&times;</button>
            </header>
            {{-- L'action est vide par défaut; le JS la remplace dynamiquement --}}
            <form method="POST" id="editAdminForm" action="">
                @csrf
                @method('PUT')
                {{-- Champ mémo-id pour reconstruire l'action en cas d'erreur de validation --}}
                <input type="hidden" name="editing_admin_id" id="edit_admin_hidden_id"
                    value="{{ $editFailed ? old('editing_admin_id') : '' }}">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group">
                            <label for="edit_adm_last_name">Nom</label>
                            <input type="text" id="edit_adm_last_name" name="NomAdmin"
                                placeholder="Ex: Konan"
                                value="{{ $editFailed ? old('NomAdmin') : '' }}" required>
                            @error('NomAdmin')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_adm_first_name">Prénom</label>
                            <input type="text" id="edit_adm_first_name" name="PrenomAdmin"
                                placeholder="Ex: Fatou"
                                value="{{ $editFailed ? old('PrenomAdmin') : '' }}" required>
                            @error('PrenomAdmin')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_adm_email">Adresse e-mail</label>
                            <input type="email" id="edit_adm_email" name="EmailAdmin"
                                placeholder="utilisateur@cimat-ci.net"
                                value="{{ $editFailed ? old('EmailAdmin') : '' }}" required>
                            @error('EmailAdmin')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_adm_role">Rôle</label>
                            <select id="edit_adm_role" name="RoleAdmin" required>
                                <option value="">--- Choisissez un rôle ---</option>
                                <option value="super_admin" {{ $editFailed && old('RoleAdmin') === 'super_admin' ? 'selected' : '' }}>Super Administrateur</option>
                                <option value="admin" {{ $editFailed && old('RoleAdmin') === 'admin' ? 'selected' : '' }}>Administrateur</option>
                            </select>
                            @error('RoleAdmin')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_adm_phone">Téléphone</label>
                            <input type="tel" id="edit_adm_phone" name="TelAdmin"
                                placeholder="+225 XX XX XX XX XX"
                                value="{{ $editFailed ? old('TelAdmin') : '' }}">
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_adm_password">
                                Nouveau mot de passe
                                <small style="color:#94a3b8;">(laisser vide pour conserver l'actuel)</small>
                            </label>
                            <input type="password" id="edit_adm_password" name="MdpAdmin"
                                placeholder="••••••••••••" minlength="8">
                            <small style="color:#94a3b8;">8 caractères minimum</small>
                            @error('MdpAdmin')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_adm_current_password">
                                Mot de passe actuel
                                <small style="color:#94a3b8;">(obligatoire pour changer votre propre mot de passe)</small>
                            </label>
                            <input type="password" id="edit_adm_current_password" name="current_password" autocomplete="current-password">
                            @error('current_password')
                                <span style="color:red;font-size:.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="editAdminModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">
                        <i class="fa-solid fa-floppy-disk"></i> Enregistrer les modifications
                    </button>
                </footer>
            </form>
        </div>
    </div>

    {{-- Réouvrir la modale et reconstruire l'action si erreurs de validation --}}
    @if ($editFailed)
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                document.getElementById('editAdminForm').action =
                    '/Admin/Update-admin/{{ old("editing_admin_id") }}';
                window.openAdminModal('editAdminModal');
            });
        </script>
    @endif

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const editModal = document.getElementById('editAdminModal');
            const editForm  = document.getElementById('editAdminForm');

            const fFirst   = editForm.querySelector('#edit_adm_first_name');
            const fLast    = editForm.querySelector('#edit_adm_last_name');
            const fEmail   = editForm.querySelector('#edit_adm_email');
            const fRole    = editForm.querySelector('#edit_adm_role');
            const fPhone   = editForm.querySelector('#edit_adm_phone');
            const fHidden  = editForm.querySelector('#edit_admin_hidden_id');

            document.querySelectorAll('.btn_edit_admin').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    // Empêche admin-modal.js (délégué sur document) d'ouvrir la modale
                    // vide avant qu'on ait eu le temps de la remplir
                    e.stopPropagation();

                    // 1. Remplir les champs texte
                    fFirst.value  = this.dataset.prenom ?? '';
                    fLast.value   = this.dataset.nom    ?? '';
                    fEmail.value  = this.dataset.email  ?? '';
                    fPhone.value  = this.dataset.telephone ?? '';
                    fHidden.value = this.dataset.id     ?? '';

                    // 2. Sélectionner le bon rôle dans le <select>
                    const role = this.dataset.role ?? '';
                    Array.from(fRole.options).forEach(function (opt) {
                        opt.selected = (opt.value === role);
                    });

                    // 3. Mettre à jour l'action du formulaire (URL construite côté Blade)
                    editForm.action = this.dataset.action;

                    // 4. Ouvrir la modale via la fonction centralisée de admin-modal.js
                    window.openAdminModal('editAdminModal');
                });
            });
        });
    </script>
@endsection
