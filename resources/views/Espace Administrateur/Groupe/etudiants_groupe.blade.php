@extends('template-admin')
@section('title', 'Étudiants du groupe')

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
                        <th>Matricule</th>
                        <th>Arrivée</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $student)
                        <tr>
                            <td><strong>{{ $student->PrenomEtud }} {{ $student->NomEtud }}</strong></td>
                            <td>{{ $student->MatEtud }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($student->pivot->DateDebut)->format('d/m/Y') }}</td>
                            <td>
                                <div class="table_actions">
                                    @if ($otherGroups->isNotEmpty())
                                        <form action="{{ route('Administrateur.deplacer-etudiant', [$group, $student]) }}" method="POST"
                                            style="display:flex;gap:8px;">
                                            @csrf
                                            <div class="admin_form_group">
                                                <select name="IdGroupeCible" required
                                                    aria-label="Groupe de destination de {{ $student->PrenomEtud }} {{ $student->NomEtud }}">
                                                    <option value="">-- Autre groupe --</option>
                                                    @foreach ($otherGroups as $otherGroup)
                                                        <option value="{{ $otherGroup->IdGroupe }}">{{ $otherGroup->NomGroupe }}</option>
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
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding:2rem;text-align:center;color:#64748b;">
                                Aucun étudiant n'est actuellement dans ce groupe.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-user-plus"></i> Ajouter des étudiants</h2>
        </div>
        <div style="padding:20px;">
            @if ($eligibleStudents->isEmpty())
                <p style="margin:0;color:#64748b;">Aucun étudiant ne peut être ajouté à ce groupe pour le moment.</p>
            @else
                <form action="{{ route('Administrateur.ajouter-etudiants', $group) }}" method="POST">
                    @csrf
                    <div class="group_student_list">
                        @foreach ($eligibleStudents as $student)
                            <label>
                                <input type="checkbox" name="Etudiants[]" value="{{ $student->MatEtud }}"
                                    @checked(in_array($student->MatEtud, (array) old('Etudiants', [])))>
                                {{ $student->PrenomEtud }} {{ $student->NomEtud }}
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="btn_admin_primary" style="margin-top:18px;">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Ajouter au groupe
                    </button>
                </form>
            @endif
            @foreach (collect($errors->get('Etudiants'))->merge(collect($errors->get('Etudiants.*'))->flatten())->unique() as $message)
                <span style="display:block;margin-top:10px;color:red;font-size:.85rem;">{{ $message }}</span>
            @endforeach
        </div>
    </div>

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
@endsection
