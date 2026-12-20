<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cours extends Model
{
    use HasFactory;
    use Searchable;
    use Trackable;

    protected $primaryKey = 'IdCours';

    protected $fillable = [
        'TitreCours',
        'DescCours',
        'TypeCours',
        'FichierCours',
        'UrlCours',
        'IdMod',
        'MatProf',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'IdMod', 'IdMod');
    }

    public function professeur(): BelongsTo
    {
        return $this->belongsTo(Professeur::class, 'MatProf', 'MatProf');
    }

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'cours_groupe', 'IdCours', 'IdGroupe');
    }

    /**
     * Le cours est envoyé à un groupe terminé ; avec $tousLesGroupes, seulement quand tous ses groupes le sont.
     */
    public function estLieAUnGroupeTermine(bool $tousLesGroupes = false): bool
    {
        $groups = $this->relationLoaded('groupes') ? $this->groupes : $this->groupes()->get();

        if ($groups->isEmpty()) {
            return false;
        }

        return $tousLesGroupes
            ? $groups->every(fn (Groupe $group): bool => $group->estTermine())
            : $groups->contains(fn (Groupe $group): bool => $group->estTermine());
    }

    /**
     * Envoie le cours aux groupes choisis. Tant que le professeur du cours ne change pas,
     * les groupes qu'il ne gère plus, ou qui sont terminés, conservent le cours.
     *
     * @param  array<int, int|string>  $groupIds
     */
    public function envoyerAuxGroupes(array $groupIds): void
    {
        if (! $this->wasChanged('MatProf')) {
            $managedGroupIds = Professeur::find($this->MatProf)?->groupesDeSonModule()->modelKeys() ?? [];
            // Les groupes terminés gardent le cours : on ne peut plus le leur retirer.
            $unmanagedGroupIds = $this->groupes()
                ->where(fn ($query) => $query->whereNotIn('groupes.IdGroupe', $managedGroupIds)->orWhereNotNull('groupes.TermineLe'))
                ->pluck('groupes.IdGroupe')
                ->all();

            $groupIds = [...$unmanagedGroupIds, ...$groupIds];
        }

        $this->groupes()->sync($groupIds);
    }
}
