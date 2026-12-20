<div class="profile_student">
    <a class="image" href="{{ route('Etudiant.profil') }}" title="Mon profil" style="display:flex;align-items:center;justify-content:center;background:var(--color-primary);color:#fff;font-weight:700;text-decoration:none;">
        {{ mb_strtoupper(mb_substr($etudiant->PrenomEtud, 0, 1).mb_substr($etudiant->NomEtud, 0, 1)) }}
    </a>
    <div class="name">
        <p>{{ $etudiant->PrenomEtud }} {{ $etudiant->NomEtud }}</p>
        <p>{{ $etudiant->groupesActuels->map(fn ($groupe) => $groupe->NomGroupe.($groupe->estTermine() ? ' (Terminé)' : ''))->join(', ') ?: 'Aucun groupe' }}</p>
    </div>
</div>
