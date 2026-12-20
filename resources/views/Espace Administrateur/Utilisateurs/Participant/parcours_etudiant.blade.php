@extends('template-admin')
@section('title', 'Parcours de l’étudiant')

@section('content')
    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>{{ $student->PrenomEtud }} {{ $student->NomEtud }}</h1>
            <p>
                {{ $student->formation?->NomForm ?? 'Aucune formation associée' }}
                · {{ $student->session_libelle ?? 'Session non renseignée' }}
            </p>
        </div>
        <div class="admin_page_actions">
            <a class="btn_admin_secondary" href="{{ route('Administrateur.liste-etudiants') }}">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Retour aux étudiants
            </a>
        </div>
    </div>

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-route"></i> Parcours</h2>
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Groupe</th>
                        <th>Formation</th>
                        <th>Session</th>
                        <th>Arrivée</th>
                        <th>Départ</th>
                        <th>Statut</th>
                        <th>Moyenne</th>
                        <th>Bilan du groupe</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $group)
                        @php($average = $averages->get($group->IdGroupe))
                        <tr>
                            <td><strong>{{ $group->NomGroupe }}</strong></td>
                            <td>{{ $group->formation?->NomForm ?? '—' }}</td>
                            <td>{{ $group->periodeLibelle() ?? '—' }}</td>
                            <td>{{ $group->pivot->DateDebut ? \Illuminate\Support\Carbon::parse($group->pivot->DateDebut)->format('d/m/Y') : '—' }}</td>
                            <td>{{ $group->pivot->DateFin ? \Illuminate\Support\Carbon::parse($group->pivot->DateFin)->format('d/m/Y') : '—' }}</td>
                            <td><span class="badge_status badge_info">{{ $group->pivot->DateFin ? 'Terminé' : 'Actuel' }}</span></td>
                            <td>{{ $average === null ? '—' : rtrim(rtrim(number_format((float) $average, 2, '.', ''), '0'), '.') }}</td>
                            <td>
                                @if (! $group->estTermine())
                                    —
                                @elseif ($group->pivot->Resultat === null)
                                    Aucune évaluation
                                @else
                                    {{ rtrim(rtrim(number_format((float) $group->pivot->Moyenne, 2, '.', ''), '0'), '.') }} / 20
                                    <span class="badge_status {{ $group->pivot->Resultat === 'reussi' ? 'badge_success' : 'badge_danger' }}">{{ $group->pivot->Resultat === 'reussi' ? 'Réussi' : 'Échoué' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding:2rem;text-align:center;color:#64748b;">
                                Aucun groupe pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
