@extends('template-admin')
@section('title', 'Modules')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_module_id');
    @endphp

    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Modules pédagogiques</h1>
            <p>Gérez le catalogue des modules du CIMAT.</p>
        </div>
        <div class="admin_page_actions">
            <a class="btn_admin_secondary" href="{{ route('Administrateur.formations') }}">Retour aux formations</a>
            <button class="btn_admin_primary" type="button" data-modal-open="createModuleModal">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Créer un module
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="admin_alert admin_alert_success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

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
                        <h3 style="font-size: 1.05rem; margin: 0 0 6px;">{{ $module->NomMod }}</h3>
                        <small style="color:#94a3b8;">Créé le {{ $module->created_at?->format('d/m/Y') ?? '—' }}</small>
                    </div>
                </div>
                <div class="content_card_footer" style="margin-top: 14px;">
                    <div class="table_actions">
                        <button
                            class="action_icon_btn btn_edit_module"
                            type="button"
                            data-modal-open="editModuleModal"
                            data-id="{{ $module->IdMod }}"
                            data-name="{{ $module->NomMod }}"
                            title="Modifier">
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                        <form action="{{ route('Administrateur.supprimer-module', $module) }}" method="POST"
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

    <div class="admin_modal" id="createModuleModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-book-open"></i>
                    <div>
                        <h2>Créer un module</h2>
                        <p>Renseignez le nom du module.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createModuleModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Administrateur.creer-module') }}">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="module_name">Nom du module</label>
                            <input id="module_name" type="text" name="NomMod" value="{{ old('NomMod') }}" required>
                            @error('NomMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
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

    <div class="admin_modal" id="editModuleModal" hidden>
        <div class="admin_modal_dialog">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-book-open"></i>
                    <div>
                        <h2>Modifier le module</h2>
                        <p>Modifiez le nom du module.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editModuleModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editModuleForm" action="">
                @csrf
                <input type="hidden" name="editing_module_id" id="edit_module_id">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="edit_module_name">Nom du module</label>
                            <input id="edit_module_name" type="text" name="NomMod" required>
                            @error('NomMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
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
        document.querySelectorAll('.btn_edit_module').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('editModuleForm');
                form.action = `/Admin/Update-modules/${button.dataset.id}`;
                form.querySelector('#edit_module_id').value = button.dataset.id ?? '';
                form.querySelector('#edit_module_name').value = button.dataset.name ?? '';
                document.getElementById('editModuleModal')?.removeAttribute('hidden');
            });
        });
        @if ($errors->any())
            @if ($editFailed)
                const editModuleForm = document.getElementById('editModuleForm');
                editModuleForm.action = `/Admin/Update-modules/${@json(old('editing_module_id'))}`;
                editModuleForm.querySelector('#edit_module_id').value = @json(old('editing_module_id'));
                editModuleForm.querySelector('#edit_module_name').value = @json(old('NomMod', ''));
                document.getElementById('editModuleModal')?.removeAttribute('hidden');
            @else
                document.getElementById('createModuleModal')?.removeAttribute('hidden');
            @endif
        @endif
    </script>
@endsection
