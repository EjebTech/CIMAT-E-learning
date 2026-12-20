@extends('template-admin')
@section('title', 'Groupes')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_group_id');
        $months = [
            '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
            '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
            '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre',
        ];
        $years = \App\Models\Groupe::anneesDeSession();
        $endYears = \App\Models\Groupe::anneesDeSession(2031);
    @endphp

    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Groupes &amp; Promotions</h1>
            <p>Gérez les groupes d’étudiants et leur formation associée.</p>
        </div>
        <div class="admin_page_actions">
            <a class="btn_admin_primary" href="{{ route('Administrateur.formulaire-creation-groupe') }}">
                <i class="fa-solid fa-people-group" aria-hidden="true"></i> Créer un groupe
            </a>
        </div>
    </div>

    <section class="admin_stats_grid" aria-label="Statistiques des groupes">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-people-group"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_group }}</span>
                <span class="admin_stat_lbl">Total groupes</span>
            </div>
        </div>
    </section>

    <div class="admin_filter_bar">
        @include('Espace Administrateur.partials.list-search', ['route' => 'Administrateur.groupes', 'placeholder' => 'Rechercher un groupe...'])
    </div>

    <div class="admin_grid_cards">
        @forelse ($group_list as $group)
            <article class="admin_content_card">
                <div>
                    <div class="content_card_header">
                        <div class="content_card_icon" style="background: #e0f2fe; color: #0284c7;">
                            <i class="fa-solid fa-people-group"></i>
                        </div>
                    </div>
                    <div style="margin-top: 14px;">
                        <h3 style="font-size: 1.1rem; margin: 0 0 6px;">{{ $group->NomGroupe }}</h3>
                        <p style="color: #64748b; font-size: 0.84rem; margin: 0;">
                            {{ $group->DescGroupe ?? 'Aucune description renseignée.' }}
                        </p>
                        <p style="color: #64748b; font-size: 0.84rem; margin-top: 6px;">
                            Formation : {{ $group->formation->NomForm ?? 'Aucune formation associée.' }}{{ $group->periodeLibelle() ? ' · '.$group->periodeLibelle() : '' }}
                        </p>
                        <p style="color: #64748b; font-size: 0.84rem; margin-top: 6px;">
                            Effectif : {{ $group->etudiants_actuels_count }} étudiant(s)
                        </p>
                        @php($progression = $group->progressionFormateurs())
                        <p style="font-size: 0.84rem; margin-top: 6px;">
                            <span class="badge_status {{ $group->estTermine() ? 'badge_info' : 'badge_success' }}">{{ $group->estTermine() ? 'Terminé' : 'Actif' }}</span>
                            <span style="color: #64748b;">{{ $progression['termines'] }}/{{ $progression['total'] }} formateurs ont terminé</span>
                        </p>
                        @if ($group->formation?->modules->isNotEmpty())
                            <ul style="color: #64748b; font-size: 0.84rem; margin: 6px 0 0; padding-left: 18px;">
                                @foreach ($group->formation->modules->sortBy('NomMod') as $module)
                                    <li>{{ $module->NomMod }} : {{ $group->professeurs->firstWhere('pivot.IdMod', $module->IdMod)?->nom_complet ?? 'Non affecté' }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
                <div class="content_card_footer" style="margin-top: 14px; flex-wrap: wrap;">
                    <a class="btn_admin_secondary" href="{{ route('Administrateur.etudiants-du-groupe', $group) }}">
                        <i class="fa-solid fa-user-gear" aria-hidden="true"></i> Gérer les étudiants
                    </a>
                    <a class="btn_admin_secondary" href="{{ route('Administrateur.professeurs-du-groupe', $group) }}">
                        <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i> Gérer les professeurs
                    </a>
                    <div class="table_actions">
                        <button
                            type="button"
                            class="action_icon_btn btn_edit_group"
                            data-modal-open="editGroupModal"
                            data-id="{{ $group->IdGroupe }}"
                            data-name="{{ $group->NomGroupe }}"
                            data-desc="{{ $group->DescGroupe }}"
                            data-formation="{{ $group->IdForm }}"
                            data-session="{{ $group->SessionInscription }}"
                            data-session-end="{{ $group->SessionFin }}"
                            title="Modifier le groupe">
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                        @if ($group->evaluations_count > 0)
                            <button type="button" class="action_icon_btn btn_delete" title="Suppression impossible"
                                onclick="alert(@js('Ce groupe a des évaluations, il ne peut pas être supprimé car des notes y sont attachées.'));">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        @else
                            <form action="{{ route('Administrateur.supprimer-groupe', $group) }}" method="POST"
                                onsubmit="return confirm(@js("Supprimer le groupe {$group->NomGroupe} ?\n\nÉtudiants (actuels et anciens) : {$group->etudiants_count}\nProfesseurs affectés : {$group->professeurs_count}\nCours liés : {$group->cours_count}\n\nLes étudiants, les professeurs et les cours seront conservés ; seul leur lien avec ce groupe disparaît."));">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action_icon_btn btn_delete" title="Supprimer">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #64748b;">
                <i class="fa-solid fa-people-group" style="font-size: 2.5rem; opacity: 0.3;"></i>
                <p style="margin-top: 1rem;">{{ $search !== '' ? "Aucun résultat pour « {$search} »" : "Aucun groupe pour l'instant." }}</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6 flex justify-center">{{ $group_list->links() }}</div>

    <div class="admin_modal" id="editGroupModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-people-group"></i>
                    <div>
                        <h2>Modifier le groupAfficher aussi les étudiants disponibles d'autres formationse</h2>
                        <p>Modifiez son nom, sa description ou sa formation.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editGroupModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editGroupForm" action="">
                @csrf
                @method('PUT')
                <input type="hidden" name="editing_group_id" id="edit_group_id">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="edit_group_name">Nom du groupe</label>
                            <input type="text" id="edit_group_name" name="NomGroupe" required>
                            @error('NomGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_group_formation">Formation associée</label>
                            <select id="edit_group_formation" name="IdForm" required>
                                <option value="">-- Choisir une formation --</option>
                                @foreach ($formations as $formation)
                                    <option value="{{ $formation->IdForm }}">{{ $formation->NomForm }}</option>
                                @endforeach
                            </select>
                            @error('IdForm')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group" data-session-field>
                            <label for="edit_group_session_month">Mois de la session</label>
                            <select id="edit_group_session_month" name="SessionMois">
                                <option value="">-- Choisir un mois --</option>
                                @foreach ($months as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('SessionInscription')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group" data-session-field>
                            <label for="edit_group_session_year">Année de la session</label>
                            <select id="edit_group_session_year" name="SessionAnnee">
                                <option value="">-- Choisir une année --</option>
                                @foreach ($years as $year)
                                    <option value="{{ $year }}">{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_group_session_end_month">Mois de fin de session</label>
                            <select id="edit_group_session_end_month" name="SessionFinMois">
                                <option value="">-- Aucun --</option>
                                @foreach ($months as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('SessionFin')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_group_session_end_year">Année de fin de session</label>
                            <select id="edit_group_session_end_year" name="SessionFinAnnee">
                                <option value="">-- Aucune --</option>
                                @foreach ($endYears as $year)
                                    <option value="{{ $year }}">{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_group_description">Description</label>
                            <textarea id="edit_group_description" name="DescGroupe" rows="3"></textarea>
                            @error('DescGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="editGroupModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Enregistrer les modifications</button>
                </footer>
            </form>
        </div>
    </div>

    <script>
        // La session ne se saisit que pour un groupe qui n'en a pas encore.
        const toggleSessionFields = (form, session) => {
            form.querySelectorAll('[data-session-field]').forEach((field) => {
                field.style.display = session ? 'none' : '';
                const select = field.querySelector('select');
                select.disabled = Boolean(session);
                select.value = '';
            });
        };

        // Remplit les listes mois/année de la session de fin, en ajoutant l'année si elle n'est plus proposée.
        const fillSessionEnd = (form, month, year) => {
            const yearSelect = form.querySelector('#edit_group_session_end_year');

            if (year && ![...yearSelect.options].some((option) => option.value === year)) {
                yearSelect.add(new Option(year, year));
            }

            form.querySelector('#edit_group_session_end_month').value = month ?? '';
            yearSelect.value = year ?? '';
        };

        document.querySelectorAll('.btn_edit_group').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('editGroupForm');
                form.action = `/Admin/Groups/${button.dataset.id}`;
                form.querySelector('#edit_group_id').value = button.dataset.id ?? '';
                form.querySelector('#edit_group_name').value = button.dataset.name ?? '';
                form.querySelector('#edit_group_description').value = button.dataset.desc ?? '';
                form.querySelector('#edit_group_formation').value = button.dataset.formation ?? '';
                toggleSessionFields(form, button.dataset.session);
                const [endYear, endMonth] = (button.dataset.sessionEnd || '').split('-');
                fillSessionEnd(form, endMonth, endYear);
            });
        });
        @if ($editFailed)
                const editGroupForm = document.getElementById('editGroupForm');
                editGroupForm.action = `/Admin/Groups/${@json(old('editing_group_id'))}`;
                editGroupForm.querySelector('#edit_group_id').value = @json(old('editing_group_id'));
                editGroupForm.querySelector('#edit_group_name').value = @json(old('NomGroupe', ''));
                editGroupForm.querySelector('#edit_group_description').value = @json(old('DescGroupe', ''));
                editGroupForm.querySelector('#edit_group_formation').value = @json(old('IdForm', ''));
                toggleSessionFields(editGroupForm, document.querySelector(`.btn_edit_group[data-id="${editGroupForm.querySelector('#edit_group_id').value}"]`)?.dataset.session);
                editGroupForm.querySelector('#edit_group_session_month').value = @json(old('SessionMois', ''));
                editGroupForm.querySelector('#edit_group_session_year').value = @json(old('SessionAnnee', ''));
                fillSessionEnd(editGroupForm, @json(old('SessionFinMois', '')), @json(old('SessionFinAnnee', '')));
                document.getElementById('editGroupModal')?.removeAttribute('hidden');
        @endif
    </script>
@endsection
