<?php

namespace App\Models;

use App\Models\Concerns\HasSessionLibelle;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

class Etudiant extends Authenticatable
{
    use HasFactory;
    use HasSessionLibelle;
    use Searchable;
    use Trackable;

    protected $primaryKey = 'MatEtud';

    protected $fillable = [
        'NomEtud',
        'PrenomEtud',
        'EmailEtud',
        'TelEtud',
        'MdpEtud',
        'IdForm',
        'SessionInscription',
    ];

    protected $hidden = [
        'MdpEtud',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['DerniereConnexion' => 'datetime'];
    }

    public function getAuthPassword(): string
    {
        return $this->MdpEtud;
    }

    public function getAuthPasswordName(): string
    {
        return 'MdpEtud';
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class, 'IdForm', 'IdForm');
    }

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'etudiant_groupe', 'MatEtud', 'IdGroupe')
            ->withPivot(['DateDebut', 'DateFin', 'Moyenne', 'Resultat']);
    }

    /**
     * Groupes actuels qui ne sont pas terminés : les seuls où l'étudiant suit les cours et rend des travaux.
     */
    public function groupesActifs(): BelongsToMany
    {
        return $this->groupesActuels()->whereNull('groupes.TermineLe');
    }

    /**
     * A réussi un groupe de cette formation (résultat enregistré à la clôture).
     */
    public function aReussiFormation(?int $formationId): bool
    {
        return $formationId !== null && $this->groupes()->where('groupes.IdForm', $formationId)->wherePivot('Resultat', 'reussi')->exists();
    }

    /**
     * A échoué dans un groupe de cette formation et de cette session, même s'il l'a quitté depuis.
     */
    public function aEchoueSession(?int $formationId, ?string $session): bool
    {
        return $formationId !== null && $session !== null
            && $this->groupes()->where('groupes.IdForm', $formationId)->where('groupes.SessionInscription', $session)->wherePivot('Resultat', 'echoue')->exists();
    }

    public function messageDejaReussi(): string
    {
        return "{$this->PrenomEtud} {$this->NomEtud} a déjà réussi cette formation.";
    }

    public function messageEchecSession(string $session): string
    {
        $label = mb_strtolower(Carbon::createFromFormat('!Y-m', $session)->locale('fr')->translatedFormat('F Y'));

        return "{$this->PrenomEtud} {$this->NomEtud} a échoué à la session {$label} de cette formation : il/elle doit rejoindre une autre session.";
    }

    /**
     * Étudiants qui n'ont réussi aucun groupe de la formation (la leur par défaut).
     *
     * @param  Builder<Etudiant>  $query
     */
    public function scopeSansReussite(Builder $query, ?int $formationId = null): void
    {
        $query->whereDoesntHave('groupes', function (Builder $groups) use ($formationId): void {
            $formationId === null
                ? $groups->whereColumn('groupes.IdForm', 'etudiants.IdForm')
                : $groups->where('groupes.IdForm', $formationId);
            $groups->where('etudiant_groupe.Resultat', 'reussi');
        });
    }

    /**
     * Groupes que l'étudiant n'a pas quittés.
     */
    public function groupesActuels(): BelongsToMany
    {
        return $this->groupes()->wherePivotNull('DateFin');
    }

    /**
     * Dernier jour où l'étudiant peut encore intégrer un groupe : la fin du mois d'inscription, un an plus tard.
     */
    public function dateLimiteValidite(): ?Carbon
    {
        if ($this->SessionInscription === null) {
            return null;
        }

        return Carbon::createFromFormat('!Y-m', $this->SessionInscription)->addMonthsNoOverflow(12)->endOfMonth();
    }

    /**
     * Sans session d'inscription, le délai d'un an ne s'applique pas.
     */
    public function estDansValidite(?Carbon $date = null): bool
    {
        $limit = $this->dateLimiteValidite();

        return $limit === null || ($date ?? now())->lessThanOrEqualTo($limit);
    }

    /**
     * Même règle que estDansValidite(), en SQL : le mois d'inscription ne remonte pas à plus de 12 mois.
     *
     * @param  Builder<Etudiant>  $query
     */
    public function scopeDansValidite(Builder $query, ?Carbon $date = null): void
    {
        $oldestSession = ($date ?? now())->copy()->subMonthsNoOverflow(12)->format('Y-m');

        $query->where(fn (Builder $sessions) => $sessions
            ->whereNull('etudiants.SessionInscription')
            ->orWhere('etudiants.SessionInscription', '>=', $oldestSession));
    }

    public function messageValidite(): string
    {
        $since = mb_strtolower($this->session_libelle);
        $until = mb_strtolower(ucfirst($this->dateLimiteValidite()->locale('fr')->translatedFormat('F Y')));

        return "{$this->PrenomEtud} {$this->NomEtud} est inscrit(e) depuis {$since} : son délai d’un an pour intégrer un groupe est dépassé (jusqu’en {$until}).";
    }

    /**
     * Groupe actuel incompatible avec la session : même session, ou session absente d'un côté ou de l'autre.
     */
    public function groupeEnConflit(?string $session, ?int $groupeIgnore = null): ?Groupe
    {
        return $this->groupesActuels()->where(self::conflitDeSession($session, $groupeIgnore))->first();
    }

    public function aUnConflitDeSession(?string $session, ?int $groupeIgnore = null): bool
    {
        return $this->groupeEnConflit($session, $groupeIgnore) !== null;
    }

    public function messageDeConflit(Groupe $groupe): string
    {
        return "{$this->PrenomEtud} {$this->NomEtud} est déjà dans le groupe « {$groupe->NomGroupe} » sur la même période.";
    }

    public function messageDejaAffecte(Groupe $groupe): string
    {
        return "{$this->PrenomEtud} {$this->NomEtud} est déjà dans le groupe « {$groupe->NomGroupe} » : utilisez « Déplacer » depuis ce groupe.";
    }

    /**
     * Condition sur les groupes actuels d'un étudiant qui empêchent de rejoindre un groupe de cette session.
     */
    private static function conflitDeSession(?string $session, ?int $groupeIgnore): Closure
    {
        return function (Builder|BelongsToMany $query) use ($session, $groupeIgnore): void {
            if ($groupeIgnore !== null) {
                $query->where('groupes.IdGroupe', '!=', $groupeIgnore);
            }

            if ($session !== null) {
                $query->where(fn (Builder $sessions) => $sessions
                    ->where('groupes.SessionInscription', $session)
                    ->orWhereNull('groupes.SessionInscription'));
            }
        };
    }
}
