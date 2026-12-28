<?php

namespace App\Models;

use App\Models\Concerns\HasSessionLibelle;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use App\Services\MoyenneEtudiant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Groupe extends Model
{
    use HasFactory;
    use HasSessionLibelle;
    use Searchable;
    use Trackable;

    protected $primaryKey = 'IdGroupe';

    protected $fillable = [
        'NomGroupe',
        'DescGroupe',
        'IdForm',
        'SessionInscription',
        'SessionFin',
        'TermineLe',
    ];

    public const MESSAGE_TERMINE = 'Ce groupe est terminé.';

    public const MESSAGE_PROFESSEUR_TERMINE = 'Vous avez terminé ce groupe : cette action n\'est plus possible.';

    public const MESSAGE_MODULE_CLOTURE = 'Ce module est clôturé pour ce groupe.';

    protected function casts(): array
    {
        return ['TermineLe' => 'datetime'];
    }

    /**
     * Groupe dont le mois de début (SessionInscription) est arrivé, ou sans mois de début. SessionFin est indicative et ne bloque rien.
     *
     * @param  Builder<Groupe>  $query
     */
    public function scopeDemarres(Builder $query): void
    {
        $query->where(fn (Builder $groupes) => $groupes
            ->whereNull('groupes.SessionInscription')
            ->orWhere('groupes.SessionInscription', '<=', now()->format('Y-m')));
    }

    public function estDemarre(): bool
    {
        return $this->SessionInscription === null || $this->SessionInscription <= now()->format('Y-m');
    }

    /**
     * Seule définition d'un groupe « en cours » : son mois de début est arrivé et il n'est pas terminé.
     *
     * @param  Builder<Groupe>  $query
     */
    public function scopeEnCours(Builder $query): void
    {
        $query->whereNotNull('groupes.SessionInscription')->demarres()->whereNull('groupes.TermineLe');
    }

    /**
     * Même critère que le scope enCours(), sur un groupe déjà chargé.
     */
    public function estEnCours(): bool
    {
        return $this->SessionInscription !== null && $this->estDemarre() && ! $this->estTermine();
    }

    /**
     * Période du groupe en toutes lettres : « Décembre 2026 – février 2027 », ou la seule session de début.
     */
    public function periodeLibelle(): ?string
    {
        $start = $this->session_libelle;

        if ($start === null || $this->SessionFin === null || $this->SessionFin === $this->SessionInscription) {
            return $start;
        }

        $end = Carbon::createFromFormat('!Y-m', $this->SessionFin)->locale('fr')->translatedFormat('F Y');

        return $start.' – '.$end;
    }

    /**
     * Un groupe devient inactif quand tous ses formateurs ont terminé.
     */
    public function estTermine(): bool
    {
        return $this->TermineLe !== null;
    }

    /**
     * Ce formateur a cliqué sur « Terminer » pour ce groupe (le groupe peut encore être actif).
     */
    public function professeurATermine(int $matProf): bool
    {
        return DB::table('groupe_professeur')
            ->where('IdGroupe', $this->IdGroupe)
            ->where('MatProf', $matProf)
            ->whereNotNull('TermineLe')
            ->exists();
    }

    /**
     * Le module est clôturé dans ce groupe dès que son formateur a terminé, sans attendre les autres.
     */
    public function moduleCloture(?int $idMod): bool
    {
        return $idMod !== null && DB::table('groupe_professeur')
            ->where('IdGroupe', $this->IdGroupe)
            ->where('IdMod', $idMod)
            ->whereNotNull('TermineLe')
            ->exists();
    }

    /**
     * @param  Builder<Groupe>  $query
     */
    public function scopeActifs(Builder $query): void
    {
        $query->whereNull('groupes.TermineLe');
    }

    /**
     * Formateurs ayant cliqué sur « Terminer » et nombre de formateurs affectés.
     *
     * @return array{termines: int, total: int}
     */
    public function progressionFormateurs(): array
    {
        $assignments = DB::table('groupe_professeur')->where('IdGroupe', $this->IdGroupe)->pluck('TermineLe');

        return ['termines' => $assignments->filter()->count(), 'total' => $assignments->count()];
    }

    /**
     * Le formateur peut annuler son clic : le groupe n'est pas terminé, il a cliqué, et au moins un autre formateur n'a pas encore cliqué.
     * Toujours relu en base, jamais depuis une valeur déjà chargée.
     */
    public function peutAnnulerCloture(Professeur $prof): bool
    {
        if (DB::table('groupes')->where('IdGroupe', $this->IdGroupe)->whereNotNull('TermineLe')->exists()) {
            return false;
        }

        return self::annulationPossible(
            DB::table('groupe_professeur')->where('IdGroupe', $this->IdGroupe)->get(['MatProf', 'TermineLe']),
            $prof->MatProf
        );
    }

    /**
     * Annule le clic « Terminer » du formateur sous verrou : la règle est revérifiée au moment d'écrire.
     * Les champs Moyenne et Resultat ne sont jamais touchés.
     */
    public function annulerClotureDe(Professeur $prof): bool
    {
        return DB::transaction(function () use ($prof): bool {
            $group = self::query()->lockForUpdate()->find($this->IdGroupe);

            if ($group === null || $group->estTermine()) {
                return false;
            }

            $assignments = DB::table('groupe_professeur')->where('IdGroupe', $group->IdGroupe)->lockForUpdate()->get(['MatProf', 'TermineLe']);

            if (! self::annulationPossible($assignments, $prof->MatProf)) {
                return false;
            }

            DB::table('groupe_professeur')
                ->where('IdGroupe', $group->IdGroupe)
                ->where('MatProf', $prof->MatProf)
                ->update(['TermineLe' => null]);

            return true;
        });
    }

    /**
     * Enregistre le clic « Terminer » du formateur sous verrou ; renvoie faux si le groupe est déjà terminé.
     */
    public function terminerPar(Professeur $prof): bool
    {
        return DB::transaction(function () use ($prof): bool {
            $group = self::query()->lockForUpdate()->find($this->IdGroupe);

            if ($group === null || $group->estTermine()) {
                return false;
            }

            DB::table('groupe_professeur')
                ->where('IdGroupe', $group->IdGroupe)
                ->where('MatProf', $prof->MatProf)
                ->whereNull('TermineLe')
                ->update(['TermineLe' => now()]);

            return true;
        });
    }

    /**
     * @param  Collection<int, object{MatProf: int, TermineLe: ?string}>  $assignments
     */
    private static function annulationPossible(Collection $assignments, int $matProf): bool
    {
        $own = $assignments->firstWhere('MatProf', $matProf);

        return $own !== null && $own->TermineLe !== null && $assignments->contains(fn (object $row): bool => $row->TermineLe === null);
    }

    /**
     * Clôture le groupe quand tous les formateurs affectés (au moins un) ont terminé, et fige le bilan de chaque membre actuel.
     */
    public function cloturerSiTousOntTermine(): bool
    {
        $isClosed = DB::transaction(function (): bool {
            $group = self::query()->lockForUpdate()->find($this->IdGroupe);

            if ($group === null || $group->estTermine()) {
                return false;
            }

            $assignments = DB::table('groupe_professeur')->where('IdGroupe', $group->IdGroupe)->lockForUpdate()->pluck('TermineLe');

            if ($assignments->isEmpty() || $assignments->contains(null)) {
                return false;
            }

            $group->update(['TermineLe' => now()]);

            foreach ($group->moyennesDesMembres(toutCompte: true) as $studentId => $average) {
                $group->etudiants()->updateExistingPivot($studentId, [
                    'Moyenne' => $average,
                    'Resultat' => self::resultatPour($average),
                ]);
            }

            return true;
        });

        if ($isClosed) {
            $this->refresh();
        }

        return $isClosed;
    }

    /**
     * Moyenne sur 20 de chaque membre actuel, selon la règle unique de MoyenneEtudiant (un travail non envoyé compte 0).
     *
     * @return Collection<int, float|null>
     */
    public function moyennesDesMembres(?int $moduleId = null, bool $toutCompte = false): Collection
    {
        return app(MoyenneEtudiant::class)->desMembres($this, $moduleId, $toutCompte);
    }

    /**
     * « reussi » à partir de 10 sur 20, « echoue » en dessous, rien sans moyenne.
     */
    public static function resultatPour(?float $average): ?string
    {
        if ($average === null) {
            return null;
        }

        return $average >= 10 ? 'reussi' : 'echoue';
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class, 'IdForm', 'IdForm');
    }

    public function cours(): BelongsToMany
    {
        return $this->belongsToMany(Cours::class, 'cours_groupe', 'IdGroupe', 'IdCours');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'IdGroupe', 'IdGroupe');
    }

    public function professeurs(): BelongsToMany
    {
        return $this->belongsToMany(Professeur::class, 'groupe_professeur', 'IdGroupe', 'MatProf')
            ->withPivot(['IdMod', 'TermineLe']);
    }

    public function etudiants(): BelongsToMany
    {
        return $this->belongsToMany(Etudiant::class, 'etudiant_groupe', 'IdGroupe', 'MatEtud')
            ->withPivot(['DateDebut', 'DateFin', 'Moyenne', 'Resultat']);
    }

    /**
     * Étudiants qui n'ont pas quitté le groupe.
     */
    public function etudiantsActuels(): BelongsToMany
    {
        return $this->etudiants()->wherePivotNull('DateFin');
    }

    /**
     * Sessions existantes dont le texte affiché (« mars 2027 ») ou brut (« 2027-03 ») contient le mot cherché.
     *
     * @return array<int, string>
     */
    public static function sessionsCorrespondant(string $word): array
    {
        return self::query()->whereNotNull('SessionInscription')->distinct()->pluck('SessionInscription')
            ->filter(fn (string $session) => str_contains(
                self::normaliserRecherche($session.' '.(new self(['SessionInscription' => $session]))->session_libelle),
                $word
            ))
            ->values()
            ->all();
    }
}
