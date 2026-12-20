<?php

namespace App\Models;

use App\Models\Concerns\HasSessionLibelle;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

class Etudiant extends Model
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
    ];

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class, 'IdForm', 'IdForm');
    }

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'etudiant_groupe', 'MatEtud', 'IdGroupe')
            ->withPivot(['DateDebut', 'DateFin']);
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
