<table class="bulletin_entete">
    <tr>
        <td class="bulletin_marque">
            @if ($logo !== null)
                <img src="{{ $logoSource }}" alt="CIMAT" style="height: 56px;">
            @endif
            <div class="bulletin_titre">CIMAT</div>
            <div class="bulletin_sous_titre">Bulletin de notes</div>
        </td>
        <td class="bulletin_identite">
            <table>
                <tr><th>Nom</th><td>{{ $etudiant->nom }}</td></tr>
                <tr><th>Prénom</th><td>{{ $etudiant->prenom }}</td></tr>
                <tr><th>Formation</th><td>{{ $formation ?? '—' }}</td></tr>
                <tr><th>Groupe</th><td>{{ $groupe->NomGroupe }}</td></tr>
                <tr><th>Période</th><td>{{ $periode ?? '—' }}</td></tr>
                <tr><th>Clôture</th><td>{{ $dateCloture->format('d/m/Y') }}</td></tr>
            </table>
        </td>
    </tr>
</table>

@forelse ($modules as $module)
    <table class="bulletin_module">
        <thead>
            <tr>
                <th colspan="3" class="bulletin_module_titre">{{ $module['nom'] }} <span class="bulletin_formateur">Formateur : {{ $module['formateur'] ?? '—' }}</span></th>
            </tr>
            <tr>
                <th>Évaluation</th>
                <th>Type</th>
                <th class="bulletin_droite">Note /20</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($module['evaluations'] as $ligne)
                <tr>
                    <td>{{ $ligne['titre'] }}</td>
                    <td>{{ $ligne['type'] }}</td>
                    <td class="bulletin_droite">@moyenne($ligne['note'])@if ($ligne['mention']) <span class="bulletin_mention">({{ $ligne['mention'] }})</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="3">Aucune évaluation</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2">Moyenne du module</th>
                <th class="bulletin_droite">@moyenne($module['moyenne'])</th>
            </tr>
        </tfoot>
    </table>
@empty
    <p>Aucun module dans ce groupe.</p>
@endforelse

<table class="bulletin_total">
    <tr>
        <th>Moyenne générale</th>
        <td>@moyenne($moyenne) / 20</td>
        <th>Résultat</th>
        <td>{{ $resultat === 'reussi' ? 'Réussi' : ($resultat === 'echoue' ? 'Échoué' : '—') }}</td>
    </tr>
</table>
