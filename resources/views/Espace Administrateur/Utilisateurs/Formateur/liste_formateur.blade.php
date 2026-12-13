@extends('template-admin')
@section('title', 'Gestion des professeurs')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_teacher_id');
    @endphp

    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Corps enseignant</h1>
            <p>Gérez les comptes des professeurs du CIMAT.</p>
        </div>
        <div class="admin_page_actions">
            <button class="btn_admin_primary" type="button" data-modal-open="createTeacherModal">
                <i class="fa-solid fa-person-chalkboard" aria-hidden="true"></i> Ajouter un professeur
            </button>
        </div>
    </div>

    <section class="admin_stats_grid" aria-label="Statistiques des professeurs">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_orange"><i class="fa-solid fa-chalkboard-user"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_professeurs }}</span>
                <span class="admin_stat_lbl">Total professeurs</span>
            </div>
        </div>
    </section>

    <div class="admin_filter_bar">
        <div class="admin_filter_search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" placeholder="Rechercher un professeur..." data-admin-search=".teacher_row">
        </div>
    </div>

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-person-chalkboard"></i> Liste des professeurs</h2>
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Professeur</th>
                        <th>Téléphone</th>
                        <th>Spécialité</th>
                        <th>Groupe(s)</th>
                        <th>Date d'ajout</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($professeurs as $professeur)
                        <tr class="teacher_row">
                            <td>
                                <div class="table_user_cell">
                                    <span class="table_avatar" style="background:#e0f2fe;color:#0284c7;">
                                        {{ mb_strtoupper(mb_substr($professeur->PrenomProf, 0, 1) . mb_substr($professeur->NomProf, 0, 1)) }}
                                    </span>
                                    <div>
                                        <strong>{{ $professeur->PrenomProf }} {{ $professeur->NomProf }}</strong>
                                        <small>{{ $professeur->EmailProf }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $professeur->TelProf ?? '—' }}</td>
                            <td>{{ $professeur->specialite?->NomMod ?? '—' }}</td>
                            <td>{{ $professeur->groupes->pluck('NomGroupe')->join(', ') ?: '—' }}</td>
                            <td>{{ $professeur->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <div class="table_actions">
                                    <button
                                        type="button"
                                        class="action_icon_btn btn_edit_teacher"
                                        data-modal-open="editTeacherModal"
                                        data-id="{{ $professeur->MatProf }}"
                                        data-last-name="{{ $professeur->NomProf }}"
                                        data-first-name="{{ $professeur->PrenomProf }}"
                                        data-email="{{ $professeur->EmailProf }}"
                                        data-phone="{{ $professeur->TelProf }}"
                                        data-specialty="{{ $professeur->IdMod }}"
                                        data-groups="{{ $professeur->groupes->pluck('IdGroupe')->join(',') }}"
                                        title="Modifier">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('Administrateur.supprimer-professeur', $professeur) }}" method="POST"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer ce professeur ?');">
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
                        <tr>
                            <td colspan="6" style="text-align:center;padding:2rem;color:#64748b;">
                                Aucun professeur n'a encore été enregistré.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-center">{{ $professeurs->links() }}</div>
    </div>

    <div class="admin_modal" id="createTeacherModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-person-chalkboard"></i>
                    <div>
                        <h2>Ajouter un professeur</h2>
                        <p>Créez un compte de professeur.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createTeacherModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Administrateur.creer-professeur') }}">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group">
                            <label for="teacher_first_name">Prénom</label>
                            <input type="text" id="teacher_first_name" name="PrenomProf"
                                value="{{ old('PrenomProf') }}" required>
                            @error('PrenomProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="teacher_last_name">Nom</label>
                            <input type="text" id="teacher_last_name" name="NomProf"
                                value="{{ old('NomProf') }}" required>
                            @error('NomProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="teacher_email">Adresse e-mail</label>
                            <input type="email" id="teacher_email" name="EmailProf"
                                value="{{ old('EmailProf') }}" required>
                            @error('EmailProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="teacher_phone">Téléphone</label>
                            <input type="tel" id="teacher_phone" name="TelProf" value="{{ old('TelProf') }}">
                            @error('TelProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="teacher_password">Mot de passe</label>
                            <input type="password" id="teacher_password" name="MdpProf" required autocomplete="new-password">
                            @error('MdpProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="create_specialty">Spécialité</label>
                            <select id="create_specialty" name="IdMod" required>
                                <option value="">-- Choisir un module --</option>
                                @foreach ($modules as $module)
                                    <option value="{{ $module->IdMod }}" @selected(old('IdMod') == $module->IdMod)>{{ $module->NomMod }}</option>
                                @endforeach
                            </select>
                            @error('IdMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label>Groupe(s) à gérer <small>(facultatif)</small></label>
                            <div class="create_groups" style="display:flex;flex-wrap:wrap;gap:.4rem 1.2rem;">
                                @foreach ($groupes as $groupe)
                                    <label style="display:flex;align-items:center;gap:.4rem;font-weight:normal;">
                                        <input type="checkbox" name="Groupes[]" value="{{ $groupe->IdGroupe }}"@checked(in_array($groupe->IdGroupe, (array) old('Groupes', [])))>
                                        {{ $groupe->NomGroupe }}
                                    </label>
                                @endforeach
                            </div>
                            @error('Groupes')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createTeacherModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Créer le compte</button>
                </footer>
            </form>
        </div>
    </div>

    <div class="admin_modal" id="editTeacherModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <div>
                        <h2>Modifier le professeur</h2>
                        <p>Laissez le mot de passe vide pour le conserver.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editTeacherModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editTeacherForm" action="">
                @csrf
                <input type="hidden" name="editing_teacher_id" id="edit_teacher_id">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group">
                            <label for="edit_teacher_first_name">Prénom</label>
                            <input type="text" id="edit_teacher_first_name" name="PrenomProf" required>
                            @error('PrenomProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_teacher_last_name">Nom</label>
                            <input type="text" id="edit_teacher_last_name" name="NomProf" required>
                            @error('NomProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_teacher_email">Adresse e-mail</label>
                            <input type="email" id="edit_teacher_email" name="EmailProf" required>
                            @error('EmailProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_teacher_phone">Téléphone</label>
                            <input type="tel" id="edit_teacher_phone" name="TelProf">
                            @error('TelProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_specialty">Spécialité</label>
                            <select id="edit_specialty" name="IdMod" required>
                                <option value="">-- Choisir un module --</option>
                                @foreach ($modules as $module)
                                    <option value="{{ $module->IdMod }}">{{ $module->NomMod }}</option>
                                @endforeach
                            </select>
                            @error('IdMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label>Groupe(s) à gérer <small>(facultatif)</small></label>
                            <div class="edit_groups" style="display:flex;flex-wrap:wrap;gap:.4rem 1.2rem;">
                                @foreach ($groupes as $groupe)
                                    <label style="display:flex;align-items:center;gap:.4rem;font-weight:normal;">
                                        <input type="checkbox" name="Groupes[]" value="{{ $groupe->IdGroupe }}">
                                        {{ $groupe->NomGroupe }}
                                    </label>
                                @endforeach
                            </div>
                            @error('Groupes')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_teacher_password">Nouveau mot de passe (facultatif)</label>
                            <input type="password" id="edit_teacher_password" name="MdpProf" autocomplete="new-password">
                            @error('MdpProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="editTeacherModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Enregistrer les modifications</button>
                </footer>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('.btn_edit_teacher').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('editTeacherForm');
                form.action = `/Admin/Update-teacher/${button.dataset.id}`;
                form.querySelector('#edit_teacher_id').value = button.dataset.id ?? '';
                form.querySelector('#edit_teacher_first_name').value = button.dataset.firstName ?? '';
                form.querySelector('#edit_teacher_last_name').value = button.dataset.lastName ?? '';
                form.querySelector('#edit_teacher_email').value = button.dataset.email ?? '';
                form.querySelector('#edit_teacher_phone').value = button.dataset.phone ?? '';
                form.querySelector('#edit_teacher_specialty').value = button.dataset.specialty ?? '';
                const selectedGroups = (button.dataset.groups ?? '').split(',');
                form.querySelectorAll('.edit_groups input[type=checkbox]').forEach((box) => {
                    box.checked = selectedGroups.includes(box.value);
                });
                form.querySelector('#edit_teacher_password').value = '';
            });
        });
        @if ($errors->any())
            @if ($editFailed)
                const editTeacherForm = document.getElementById('editTeacherForm');
                editTeacherForm.action = `/Admin/Update-teacher/${@json(old('editing_teacher_id'))}`;
                editTeacherForm.querySelector('#edit_teacher_id').value = @json(old('editing_teacher_id'));
                editTeacherForm.querySelector('#edit_teacher_first_name').value = @json(old('PrenomProf', ''));
                editTeacherForm.querySelector('#edit_teacher_last_name').value = @json(old('NomProf', ''));
                editTeacherForm.querySelector('#edit_teacher_email').value = @json(old('EmailProf', ''));
                editTeacherForm.querySelector('#edit_teacher_phone').value = @json(old('TelProf', ''));
                editTeacherForm.querySelector('#edit_teacher_specialty').value = @json(old('IdMod', ''));
                const failedGroups = @json(array_map('strval', (array) old('Groupes', [])));
                editTeacherForm.querySelectorAll('.edit_groups input[type=checkbox]').forEach((box) => {
                    box.checked = failedGroups.includes(box.value);
                });
                document.getElementById('editTeacherModal')?.removeAttribute('hidden');
            @else
                document.getElementById('createTeacherModal')?.removeAttribute('hidden');
            @endif
        @endif
    </script>
@endsection
