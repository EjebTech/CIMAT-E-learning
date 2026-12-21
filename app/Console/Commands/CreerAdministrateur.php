<?php

namespace App\Console\Commands;

use App\Models\Administrateur;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('cimat:creer-admin {email : Adresse e-mail du compte} {--nom= : Nom de famille} {--prenom= : Prénom}')]
#[Description('Crée un administrateur avec le rôle le plus élevé (super administrateur)')]
class CreerAdministrateur extends Command
{
    private const ROLE_LE_PLUS_ELEVE = 'super_admin';

    private const LONGUEUR_MINIMALE_MOT_DE_PASSE = 8;

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->components->error('L’adresse e-mail est invalide.');

            return self::FAILURE;
        }

        if (Administrateur::query()->where('EmailAdmin', $email)->exists()) {
            $this->components->error('Cette adresse e-mail est déjà utilisée par un administrateur.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Mot de passe (8 caractères minimum)');

        if (mb_strlen($password) < self::LONGUEUR_MINIMALE_MOT_DE_PASSE) {
            $this->components->error('Le mot de passe doit contenir au moins '.self::LONGUEUR_MINIMALE_MOT_DE_PASSE.' caractères.');

            return self::FAILURE;
        }

        Administrateur::create([
            'NomAdmin' => $this->option('nom') ?: 'Administrateur',
            'PrenomAdmin' => $this->option('prenom') ?: 'Principal',
            'EmailAdmin' => $email,
            'MdpAdmin' => $password,
            'RoleAdmin' => self::ROLE_LE_PLUS_ELEVE,
        ]);

        $this->components->info("Administrateur {$email} créé avec le rôle super administrateur.");

        return self::SUCCESS;
    }
}
