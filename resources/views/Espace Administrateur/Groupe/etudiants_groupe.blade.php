@extends('template-admin')
@section('title', 'Étudiants du groupe')

@section('content')
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>{{ $group->NomGroupe }}</h1>
            <p>
                {{ $group->formation?->NomForm ?? 'Aucune formation associée' }}
                · {{ $group->periodeLibelle() ?? 'Session non renseignée' }}{{ $group->estTermine() ? ' · Groupe terminé' : '' }}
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
            <h2><i class="fa-solid fa-users"></i> Membres actuels ({{ $members->count() }})</h2>
        </div>
        @foreach (['etudiant', 'IdGroupeCible'] as $field)
            @error($field)<p style="color:red;font-size:.85rem;padding:12px 20px 0;margin:0;">{{ $message }}</p>@enderror
        @endforeach
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>Arrivée</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $student)
                        @php($currentFormation = $student->formation ?? $group->formation)
                        <tr>
                            <td><strong>{{ $student->PrenomEtud }} {{ $student->NomEtud }}</strong></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($student->pivot->DateDebut)->format('d/m/Y') }}</td>
                            <td>
                                <div class="table_actions">
                                    @if ($otherGroups->isNotEmpty())
                                        <form action="{{ route('Administrateur.deplacer-etudiant', [$group, $student]) }}" method="POST"
                                            style="display:flex;gap:8px;">
                                            @csrf
                                            <div class="admin_form_group">
                                                <select name="IdGroupeCible" required
                                                    data-formation="{{ $currentFormation?->IdForm }}"
                                                    data-formation-name="{{ $currentFormation?->NomForm }}"
                                                    aria-label="Groupe de destination de {{ $student->PrenomEtud }} {{ $student->NomEtud }}">
                                                    <option value="">-- Autre groupe --</option>
                                                    @foreach ($otherGroups as $formationName => $formationGroups)
                                                        <optgroup label="{{ $formationName }}">
                                                            @foreach ($formationGroups as $otherGroup)
                                                                <option value="{{ $otherGroup->IdGroupe }}"
                                                                    data-formation="{{ $otherGroup->IdForm }}"
                                                                    data-formation-name="{{ $formationName }}">{{ $otherGroup->NomGroupe }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button type="submit" class="btn_admin_secondary">Déplacer</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('Administrateur.retirer-etudiant', [$group, $student]) }}" method="POST"
                                        onsubmit="return confirm('Voulez-vous vraiment retirer cet étudiant du groupe ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn_admin_danger">Retirer</button>
                                    </form>
                                </div>
                                <p data-formation-warning role="alert" hidden
                                    style="margin:8px 0 0;padding:8px 12px;border-radius:8px;background:#fff7ed;border:1px solid #fdba74;color:#9a3412;font-size:.82rem;text-align:right;"></p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="padding:2rem;text-align:center;color:#64748b;">
                                Aucun étudiant n'est actuellement dans ce groupe.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($group->estTermine())
        <div class="admin_card">
            <div class="admin_card_header">
                <h2><i class="fa-solid fa-flag-checkered"></i> Groupe terminé</h2>
            </div>
            <p style="padding:20px;margin:0;color:#64748b;">Ce groupe est terminé depuis le {{ $group->TermineLe->format('d/m/Y') }} : il n'accepte plus de nouveaux étudiants. Les membres peuvent encore être retirés ou déplacés ; leur moyenne et leur résultat sont conservés.</p>
        </div>
    @else
    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-user-plus"></i> Ajouter des étudiants</h2>
        </div>
        <div style="padding:20px;">
            <form id="addStudentsForm" action="{{ route('Administrateur.ajouter-etudiants', $group) }}" method="POST">
                @csrf
                <label style="display:flex;align-items:center;gap:.4rem;margin-bottom:16px;font-size:.88rem;font-weight:600;">
                    <input type="checkbox" name="AutresFormations" value="1" @checked(old('AutresFormations'))>
                    Afficher aussi les étudiants sans groupe d'autres formations
                </label>
                @if ($eligibleStudents->isEmpty())
                    <p data-empty-default style="margin:0;color:#64748b;">Aucun étudiant sans groupe pour cette formation. Cochez la case ci-dessus pour voir ceux des autres formations.</p>
                    @if ($otherStudents->isEmpty())
                        <p data-empty-all hidden style="margin:0;color:#64748b;">Aucun étudiant n'est sans groupe actuellement.</p>
                    @endif
                @endif
                <div class="group_student_list">
                    @foreach ($eligibleStudents as $student)
                        <label>
                            <input type="checkbox" name="Etudiants[]" value="{{ $student->MatEtud }}"
                                @checked(in_array($student->MatEtud, (array) old('Etudiants', [])))>
                            {{ $student->PrenomEtud }} {{ $student->NomEtud }}
                        </label>
                    @endforeach
                    @foreach ($otherStudents as $student)
                        <label data-other-student style="display:none;">
                            <input type="checkbox" name="Etudiants[]" value="{{ $student->MatEtud }}"
                                @checked(in_array($student->MatEtud, (array) old('Etudiants', [])))>
                            {{ $student->PrenomEtud }} {{ $student->NomEtud }}
                            <small style="color:#64748b;">{{ $student->formation?->NomForm ?? 'Formation non renseignée' }} · {{ $student->session_libelle ? 'Inscrit en '.mb_strtolower($student->session_libelle) : 'Inscription non renseignée' }}</small>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="btn_admin_primary" style="margin-top:18px;">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Ajouter au groupe
                </button>
            </form>
            @foreach (collect($errors->get('Etudiants'))->merge(collect($errors->get('Etudiants.*'))->flatten())->unique() as $message)
                <span style="display:block;margin-top:10px;color:red;font-size:.85rem;">{{ $message }}</span>
            @endforeach
        </div>
    </div>
    @endif

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-clock-rotate-left"></i> Anciens membres</h2>
        </div>
        <div style="padding:20px;">
            @forelse ($formerMembers as $student)
                <p style="margin:0 0 6px;">
                    {{ $student->PrenomEtud }} {{ $student->NomEtud }},
                    du {{ \Illuminate\Support\Carbon::parse($student->pivot->DateDebut)->format('d/m/Y') }}
                    au {{ \Illuminate\Support\Carbon::parse($student->pivot->DateFin)->format('d/m/Y') }}
                </p>
            @empty
                <p style="margin:0;color:#64748b;">Aucun ancien membre.</p>
            @endforelse
        </div>
    </div>

    <script>
        (() => {
            const showAll = document.querySelector('#addStudentsForm input[name="AutresFormations"]');
            const emptyDefault = document.querySelector('[data-empty-default]');
            const emptyAll = document.querySelector('[data-empty-all]');

            const toggleOtherStudents = () => {
                document.querySelectorAll('[data-other-student]').forEach((label) => {
                    label.style.display = showAll.checked ? 'flex' : 'none';

                    if (! showAll.checked) {
                        label.querySelector('input').checked = false;
                    }
                });

                if (emptyDefault) {
                    emptyDefault.hidden = showAll.checked;
                }

                if (emptyAll) {
                    emptyAll.hidden = ! showAll.checked;
                }
            };

            showAll.addEventListener('change', toggleOtherStudents);
            toggleOtherStudents();

            document.querySelectorAll('select[name="IdGroupeCible"]').forEach((select) => {
                select.addEventListener('change', () => {
                    const warning = select.closest('td').querySelector('[data-formation-warning]');
                    const target = select.selectedOptions[0];
                    const changesFormation = select.value !== '' && target.dataset.formation !== select.dataset.formation;

                    warning.hidden = ! changesFormation;
                    warning.textContent = changesFormation
                        ? `Cet étudiant changera de formation (${select.dataset.formationName || 'Aucune'} vers ${target.dataset.formationName}) : son inscription sera mise à jour. Ses notes actuelles restent conservées.`
                        : '';
                });
            });
        })();
    </script>
@endsection
