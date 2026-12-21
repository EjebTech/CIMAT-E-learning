<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class AdminAccountCrudTest extends TestCase
{
    use ConnecteAdministrateur;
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

        $stored = Administrateur::firstOrFail()->MdpAdmin;
        $this->assertNotSame('clear-password', $stored);
        $this->assertTrue(Hash::check('clear-password', $stored));

        $this->get(route('Administrateur.liste-administrateurs'))
            ->assertOk()
            ->assertSee('Fatou Konan');
    }

    public function test_admin_can_update_account_fields_without_replacing_an_empty_password(): void
    {
        $admin = Administrateur::create([
            'NomAdmin' => 'Konan',
            'PrenomAdmin' => 'Fatou',
            'EmailAdmin' => 'fatou@example.test',
            'MdpAdmin' => 'existing-password',
            'RoleAdmin' => 'admin',
        ]);
        $password = $admin->MdpAdmin;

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
        $this->assertTrue(Hash::check('existing-password', $admin->MdpAdmin));
    }

    public function test_a_new_password_is_hashed_on_update(): void
    {
        $admin = $this->createAdmin('fatou@example.test', 'admin');
        $this->actingAsAdmin();

        $this->put(route('Administrateur.modifier-administrateur', $admin), $this->payload($admin, ['MdpAdmin' => 'nouveau-secret']))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nouveau-secret', $admin->fresh()->MdpAdmin));
    }

    public function test_an_unknown_role_and_a_short_password_are_refused(): void
    {
        $this->post(route('Administrateur.creer-administrateur'), [
            'NomAdmin' => 'Konan',
            'PrenomAdmin' => 'Fatou',
            'EmailAdmin' => 'fatou@example.test',
            'MdpAdmin' => '1234567',
            'RoleAdmin' => 'root',
        ])->assertSessionHasErrors([
            'MdpAdmin' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'RoleAdmin' => 'Le rôle doit être Administrateur ou Super Administrateur.',
        ]);

        $this->assertDatabaseCount('administrateurs', 0);
    }

    public function test_the_current_administrator_cannot_be_deleted(): void
    {
        $current = $this->createAdmin('courant@example.test', 'admin');
        $other = $this->createAdmin('autre@example.test', 'admin');
        $this->actingAsAdmin($current);

        $this->delete(route('Administrateur.supprimer-administrateur', $current))
            ->assertSessionHas('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        $this->delete(route('Administrateur.supprimer-administrateur', $other))->assertSessionHas('success');

        $this->assertModelExists($current);
        $this->assertModelMissing($other);
    }

    public function test_the_last_super_administrator_cannot_be_deleted_or_demoted(): void
    {
        $this->createAdmin('courant@example.test', 'admin');
        $superAdmin = $this->createAdmin('super@example.test', 'super_admin');

        $this->delete(route('Administrateur.supprimer-administrateur', $superAdmin))
            ->assertSessionHas('error', 'Impossible de supprimer le dernier super administrateur.');
        $this->put(route('Administrateur.modifier-administrateur', $superAdmin), $this->payload($superAdmin, ['RoleAdmin' => 'admin']))
            ->assertSessionHas('error', 'Impossible de retirer le rôle au dernier super administrateur.');
        $this->assertSame('super_admin', $superAdmin->fresh()->RoleAdmin);

        $this->createAdmin('second@example.test', 'super_admin');

        $this->delete(route('Administrateur.supprimer-administrateur', $superAdmin))->assertSessionHas('success');
        $this->assertModelMissing($superAdmin);
    }

    public function test_the_migration_hashes_only_passwords_still_in_clear_text(): void
    {
        $hashed = Hash::make('deja-hache');

        foreach (['clair@example.test' => 'en-clair', 'hache@example.test' => $hashed] as $email => $password) {
            DB::table('administrateurs')->insert([
                'NomAdmin' => 'Konan',
                'PrenomAdmin' => 'Fatou',
                'EmailAdmin' => $email,
                'MdpAdmin' => $password,
                'RoleAdmin' => 'admin',
            ]);
        }

        (require database_path('migrations/2026_12_13_230444_hash_existing_admin_passwords.php'))->up();

        $passwords = DB::table('administrateurs')->pluck('MdpAdmin', 'EmailAdmin');
        $this->assertTrue(Hash::check('en-clair', $passwords['clair@example.test']));
        $this->assertSame($hashed, $passwords['hache@example.test']);
    }

    private function createAdmin(string $email, string $role): Administrateur
    {
        return Administrateur::create([
            'NomAdmin' => 'Konan',
            'PrenomAdmin' => 'Fatou',
            'EmailAdmin' => $email,
            'MdpAdmin' => 'mot-de-passe',
            'RoleAdmin' => $role,
        ]);
    }

    /**
     * @param  array<string, string>  $changes
     * @return array<string, string>
     */
    private function payload(Administrateur $admin, array $changes): array
    {
        return [...$admin->only(['NomAdmin', 'PrenomAdmin', 'EmailAdmin', 'RoleAdmin']), 'MdpAdmin' => '', ...$changes];
    }
}
