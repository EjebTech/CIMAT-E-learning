@extends('template-admin')
@section('title', 'Gestion des étudiants')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_student_id');
    @endphp

    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Gestion des étudiants</h1>
            <p>Consultez et gérez les comptes étudiants du CIMAT.</p>
        </div>
        <div class="admin_page_actions">
            <button class="btn_admin_primary" type="button" data-modal-open="createStudentModal">
                <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Inscrire un étudiant
            </button>
        </div>
    </div>

    <section class="admin_stats_grid" aria-label="Statistiques des étudiants">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-user-graduate"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_etudiants }}</span>
                <span class="admin_stat_lbl">Total étudiants</span>
            </div>
        </div>
    </section>

    <div class="admin_filter_bar">
        <div class="admin_filter_search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" placeholder="Rechercher par nom ou e-mail..." data-admin-search=".student_row">
        </div>
    </div>

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-users"></i> Répertoire des étudiants</h2>
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Téléphone</th>
                        <th>Groupe</th>
                        <th>Date d'inscription</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($etudiants as $etudiant)
                        <tr class="student_row">
                            <td>
                                <div class="table_user_cell">
                                    <span class="table_avatar" style="background:#ffedd5;color:#ea580c;">
                                        {{ mb_strtoupper(mb_substr($etudiant->PrenomEtud, 0, 1) . mb_substr($etudiant->NomEtud, 0, 1)) }}
                                    </span>
                                    <div>
                                        <strong>{{ $etudiant->PrenomEtud }} {{ $etudiant->NomEtud }}</strong>
                                        <small>{{ $etudiant->EmailEtud }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $etudiant->TelEtud ?? '—' }}</td>
                            <td>{{ $etudiant->groupes->pluck('NomGroupe')->join(', ') ?: '—' }}</td>
                            <td>{{ $etudiant->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <div class="table_actions">
                                    <button
                                        type="button"
                                        class="action_icon_btn btn_edit_student"
                                        data-modal-open="editStudentModal"
                                        data-id="{{ $etudiant->MatEtud }}"
                                        data-last-name="{{ $etudiant->NomEtud }}"
                                        data-first-name="{{ $etudiant->PrenomEtud }}"
                                        data-email="{{ $etudiant->EmailEtud }}"
                                        data-phone="{{ $etudiant->TelEtud }}"
                                        data-group="{{ $etudiant->groupes->first()?->IdGroupe }}"
                                        title="Modifier">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('Administrateur.supprimer-etudiant', $etudiant) }}" method="POST"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer cet étudiant ?');">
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
                            <td colspan="5" style="padding:2rem;text-align:center;color:#64748b;">
                                Aucun étudiant n'a encore été enregistré.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-center">{{ $etudiants->links() }}</div>
    </div>

    <div class="admin_modal" id="createStudentModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-user-graduate"></i>
                    <div>
                        <h2>Inscrire un étudiant</h2>
                        <p>Créez un nouveau compte étudiant.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createStudentModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Administrateur.creer-etudiant') }}">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group">
                            <label for="student_first_name">Prénom</label>
                            <input type="text" id="student_first_name" name="PrenomEtud"
                                value="{{ old('PrenomEtud') }}" required>
                            @error('PrenomEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="student_last_name">Nom</label>
                            <input type="text" id="student_last_name" name="NomEtud"
                                value="{{ old('NomEtud') }}" required>
                            @error('NomEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="student_email">Adresse e-mail</label>
                            <input type="email" id="student_email" name="EmailEtud"
                                value="{{ old('EmailEtud') }}" required>
                            @error('EmailEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="student_phone">Téléphone (facultatif)</label>
                            <input type="tel" id="student_phone" name="TelEtud" value="{{ old('TelEtud') }}">
                            @error('TelEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="student_group">Groupe</label>
                            <select id="student_group" name="IdGroupe" required>
                                <option value="">-- Choisir un groupe --</option>
                                @foreach ($groupes as $groupe)
                                    <option value="{{ $groupe->IdGroupe }}" @selected(old('IdGroupe') == $groupe->IdGroupe)>{{ $groupe->NomGroupe }}</option>
                                @endforeach
                            </select>
                            @error('IdGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="student_password">Mot de passe</label>
                            <input type="password" id="student_password" name="MdpEtud" required autocomplete="new-password">
                            @error('MdpEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createStudentModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Enregistrer l'étudiant</button>
                </footer>
            </form>
        </div>
    </div>

    <div class="admin_modal" id="editStudentModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <div>
                        <h2>Modifier l'étudiant</h2>
                        <p>Laissez le mot de passe vide pour le conserver.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editStudentModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editStudentForm" action="">
                @csrf
                <input type="hidden" name="editing_student_id" id="edit_student_id">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group">
                            <label for="edit_student_first_name">Prénom</label>
                            <input type="text" id="edit_student_first_name" name="PrenomEtud" required>
                            @error('PrenomEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_student_last_name">Nom</label>
                            <input type="text" id="edit_student_last_name" name="NomEtud" required>
                            @error('NomEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_student_email">Adresse e-mail</label>
                            <input type="email" id="edit_student_email" name="EmailEtud" required>
                            @error('EmailEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_student_phone">Téléphone (facultatif)</label>
                            <input type="tel" id="edit_student_phone" name="TelEtud">
                            @error('TelEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_student_group">Groupe</label>
                            <select id="edit_student_group" name="IdGroupe" required>
                                <option value="">-- Choisir un groupe --</option>
                                @foreach ($groupes as $groupe)
                                    <option value="{{ $groupe->IdGroupe }}">{{ $groupe->NomGroupe }}</option>
                                @endforeach
                            </select>
                            @error('IdGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_student_password">Nouveau mot de passe (facultatif)</label>
                            <input type="password" id="edit_student_password" name="MdpEtud" autocomplete="new-password">
                            @error('MdpEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="editStudentModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Enregistrer les modifications</button>
                </footer>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('.btn_edit_student').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('editStudentForm');
                form.action = `/Admin/Update-student/${button.dataset.id}`;
                form.querySelector('#edit_student_id').value = button.dataset.id ?? '';
                form.querySelector('#edit_student_first_name').value = button.dataset.firstName ?? '';
                form.querySelector('#edit_student_last_name').value = button.dataset.lastName ?? '';
                form.querySelector('#edit_student_email').value = button.dataset.email ?? '';
                form.querySelector('#edit_student_phone').value = button.dataset.phone ?? '';
                form.querySelector('#edit_student_group').value = button.dataset.group ?? '';
                form.querySelector('#edit_student_password').value = '';
            });
        });
        @if ($errors->any())
            @if ($editFailed)
                const editStudentForm = document.getElementById('editStudentForm');
                editStudentForm.action = `/Admin/Update-student/${@json(old('editing_student_id'))}`;
                editStudentForm.querySelector('#edit_student_id').value = @json(old('editing_student_id'));
                editStudentForm.querySelector('#edit_student_first_name').value = @json(old('PrenomEtud', ''));
                editStudentForm.querySelector('#edit_student_last_name').value = @json(old('NomEtud', ''));
                editStudentForm.querySelector('#edit_student_email').value = @json(old('EmailEtud', ''));
                editStudentForm.querySelector('#edit_student_phone').value = @json(old('TelEtud', ''));
                editStudentForm.querySelector('#edit_student_group').value = @json(old('IdGroupe', ''));
                document.getElementById('editStudentModal')?.removeAttribute('hidden');
            @else
                document.getElementById('createStudentModal')?.removeAttribute('hidden');
            @endif
        @endif
    </script>
@endsection
