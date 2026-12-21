@extends('template-admin')
@section('title', 'Gestion des étudiants')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_student_id');
        $months = [
            '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
            '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
            '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre',
        ];
        $years = \App\Models\Etudiant::anneesDeSession();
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
        <form method="GET" action="{{ route('Administrateur.liste-etudiants') }}" role="search" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <div class="admin_filter_search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ $search }}" placeholder="Rechercher par nom ou e-mail..." aria-label="Rechercher par nom ou e-mail...">
            </div>
            <select name="formation" aria-label="Formation">
                <option value="">Toutes les formations</option>
                @foreach ($formations as $formation)
                    <option value="{{ $formation->IdForm }}" @selected($formationFilter === $formation->IdForm)>{{ $formation->NomForm }}</option>
                @endforeach
            </select>
            <select name="session" aria-label="Session">
                <option value="">Toutes les sessions</option>
                <option value="sans-groupe" @selected($sessionFilter === 'sans-groupe')>Sans groupe</option>
                @foreach ($sessions as $value => $label)
                    <option value="{{ $value }}" @selected($sessionFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn_admin_secondary">Rechercher</button>
            @if ($search !== '' || $formationFilter !== null || $sessionFilter !== null)
                <a href="{{ route('Administrateur.liste-etudiants') }}">Réinitialiser</a>
                <span>{{ $etudiants->total() }} résultat(s)</span>
            @endif
        </form>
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
                        <th>Formation</th>
                        <th>Groupe / Session</th>
                        <th>Date d'inscription</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($etudiants as $etudiant)
                        @php
                            [$sessionYear, $sessionMonth] = array_pad(explode('-', (string) $etudiant->SessionInscription), 2, '');
                        @endphp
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
                            <td>{{ $etudiant->formation?->NomForm ?? '—' }}@if ($etudiant->groupesActuels->isEmpty() && ! $etudiant->estDansValidite())<div><small class="badge_status badge_warning">Délai d’inscription dépassé</small></div>@endif</td>
                            <td>
                                @forelse ($etudiant->groupesActuels as $groupe)
                                    <div>{{ $groupe->NomGroupe }}{{ $groupe->estTermine() ? ' (terminé)' : '' }}{{ $groupe->periodeLibelle() ? ' · '.mb_strtolower($groupe->periodeLibelle()) : '' }}</div>
                                @empty
                                    Aucun groupe
                                @endforelse
                            </td>
                            <td>{{ $etudiant->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <div class="table_actions">
                                    <a class="btn_admin_secondary" href="{{ route('Administrateur.parcours-etudiant', $etudiant) }}">
                                        <i class="fa-solid fa-route" aria-hidden="true"></i> Parcours
                                    </a>
                                    <button
                                        type="button"
                                        class="action_icon_btn btn_edit_student"
                                        data-modal-open="editStudentModal"
                                        data-id="{{ $etudiant->MatEtud }}"
                                        data-last-name="{{ $etudiant->NomEtud }}"
                                        data-first-name="{{ $etudiant->PrenomEtud }}"
                                        data-email="{{ $etudiant->EmailEtud }}"
                                        data-phone="{{ $etudiant->TelEtud }}"
                                        data-formation="{{ $etudiant->IdForm }}"
                                        data-session-month="{{ $sessionMonth }}"
                                        data-session-year="{{ $sessionYear }}"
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
                            <td colspan="6" style="padding:2rem;text-align:center;color:#64748b;">
@if ($search !== '')
                                    Aucun résultat pour « {{ $search }} »
                                @else
                                    Aucun étudiant n'a encore été enregistré.
                                @endif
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
                            <label for="student_last_name">Nom</label>
                            <input type="text" id="student_last_name" name="NomEtud"
                                value="{{ old('NomEtud') }}" required>
                            @error('NomEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="student_first_name">Prénom</label>
                            <input type="text" id="student_first_name" name="PrenomEtud"
                                value="{{ old('PrenomEtud') }}" required>
                            @error('PrenomEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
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
                            <label for="student_formation">Formation</label>
                            <select id="student_formation" name="IdForm" required>
                                <option value="">-- Choisir une formation --</option>
                                @foreach ($formations as $formation)
                                    <option value="{{ $formation->IdForm }}" @selected(old('IdForm') == $formation->IdForm)>{{ $formation->NomForm }}</option>
                                @endforeach
                            </select>
                            @error('IdForm')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="student_session_month">Mois</label>
                            <select id="student_session_month" name="SessionMois" required>
                                <option value="">-- Choisir un mois --</option>
                                @foreach ($months as $value => $label)
                                    <option value="{{ $value }}" @selected(old('SessionMois') == $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('SessionInscription')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="student_session_year">Année</label>
                            <select id="student_session_year" name="SessionAnnee" required>
                                <option value="">-- Choisir une année --</option>
                                @foreach ($years as $year)
                                    <option value="{{ $year }}" @selected(old('SessionAnnee') == $year)>{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="student_password">Mot de passe</label>
                            <input type="password" minlength="8" id="student_password" name="MdpEtud" required autocomplete="new-password">
                            <small style="color:#94a3b8;">8 caractères minimum</small>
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
                            <label for="edit_student_last_name">Nom</label>
                            <input type="text" id="edit_student_last_name" name="NomEtud" required>
                            @error('NomEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_student_first_name">Prénom</label>
                            <input type="text" id="edit_student_first_name" name="PrenomEtud" required>
                            @error('PrenomEtud')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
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
                            <label for="edit_student_formation">Formation</label>
                            <select id="edit_student_formation" name="IdForm" required>
                                <option value="">-- Choisir une formation --</option>
                                @foreach ($formations as $formation)
                                    <option value="{{ $formation->IdForm }}">{{ $formation->NomForm }}</option>
                                @endforeach
                            </select>
                            @error('IdForm')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_student_session_month">Mois</label>
                            <select id="edit_student_session_month" name="SessionMois" required>
                                <option value="">-- Choisir un mois --</option>
                                @foreach ($months as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('SessionInscription')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_student_session_year">Année</label>
                            <select id="edit_student_session_year" name="SessionAnnee" required>
                                <option value="">-- Choisir une année --</option>
                                @foreach ($years as $year)
                                    <option value="{{ $year }}">{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_student_password">Nouveau mot de passe (facultatif)</label>
                            <input type="password" minlength="8" id="edit_student_password" name="MdpEtud" autocomplete="new-password">
                            <small style="color:#94a3b8;">8 caractères minimum</small>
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
        // Conserve l'année d'un étudiant inscrit hors des années proposées.
        function selectSessionYear(form, year) {
            const select = form.querySelector('#edit_student_session_year');
            select.querySelector('option[data-added]')?.remove();

            if (year && ![...select.options].some((option) => option.value === String(year))) {
                const option = new Option(year, year);
                option.dataset.added = '';
                const next = [...select.options].find((item) => item.value && Number(item.value) > Number(year));
                select.add(option, next ?? null);
            }

            select.value = year;
        }

        document.querySelectorAll('.btn_edit_student').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('editStudentForm');
                form.action = `/Admin/Update-student/${button.dataset.id}`;
                form.querySelector('#edit_student_id').value = button.dataset.id ?? '';
                form.querySelector('#edit_student_first_name').value = button.dataset.firstName ?? '';
                form.querySelector('#edit_student_last_name').value = button.dataset.lastName ?? '';
                form.querySelector('#edit_student_email').value = button.dataset.email ?? '';
                form.querySelector('#edit_student_phone').value = button.dataset.phone ?? '';
                form.querySelector('#edit_student_formation').value = button.dataset.formation ?? '';
                form.querySelector('#edit_student_session_month').value = button.dataset.sessionMonth ?? '';
                selectSessionYear(form, button.dataset.sessionYear ?? '');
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
                editStudentForm.querySelector('#edit_student_formation').value = @json(old('IdForm', ''));
                editStudentForm.querySelector('#edit_student_session_month').value = @json(old('SessionMois', ''));
                selectSessionYear(editStudentForm, @json(old('SessionAnnee', '')));
                document.getElementById('editStudentModal')?.removeAttribute('hidden');
            @else
                document.getElementById('createStudentModal')?.removeAttribute('hidden');
            @endif
        @endif
    </script>
@endsection
