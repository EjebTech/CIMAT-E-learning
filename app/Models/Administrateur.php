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
