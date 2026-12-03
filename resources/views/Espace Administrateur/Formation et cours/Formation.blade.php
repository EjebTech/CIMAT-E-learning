@extends('template-admin')
@section('title', 'Formations')

@section('content')
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>{{ $activeTab === 'modules' ? 'Modules pédagogiques' : 'Formations dispensées' }}</h1>
            <p>{{ $activeTab === 'modules' ? 'Gérez les modules associés aux formations du CIMAT.' : 'Gérez les parcours de formation certifiants dispensés au sein du CIMAT.' }}</p>
        </div>
        <div class="admin_page_actions">
            @if ($activeTab === 'formations')
                <button class="btn_admin_primary" type="button" data-modal-open="createProgramModal">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Créer une formation
                </button>
                <a class="btn_admin_primary" href="{{ route('Admin.modules') }}">
                    <i class="fa-solid fa-book-open" aria-hidden="true"></i> Modules
                </a>
            @else
                <a class="btn_admin_secondary" href="{{ route('Admin.programs') }}">Retour aux formations</a>
                @if ($formationOptions->isNotEmpty())
                    <button class="btn_admin_primary" type="button" data-modal-open="createModuleModal">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Créer un module
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if ($activeTab === 'formations')
    {{-- Statistiques rapides --}}
    <section class="admin_stats_grid">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-graduation-cap"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_formations }}</span>
                <span class="admin_stat_lbl">Total formations</span>
            </div>
        </div>
    </section>

    {{-- Grille des Formations --}}
    <div class="admin_grid_cards">
        @forelse ($formations as $formation)
            <article class="admin_content_card">
                <div>
                    <div class="content_card_header">
                        <div class="content_card_icon" style="background: #e0f2fe; color: #0284c7;">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                    </div>
                    <div style="margin-top: 14px;">
                        <h3 style="font-size: 1.05rem; margin: 0 0 6px;">{{ $formation->NameFormation }}</h3>
                        <p style="color: #64748b; font-size: 0.84rem; margin: 0;">
                            {{ $formation->DescFormation ?? 'Aucune description renseignée.' }}
                        </p>
                    </div>
                </div>
                <div>
                    <div class="content_card_footer" style="margin-top: 14px;">
                        <small style="color:#94a3b8; font-size: 0.75rem;">
                            Créée le {{ $formation->created_at->format('d/m/Y') }}
                        </small>
                        <div class="table_actions">
                            <button
                                class="action_icon_btn btn_edit_formation"
                                data-modal-open="editProgramModal"
                                data-id="{{ $formation->IdFormation }}"
                                data-name="{{ $formation->NameFormation }}"
                                data-desc="{{ $formation->DescFormation }}"
                                title="Modifier">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </button>
                            <form action="{{ route('Admin.delete-program', $formation->IdFormation) }}"
                                method="POST" style="display:inline;"
                                onsubmit="return confirm('Voulez-vous vraiment supprimer cette formation ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action_icon_btn btn_delete" title="Supprimer">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div style="grid-column: 1 / -1; text-align: center; padding: 3rem; color: #64748b;">
                <i class="fa-solid fa-graduation-cap" style="font-size: 2.5rem; opacity: 0.3;"></i>
                <p style="margin-top: 1rem;">Aucune formation n'a encore été créée.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div class="mt-6 flex justify-center">
        {{ $formations->links() }}
    </div>

    
    <div class="admin_modal" id="createProgramModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <div>
                        <h2>Créer une nouvelle formation</h2>
                        <p>Définissez un nouveau cursus pédagogique au sein du centre.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createProgramModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Admin.create-program') }}">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="program_name">Intitulé de la formation</label>
                            <input type="text" id="program_name" name="NameFormation"
                                placeholder="Ex: Agent d'Opérations Aériennes (Flight Dispatcher)"
                                value="{{ old('NameFormation') }}" required>
                            @error('NameFormation')
                                <span style="color: red; font-size: 0.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="program_desc">Description / Objectifs</label>
                            <textarea id="program_desc" name="DescFormation" rows="4"
                                placeholder="Compétences visées, certifications obtenues, prérequis d'admission...">{{ old('DescFormation') }}</textarea>
                            @error('DescFormation')
                                <span style="color: red; font-size: 0.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel"
                        data-modal-close="createProgramModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">
                        <i class="fa-solid fa-plus"></i> Enregistrer la formation
                    </button>
                </footer>
            </form>
        </div>
    </div>

    {{-- ===== Modale : Modifier une Formation ===== --}}
    <div class="admin_modal" id="editProgramModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <div>
                        <h2>Modifier la formation</h2>
                        <p>Mettre à jour l'intitulé et la description d'une formation.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editProgramModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editProgramForm" action="">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="edit_program_name">Intitulé de la formation</label>
                            <input type="text" id="edit_program_name" name="NameFormation"
                                placeholder="Ex: Agent d'Opérations Aériennes" required>
                            @error('NameFormation')
                                <span style="color: red; font-size: 0.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_program_desc">Description / Objectifs</label>
                            <textarea id="edit_program_desc" name="DescFormation" rows="4"
                                placeholder="Compétences visées, certifications obtenues..."></textarea>
                            @error('DescFormation')
                                <span style="color: red; font-size: 0.85rem;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel"
                        data-modal-close="editProgramModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">
                        <i class="fa-solid fa-floppy-disk"></i> Enregistrer les modifications
                    </button>
                </footer>
            </form>
        </div>
    </div>

    {{-- Réouvrir la modale si erreurs de validation --}}
    @if ($errors->any())
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                document.getElementById('createProgramModal').removeAttribute('hidden');
            });
        </script>
    @endif

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const btnEdits = document.querySelectorAll('.btn_edit_formation');
            const editModal = document.getElementById('editProgramModal');
            const editForm = document.getElementById('editProgramForm');

            btnEdits.forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const name = this.dataset.name;
                    const desc = this.dataset.desc;

                    editForm.querySelector('#edit_program_name').value = name;
                    editForm.querySelector('#edit_program_desc').value = desc ?? '';
                    editForm.action = `/Admin/Update-programs/${id}`;

                    editModal.removeAttribute('hidden');
                });
            });
        });
    </script>
    @else
        <section class="admin_stats_grid" aria-label="Statistiques des modules">
            <div class="admin_stat_card">
                <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-book-open"></i></div>
                <div class="admin_stat_content">
                    <span class="admin_stat_val">{{ $total_modules }}</span>
                    <span class="admin_stat_lbl">Total modules</span>
                </div>
            </div>
        </section>

        <div class="admin_grid_cards">
            @forelse ($modules as $module)
                <article class="admin_content_card">
                    <div>
                        <div class="content_card_header">
                            <div class="content_card_icon" style="background: #e0f2fe; color: #0284c7;">
                                <i class="fa-solid fa-book-open"></i>
                            </div>
                        </div>
                        <div style="margin-top: 14px;">
                            <h3 style="font-size: 1.05rem; margin: 0 0 6px;">{{ $module->FNameMod }}</h3>
                            <p style="color: #64748b; font-size: 0.84rem; margin: 0;">{{ $module->DescMod }}</p>
                            <p style="color: #64748b; font-size: 0.84rem; margin-top: 6px;">
                                Durée : {{ $module->DurationMod }} · Formation :
                                {{ $formationNames->get($module->IdFormation, 'Formation introuvable') }}
                            </p>
                        </div>
                    </div>
                    <div class="content_card_footer" style="margin-top: 14px;">
                        <small style="color:#94a3b8; font-size: 0.75rem;">
                            Créé le {{ $module->created_at?->format('d/m/Y') ?? '—' }}
                        </small>
                        <div class="table_actions">
                            <button
                                class="action_icon_btn btn_edit_module"
                                type="button"
                                data-modal-open="editModuleModal"
                                data-action="{{ route('Admin.update-module', $module) }}"
                                data-id="{{ $module->IdMod }}"
                                data-name="{{ $module->FNameMod }}"
                                data-description="{{ $module->DescMod }}"
                                data-duration="{{ $module->DurationMod }}"
                                data-formation="{{ $module->IdFormation }}"
                                title="Modifier">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </button>
                            <form action="{{ route('Admin.delete-module', $module) }}" method="POST"
                                onsubmit="return confirm('Voulez-vous vraiment supprimer ce module ?');">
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
                    <i class="fa-solid fa-book-open" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    <p style="margin-top: 1rem;">Aucun module n’a encore été créé.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-6 flex justify-center">{{ $modules->links() }}</div>

        @if ($formationOptions->isNotEmpty())
            <div class="admin_modal" id="createModuleModal" hidden>
                <div class="admin_modal_dialog">
                    <header class="admin_modal_header">
                        <div class="modal_header_title">
                            <i class="fa-solid fa-book-open"></i>
                            <div>
                                <h2>Créer un module</h2>
                                <p>Renseignez son contenu, sa durée et sa formation.</p>
                            </div>
                        </div>
                        <button type="button" class="admin_modal_close" data-modal-close="createModuleModal"
                            aria-label="Fermer">&times;</button>
                    </header>
                    <form method="POST" action="{{ route('Admin.create-module') }}">
                        @csrf
                        <div class="admin_modal_body">
                            <div class="admin_form_grid">
                                <div class="admin_form_group col_full">
                                    <label for="module_name">Nom du module</label>
                                    <input id="module_name" type="text" name="FNameMod" value="{{ old('FNameMod') }}" required>
                                    @error('FNameMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                                </div>
                                <div class="admin_form_group col_full">
                                    <label for="module_description">Description</label>
                                    <textarea id="module_description" name="DescMod" rows="4" required>{{ old('DescMod') }}</textarea>
                                    @error('DescMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                                </div>
                                <div class="admin_form_group">
                                    <label for="module_duration">Durée</label>
                                    <input id="module_duration" type="text" name="DurationMod" value="{{ old('DurationMod') }}" placeholder="Ex. 20 heures" required>
                                    @error('DurationMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                                </div>
                                <div class="admin_form_group">
                                    <label for="module_formation">Formation</label>
                                    <select id="module_formation" name="IdFormation" required>
                                        <option value="">Choisir une formation</option>
                                        @foreach ($formationOptions as $formationOption)
                                            <option value="{{ $formationOption->IdFormation }}" @selected(old('IdFormation') == $formationOption->IdFormation)>
                                                {{ $formationOption->NameFormation }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('IdFormation')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>
                        <footer class="admin_modal_footer">
                            <button type="button" class="admin_modal_cancel" data-modal-close="createModuleModal">Annuler</button>
                            <button type="submit" class="btn_admin_primary">Enregistrer le module</button>
                        </footer>
                    </form>
                </div>
            </div>
        @else
            <div class="admin_card">
                <p>Créez d’abord une formation avant d’ajouter un module.</p>
                <a class="btn_admin_primary" href="{{ route('Admin.programs') }}">Créer une formation</a>
            </div>
        @endif

        <div class="admin_modal" id="editModuleModal" hidden>
            <div class="admin_modal_dialog">
                <header class="admin_modal_header">
                    <div class="modal_header_title">
                        <i class="fa-solid fa-book-open"></i>
                        <div>
                            <h2>Modifier le module</h2>
                            <p>Modifiez les informations du module.</p>
                        </div>
                    </div>
                    <button type="button" class="admin_modal_close" data-modal-close="editModuleModal"
                        aria-label="Fermer">&times;</button>
                </header>
                <form method="POST" id="editModuleForm" action="">
                    @csrf
                    <input type="hidden" name="module_id" id="edit_module_id">
                    <div class="admin_modal_body">
                        <div class="admin_form_grid">
                            <div class="admin_form_group col_full">
                                <label for="edit_module_name">Nom du module</label>
                                <input id="edit_module_name" type="text" name="FNameMod" required>
                                @error('FNameMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                            </div>
                            <div class="admin_form_group col_full">
                                <label for="edit_module_description">Description</label>
                                <textarea id="edit_module_description" name="DescMod" rows="4" required></textarea>
                                @error('DescMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                            </div>
                            <div class="admin_form_group">
                                <label for="edit_module_duration">Durée</label>
                                <input id="edit_module_duration" type="text" name="DurationMod" required>
                                @error('DurationMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                            </div>
                            <div class="admin_form_group">
                                <label for="edit_module_formation">Formation</label>
                                <select id="edit_module_formation" name="IdFormation" required>
                                    @foreach ($formationOptions as $formationOption)
                                        <option value="{{ $formationOption->IdFormation }}">{{ $formationOption->NameFormation }}</option>
                                    @endforeach
                                </select>
                                @error('IdFormation')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>
                    <footer class="admin_modal_footer">
                        <button type="button" class="admin_modal_cancel" data-modal-close="editModuleModal">Annuler</button>
                        <button type="submit" class="btn_admin_primary">Enregistrer les modifications</button>
                    </footer>
                </form>
            </div>
        </div>

        <script>
            document.querySelectorAll('[data-modal-open="createModuleModal"]').forEach((button) => {
                button.addEventListener('click', () => document.getElementById('createModuleModal')?.removeAttribute('hidden'));
            });
            document.querySelectorAll('[data-modal-close]').forEach((button) => {
                button.addEventListener('click', () => document.getElementById(button.dataset.modalClose)?.setAttribute('hidden', 'true'));
            });
            document.querySelectorAll('.btn_edit_module').forEach((button) => {
                button.addEventListener('click', () => {
                    const form = document.getElementById('editModuleForm');
                    form.action = button.dataset.action;
                    form.querySelector('#edit_module_id').value = button.dataset.id ?? '';
                    form.querySelector('#edit_module_name').value = button.dataset.name ?? '';
                    form.querySelector('#edit_module_description').value = button.dataset.description ?? '';
                    form.querySelector('#edit_module_duration').value = button.dataset.duration ?? '';
                    form.querySelector('#edit_module_formation').value = button.dataset.formation ?? '';
                    document.getElementById('editModuleModal')?.removeAttribute('hidden');
                });
            });
            @if ($errors->any())
                @if (old('module_id'))
                    const editForm = document.getElementById('editModuleForm');
                    editForm.action = @json(route('Admin.update-module', ['module' => '__MODULE__'])).replace('__MODULE__', @json(old('module_id')));
                    editForm.querySelector('#edit_module_id').value = @json(old('module_id'));
                    editForm.querySelector('#edit_module_name').value = @json(old('FNameMod', ''));
                    editForm.querySelector('#edit_module_description').value = @json(old('DescMod', ''));
                    editForm.querySelector('#edit_module_duration').value = @json(old('DurationMod', ''));
                    editForm.querySelector('#edit_module_formation').value = @json(old('IdFormation', ''));
                    document.getElementById('editModuleModal')?.removeAttribute('hidden');
                @else
                    document.getElementById('createModuleModal')?.removeAttribute('hidden');
                @endif
            @endif
        </script>
    @endif
@endsection
