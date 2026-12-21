<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreerAdministrateurCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_super_administrator_with_a_hashed_password(): void
    {
        $this->artisan('cimat:creer-admin', ['email' => 'premier@example.test', '--nom' => 'Dupont', '--prenom' => 'Marie'])
            ->expectsQuestion('Mot de passe (8 caractères minimum)', 'un-bon-mot-de-passe')
            ->expectsOutputToContain('créé avec le rôle super administrateur')
            ->assertSuccessful();

        $admin = Administrateur::sole();
        $this->assertSame('super_admin', $admin->RoleAdmin);
        $this->assertSame('Dupont', $admin->NomAdmin);
        $this->assertTrue(Hash::check('un-bon-mot-de-passe', $admin->MdpAdmin));
    }

    public function test_it_refuses_an_email_already_used(): void
    {
        Administrateur::create(['NomAdmin' => 'A', 'PrenomAdmin' => 'B', 'EmailAdmin' => 'pris@example.test', 'MdpAdmin' => 'secret1234']);

        $this->artisan('cimat:creer-admin', ['email' => 'pris@example.test'])
            ->expectsOutputToContain('déjà utilisée')
            ->assertFailed();

        $this->assertSame(1, Administrateur::count());
    }

    public function test_it_refuses_a_password_that_is_too_short(): void
    {
        $this->artisan('cimat:creer-admin', ['email' => 'court@example.test'])
            ->expectsQuestion('Mot de passe (8 caractères minimum)', 'court')
            ->expectsOutputToContain('au moins 8 caractères')
            ->assertFailed();

        $this->assertSame(0, Administrateur::count());
    }
}
