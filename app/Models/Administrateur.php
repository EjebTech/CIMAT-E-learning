<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Administrateur extends Authenticatable
{
    use Searchable;
    use Trackable;

    protected $primaryKey = 'MatAdmin';

    protected $fillable = [
        'NomAdmin',
        'PrenomAdmin',
        'EmailAdmin',
        'TelAdmin',
        'MdpAdmin',
        'RoleAdmin',
    ];

    protected $hidden = [
        'MdpAdmin',
        'remember_token',
    ];

    public function getAuthPassword(): string
    {
        return $this->MdpAdmin;
    }

    public function getAuthPasswordName(): string
    {
        return 'MdpAdmin';
    }

    public const ROLE_SUPER_ADMIN = 'super_admin';

    /**
     * « Super Admin » pour le rôle super_admin, « Admin » pour tout autre rôle.
     */
    public function libelleRole(): string
    {
        return $this->RoleAdmin === self::ROLE_SUPER_ADMIN ? 'Super Admin' : 'Admin';
    }

    /**
     * « Prénom Nom (Rôle) », tel qu'affiché dans l'en-tête.
     */
    public function nomAffiche(): string
    {
        return "{$this->PrenomAdmin} {$this->NomAdmin} ({$this->libelleRole()})";
    }

    /**
     * Première lettre du prénom et du nom, en majuscules.
     */
    public function initiales(): string
    {
        return mb_strtoupper(mb_substr((string) $this->PrenomAdmin, 0, 1).mb_substr((string) $this->NomAdmin, 0, 1));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'MdpAdmin' => 'hashed',
            'DerniereConnexion' => 'datetime',
        ];
    }
}
