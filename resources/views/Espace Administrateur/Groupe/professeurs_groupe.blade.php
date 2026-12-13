@extends('template-admin')
@section('title', 'Professeurs du groupe')

@section('content')
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>{{ $group->NomGroupe }}</h1>
            <p>
                {{ $group->formation?->NomForm ?? 'Aucune formation associée' }}
                · {{ $group->session_libelle ?? 'Session non renseignée' }}
            </p>
        </div>
        <div class="admin_page_actions">
            <a class="btn_admin_secondary" href="{{ route('Administrateur.groupes') }}">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Retour aux groupes
            </a>
        </div>
    </div>

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-chalkboard-user"></i> Professeur de chaque module</h2>
        </div>
        <div style="padding:16px 20px;">
            <label style="display:flex;align-items:center;gap:.5rem;font-size:.85rem;">
                <input type="checkbox" id="showAllTeachers">
                Afficher tous les professeurs
            </label>
            @error('MatProf')<span style="display:block;margin-top:10px;color:red;font-size:.85rem;">{{ $message }}</span>@enderror
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Module</th>
                        <th>Professeur actuel</th>
                        <th style="text-align: right;">Changer de professeur</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($modules as $module)
                        <tr>
                            <td><strong>{{ $module->NomMod }}</strong></td>
                            <td>{{ $teachersByModule->get($module->IdMod)?->nom_complet ?? 'Non affecté' }}</td>
                            <td>
                                <div class="table_actions">
                                    <form action="{{ route('Administrateur.changer-professeur-module', [$group, $module]) }}" method="POST"
                                        style="display:flex;gap:8px;">
                                        @csrf
                                        <div class="admin_form_group">
                                            <select name="MatProf" class="module_teacher_select" data-module="{{ $module->IdMod }}" required
                                                aria-label="Nouveau professeur du module {{ $module->NomMod }}">
                                                <option value="">-- Choisir un professeur --</option>
                                                @foreach ($teachers as $teacher)
                                                    <option value="{{ $teacher->MatProf }}" data-specialty="{{ $teacher->IdMod }}"
                                                        data-name="{{ $teacher->nom_complet }}"
                                                        data-full-name="{{ $teacher->nom_complet }} — {{ $teacher->specialite?->NomMod ?? 'sans spécialité' }}">
                                                        {{ $teacher->nom_complet }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button type="submit" class="btn_admin_secondary">Enregistrer</button>
                                    </form>
                                    @if ($current = $teachersByModule->get($module->IdMod))
                                        <form action="{{ route('Administrateur.retirer-professeur-module', [$group, $module]) }}" method="POST"
                                            onsubmit="return confirm(@js("Retirer {$current->nom_complet} du module {$module->NomMod} ?\n\nCours de ce professeur liés à ce groupe : {$current->cours_du_groupe_count}\nÉvaluations : {$current->evaluations_du_groupe_count}\n\nIls seront conservés. Le professeur ne verra plus ce groupe."));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn_admin_danger">Retirer</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="padding:2rem;text-align:center;color:#64748b;">
                                La formation de ce groupe n'a aucun module.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($otherTeachers->isNotEmpty())
        <div class="admin_card">
            <div class="admin_card_header">
                <h2><i class="fa-solid fa-user-tag"></i> Professeurs rattachés sans module de la formation</h2>
            </div>
            <div style="padding:20px;">
                @foreach ($otherTeachers as $teacher)
                    <form action="{{ route('Administrateur.retirer-professeur-du-groupe', [$group, $teacher]) }}" method="POST"
                        style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px;"
                        onsubmit="return confirm('Voulez-vous vraiment retirer ce professeur du groupe ?');">
                        @csrf
                        @method('DELETE')
                        <span>{{ $teacher->nom_complet }}</span>
                        <button type="submit" class="btn_admin_danger">Retirer</button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    <script>
        (() => {
            const showAll = document.getElementById('showAllTeachers');
            const selects = [...document.querySelectorAll('.module_teacher_select')];
            const options = new Map(selects.map((select) => [select, [...select.options]]));

            const filterTeachers = () => {
                selects.forEach((select) => {
                    const selected = select.value;
                    const visible = options.get(select).filter((option) => option.value === ''
                        || showAll.checked
                        || option.dataset.specialty === select.dataset.module);

                    visible.filter((option) => option.value !== '').forEach((option) => {
                        option.textContent = showAll.checked ? option.dataset.fullName : option.dataset.name;
                    });
                    select.replaceChildren(...visible);
                    select.value = visible.some((option) => option.value === selected) ? selected : '';
                });
            };

            showAll.addEventListener('change', filterTeachers);
            filterTeachers();
        })();
    </script>
@endsection
