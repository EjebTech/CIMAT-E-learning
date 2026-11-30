@extends('template-admin')
@section('title', 'Groupes')

@section('content')
    @php
        // Une validation a-t-elle échoué dans la modale « Modifier » ? (le formulaire renvoie l'id du groupe édité)
        $editFailed = $errors->any() && old('editing_group_id');
    @endphp
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Groupes &amp; Promotions d'Étudiants</h1>
            <p>Structurez les cohortes par formation académique, année de formation et formateur référent.</p>
        </div>
        <div class="admin_page_actions">
            <a href="{{ route('Admin.assign-student') }}" class="btn_admin_secondary">
                <i class="fa-solid fa-user-plus"></i> Affecter des apprenants
            </a>
            <button class="btn_admin_primary" type="button" data-modal-open="createGroupModal">
                <i class="fa-solid fa-people-group" aria-hidden="true"></i> Créer un nouveau groupe
            </button>
        </div>
    </div>

    <!-- Grille des Groupes -->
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
                        <h3 style="font-size: 1.1rem; margin: 0 0 6px;">{{$group->nomGroup}}</h3>
                        <p style="color: #64748b; font-size: 0.84rem; margin: 0;">
                           {{ $group->DescGroup}}
                        </p>
                    </div>
                </div>
                <div>
                    <div class="content_card_meta">
                        <span><i class="fa-solid fa-user-graduate"></i> 42 apprenants</span>
                        <div class="table_actions">
                            <button
                            type="button"
                            data-modal-open="editGroupModal"
                            data-id="{{$group->IdGroup}}"
                            data-action="{{ route('Admin.update-groups', $group->IdGroup) }}"
                            data-name="{{$group->nomGroup}}"
                            data-desc="{{$group->DescGroup}}"
                            data-formation="{{ $group->IdFormation }}"
                            class="action_icon_btn btn_edit_group" title="Modifier le groupe"><i class="fa-regular fa-pen-to-square"></i></button>
                            <form action="{{ route('Admin.delete-groups', $group->IdGroup) }}" method="POST" style="display:inline;" onsubmit="return confirm('Voulez-vous vraiment supprimer ce groupe ?');">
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
            <p>Aucun groupe pour l'instant</p>
        @endforelse



    </div>

    <!-- Modale : Créer un groupe -->
    <div class="admin_modal" id="createGroupModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-people-group"></i>
                    <div>
                        <h2>Créer un nouveau groupe d'étudiants</h2>
                        <p>Configurez une cohorte ou une classe pour la rentrée.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createGroupModal" aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="edit_grp_name">Nom du groupe / Promotion</label>
                            <input type="text" id="edit_grp_name" name="nomGroup" placeholder="Ex: PNC - Promotion 2026-C" required>
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_grp_filiere">Formation associée</label>
                            <select id="edit_grp_fiiliere" name="IdFormation" required>
                                <option value="">-- Choisir une formation --</option>
                                @foreach ($formations as $formation)
                                    <option value="{{ $formation->IdFormation }}" {{ old('IdFormation') == $formation->IdFormation ? 'selected' : '' }}>
                                        {{ $formation->NameFormation }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="admin_form_group">
                            <label for="edit_grp_year">Description du groupe</label>
                            <input type="text" id="edit_grp_year" name="DescGroup" value="">
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createGroupModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary"><i class="fa-solid fa-check"></i> Créer le groupe</button>
                </footer>
            </form>
        </div>
    </div>

    {{-- Modifier un groupe --}}
    <div class="admin_modal" id="editGroupModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-people-group"></i>
                    <div>
                        <h2>Modifier un groupe d'étudiants</h2>
                        <p>Configurez une cohorte ou une classe pour la rentrée.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editGroupModal" aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editGroupForm"
                action="{{ $editFailed ? route('Admin.update-groups', old('editing_group_id')) : '' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="editing_group_id" id="edit_group_id" value="{{ $editFailed ? old('editing_group_id') : '' }}">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="grp_name">Nom du groupe / Promotion</label>
                            <input type="text" id="grp_name" name="nomGroup" placeholder="Ex: PNC - Promotion 2026-C"
                                value="{{ $editFailed ? old('nomGroup') : '' }}">
                            @if ($editFailed)
                                @error('nomGroup')
                                    <span style="color: red; font-size: 0.85rem;">{{ $message }}</span>
                                @enderror
                            @endif
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_grp_filiere">formation associée</label>
                            <select id="edit_grp_filiere" name="IdFormation" required>
                                <option value="">-- Choisir une formation --</option>
                                @foreach ($formations as $formation)
                                    <option value="{{ $formation->IdFormation }}"
                                        {{ $editFailed && old('IdFormation') == $formation->IdFormation ? 'selected' : '' }}>
                                        {{ $formation->NameFormation }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="admin_form_group">
                            <label for="grp_year">Description du groupe</label>
                            <input type="text" id="grp_year" name="DescGroup" value="{{ $editFailed ? old('DescGroup') : '' }}" required>
                            @if ($editFailed)
                                @error('DescGroup')
                                    <span style="color: red; font-size: 0.85rem;">{{ $message }}</span>
                                @enderror
                            @endif
                        </div>

                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="editGroupModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les modifications</button>
                </footer>
            </form>
        </div>
    </div>

    {{-- Modifier un groupe : remplissage du formulaire + réouverture en cas d'erreur --}}
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const editForm = document.getElementById('editGroupForm');

            document.querySelectorAll('.btn_edit_group').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    editForm.action = btn.dataset.action;
                    editForm.querySelector('#edit_group_id').value = btn.dataset.id;
                    editForm.querySelector('#grp_name').value = btn.dataset.name;
                    editForm.querySelector('#grp_year').value = btn.dataset.desc;
                    editForm.querySelector('#edit_grp_filiere').value = btn.dataset.formation ?? '';
                });
            });
        });
        @if ($editFailed)
            // « load » se déclenche après admin-modal.js : openAdminModal() existe alors
            window.addEventListener('load', function() {
                openAdminModal('editGroupModal');
            });
        @endif
    </script>
@endsection
