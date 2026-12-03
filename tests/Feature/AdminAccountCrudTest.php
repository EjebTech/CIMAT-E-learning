<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_account_with_the_current_column_names(): void
    {
        $response = $this->post(route('Administrateur.creer-administrateur'), [
            'NomAdmin' => 'Konan',
            'PrenomAdmin' => 'Fatou',
            'EmailAdmin' => 'fatou@example.test',
            'TelAdmin' => '+22500000000',
            'MdpAdmin' => 'clear-password',
            'RoleAdmin' => 'admin',
        ]);

        $response->assertRedirect(route('Administrateur.liste-administrateurs'));
        $this->assertDatabaseHas('administrateurs', [
            'NomAdmin' => 'Konan',
            'PrenomAdmin' => 'Fatou',
            'EmailAdmin' => 'fatou@example.test',
            'TelAdmin' => '+22500000000',
            'RoleAdmin' => 'admin',
        ]);

        $this->get(route('Administrateur.liste-administrateurs'))
            ->assertOk()
            ->assertSee('Fatou Konan');
    }

    public function test_admin_can_update_account_fields_without_replacing_an_empty_password(): void
    {
        $password = Hash::make('existing-password');
        $admin = Administrateur::create([
            'NomAdmin' => 'Konan',
            'PrenomAdmin' => 'Fatou',
            'EmailAdmin' => 'fatou@example.test',
            'MdpAdmin' => $password,
            'RoleAdmin' => 'admin',
        ]);

        $response = $this->put(route('Administrateur.modifier-administrateur', $admin), [
            'NomAdmin' => 'Traore',
            'PrenomAdmin' => 'Awa',
            'EmailAdmin' => 'fatou@example.test',
            'TelAdmin' => '+22511111111',
            'MdpAdmin' => '',
            'RoleAdmin' => 'super_admin',
        ]);

        $response->assertRedirect(route('Administrateur.liste-administrateurs'));
        $admin->refresh();

        $this->assertSame('Traore', $admin->NomAdmin);
        $this->assertSame('Awa', $admin->PrenomAdmin);
        $this->assertSame('+22511111111', $admin->TelAdmin);
        $this->assertSame('super_admin', $admin->RoleAdmin);
        $this->assertSame($password, $admin->MdpAdmin);
    }
}
