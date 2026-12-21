<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Administrateur extends Authenticatable
{
    use Searchable;
    use Trackable;

    protected $table = 'admins';

    protected $primaryKey = 'id';

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'numero',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public const ROLE_SUPER_ADMIN = 'super_admin';

    /**
     * « Super Admin » pour le rôle super_admin, « Admin » pour tout autre rôle.
     */
    public function libelleRole(): string
    {
        return $this->role === self::ROLE_SUPER_ADMIN ? 'Super Admin' : 'Admin';
    }

    /**
     * « Prénom Nom (Rôle) », tel qu'affiché dans l'en-tête.
     */
    public function nomAffiche(): string
    {
        return "{$this->prenom} {$this->nom} ({$this->libelleRole()})";
    }

    /**
     * Première lettre du prénom et du nom, en majuscules.
     */
    public function initiales(): string
    {
        return mb_strtoupper(mb_substr((string) $this->prenom, 0, 1).mb_substr((string) $this->nom, 0, 1));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'DerniereConnexion' => 'datetime',
        ];
    }
}
