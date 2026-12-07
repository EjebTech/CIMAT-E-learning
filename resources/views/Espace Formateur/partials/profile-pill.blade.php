<a class="admin_profile_pill" href="{{ route('Professeur.profil') }}" title="Mon profil">
    <span class="admin_profile_avatar">{{ mb_strtoupper(mb_substr($professeur->PrenomProf, 0, 1).mb_substr($professeur->NomProf, 0, 1)) }}</span>
    <div class="admin_profile_meta">
        <strong>{{ $professeur->nom_complet }}</strong>
        <small>{{ $professeur->specialite?->NomMod ?? 'Formateur CIMAT' }}</small>
    </div>
</a>
