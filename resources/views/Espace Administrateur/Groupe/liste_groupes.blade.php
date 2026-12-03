@extends('template-admin')
@section('title', 'Groupes')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_group_id');
    @endphp

    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Groupes &amp; Promotions</h1>
            <p>Gérez les groupes d’étudiants et leur formation associée.</p>
        </div>
        <div class="admin_page_actions">
            <a href="{{ route('Administrateur.affecter-etudiants') }}" class="btn_admin_secondary">
                <i class="fa-solid fa-user-plus"></i> Affectations
            </a>
            <button class="btn_admin_primary" type="button" data-modal-open="createGroupModal">
                <i class="fa-solid fa-people-group" aria-hidden="true"></i> Créer un groupe
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="admin_alert admin_alert_success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <section class="admin_stats_grid" aria-label="Statistiques des groupes">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-people-group"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_group }}</span>
                <span class="admin_stat_lbl">Total groupes</span>
            </div>
        </div>
    </section>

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
                            Formation : {{ $group->IdForm }}
                            {{-- TODO relation : afficher le nom --}}
                        </p>
                    </div>
                </div>
                <div class="content_card_footer" style="margin-top: 14px;">
                    <div class="table_actions">
                        <button
                            type="button"
                            class="action_icon_btn btn_edit_group"
                            data-modal-open="editGroupModal"
                            data-id="{{ $group->IdGroupe }}"
                            data-name="{{ $group->NomGroupe }}"
                            data-desc="{{ $group->DescGroupe }}"
                            data-formation="{{ $group->IdForm }}"
                            title="Modifier le groupe">
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                        <form action="{{ route('Administrateur.supprimer-groupe', $group) }}" method="POST"
                            onsubmit="return confirm('Voulez-vous vraiment supprimer ce groupe ?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="action_icon_btn btn_delete" title="Supprimer">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #64748b;">
                <i class="fa-solid fa-people-group" style="font-size: 2.5rem; opacity: 0.3;"></i>
                <p style="margin-top: 1rem;">Aucun groupe pour l'instant.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6 flex justify-center">{{ $group_list->links() }}</div>

    <div class="admin_modal" id="createGroupModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-people-group"></i>
                    <div>
                        <h2>Créer un groupe</h2>
                        <p>Définissez son nom et sa formation.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createGroupModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Administrateur.creer-groupe') }}">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="create_group_name">Nom du groupe</label>
                            <input type="text" id="create_group_name" name="NomGroupe"
                                value="{{ old('NomGroupe') }}" required>
                            @error('NomGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="create_group_formation">Formation associée</label>
                            <select id="create_group_formation" name="IdForm" required>
                                <option value="">-- Choisir une formation --</option>
                                @foreach ($formations as $formation)
                                    <option value="{{ $formation->IdForm }}" @selected(old('IdForm') == $formation->IdForm)>
                                        {{ $formation->NomForm }}
                                    </option>
                                @endforeach
                            </select>
                            @error('IdForm')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="create_group_description">Description</label>
                            <textarea id="create_group_description" name="DescGroupe" rows="3">{{ old('DescGroupe') }}</textarea>
                            @error('DescGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createGroupModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Créer le groupe</button>
                </footer>
            </form>
        </div>
    </div>

    <div class="admin_modal" id="editGroupModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-people-group"></i>
                    <div>
                        <h2>Modifier le groupe</h2>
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
        document.querySelectorAll('.btn_edit_group').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('editGroupForm');
                form.action = `/Admin/Groups/${button.dataset.id}`;
                form.querySelector('#edit_group_id').value = button.dataset.id ?? '';
                form.querySelector('#edit_group_name').value = button.dataset.name ?? '';
                form.querySelector('#edit_group_description').value = button.dataset.desc ?? '';
                form.querySelector('#edit_group_formation').value = button.dataset.formation ?? '';
            });
        });
        @if ($errors->any())
            @if ($editFailed)
                const editGroupForm = document.getElementById('editGroupForm');
                editGroupForm.action = `/Admin/Groups/${@json(old('editing_group_id'))}`;
                editGroupForm.querySelector('#edit_group_id').value = @json(old('editing_group_id'));
                editGroupForm.querySelector('#edit_group_name').value = @json(old('NomGroupe', ''));
                editGroupForm.querySelector('#edit_group_description').value = @json(old('DescGroupe', ''));
                editGroupForm.querySelector('#edit_group_formation').value = @json(old('IdForm', ''));
                document.getElementById('editGroupModal')?.removeAttribute('hidden');
            @else
                document.getElementById('createGroupModal')?.removeAttribute('hidden');
            @endif
        @endif
    </script>
@endsection
