@php
    $group = $card['group'];
    $period = $group->periodeLibelle();
    $groupLabel = $group->NomGroupe.($period ? ' · '.$period : '');
@endphp
<div class="info_stat">
    @if ($card['finished'])
        <p>Résultat du groupe {{ $groupLabel }}</p>
        @if ($card['result'] === null)
            <p class="stat_num">Aucune évaluation</p>
            @if ($avecBulletin ?? false)
                <a class="btn_bulletin" href="{{ route('Etudiant.bulletins.voir', ['group' => $group]) }}"><i class="fa-solid fa-file-lines"></i> Voir mon bulletin</a>
            @endif
        @else
            <p class="stat_num">@moyenne($card['finalAverage']) / 20
                <span class="badge_status {{ $card['result'] === 'reussi' ? 'badge_success' : 'badge_danger' }}">{{ $card['result'] === 'reussi' ? 'Réussi' : 'Échoué' }}</span>
            </p>
            @if ($avecBulletin ?? false)
                <a class="btn_bulletin" href="{{ route('Etudiant.bulletins.voir', ['group' => $group]) }}"><i class="fa-solid fa-file-lines"></i> Voir mon bulletin</a>
            @endif
            <p class="stat_period neutral">Résultat final : toutes les évaluations comptent, une évaluation non rendue compte 0.</p>
        @endif
    @else
        <p>Moyenne actuelle</p>
        <p class="stat_num">@moyenne($card['average'])</p>
        <p class="stat_period neutral">{{ $groupLabel }}</p>
        <p class="stat_period neutral">Les travaux non rendus dont l'échéance est dépassée comptent 0.</p>
    @endif
</div>
