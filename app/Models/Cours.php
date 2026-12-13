<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Cours extends Model
{
    use HasFactory;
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
     * Envoie le cours aux groupes choisis. Tant que le professeur du cours ne change pas,
     * les groupes qu'il ne gère plus conservent le cours.
     *
     * @param  array<int, int|string>  $groupIds
     */
    public function envoyerAuxGroupes(array $groupIds): void
    {
        if (! $this->wasChanged('MatProf')) {
            $unmanagedGroupIds = $this->groupes()
                ->whereNotIn('groupes.IdGroupe', DB::table('groupe_professeur')->where('MatProf', $this->MatProf)->select('IdGroupe'))
                ->pluck('groupes.IdGroupe')
                ->all();

            $groupIds = [...$unmanagedGroupIds, ...$groupIds];
        }

        $this->groupes()->sync($groupIds);
    }
}
