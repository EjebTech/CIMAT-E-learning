<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\Etudiant;
use App\Models\Formation;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ConnecteAdministrateur;
use Tests\TestCase;

class PasswordMinimumLengthTest extends TestCase
{
    use ConnecteAdministrateur;
    use RefreshDatabase;

    private const SEVEN = 'abcdefg';

    private const EIGHT = 'abcdefgh';

    private const INITIAL = 'motdepasse-initial';

    private const MESSAGE = 'Le mot de passe doit contenir au moins 8 caractères.';

    /**
     * @return array<string, array{string}>
     */
    public static function roles(): array
    {
        return ['administrateur' => ['admin'], 'formateur' => ['teacher'], 'apprenant' => ['student']];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function profileRoles(): array
    {
        return ['formateur' => ['teacher'], 'apprenant' => ['student']];
    }

    #[DataProvider('roles')]
    public function test_creation_refuses_seven_characters_and_accepts_eight(string $role): void
    {
        [$route, $model, $field, $data] = match ($role) {
            'admin' => ['Administrateur.creer-administrateur', Administrateur::class, 'MdpAdmin', [
                'NomAdmin' => 'Konan', 'PrenomAdmin' => 'Fatou', 'EmailAdmin' => 'fatou@example.test', 'RoleAdmin' => 'admin',
            ]],
            'teacher' => ['Administrateur.creer-professeur', Professeur::class, 'MdpProf', [
                'NomProf' => 'Koné', 'PrenomProf' => 'Ali', 'EmailProf' => 'ali@example.test',
                'IdMod' => Module::create(['NomMod' => 'Accueil'])->IdMod,
            ]],
            'student' => ['Administrateur.creer-etudiant', Etudiant::class, 'MdpEtud', [
                'NomEtud' => 'Sy', 'PrenomEtud' => 'Moussa', 'EmailEtud' => 'moussa@example.test',
                'IdForm' => Formation::create(['NomForm' => 'PNC'])->IdForm,
                'SessionMois' => '01', 'SessionAnnee' => (string) now()->year,
            ]],
        };

        $this->post(route($route), [...$data, $field => self::SEVEN])
            ->assertSessionHasErrors([$field => self::MESSAGE]);
        $this->assertSame(0, $model::count());

        $this->post(route($route), [...$data, $field => self::EIGHT])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::EIGHT, $model::sole()->{$field}));
    }

    #[DataProvider('roles')]
    public function test_admin_update_refuses_seven_characters_accepts_eight_and_keeps_an_empty_password(string $role): void
    {
        [$account, $field, $data] = $this->createAccount($role);
        $this->actingAsAdmin();
        [$method, $route] = match ($role) {
            'admin' => ['put', 'Administrateur.modifier-administrateur'],
            'teacher' => ['post', 'Administrateur.modifier-professeur'],
            'student' => ['post', 'Administrateur.modifier-etudiant'],
        };

        $this->assertPasswordUpdateRules($method, route($route, $account), $account, $field, $data);
    }

    #[DataProvider('profileRoles')]
    public function test_profile_update_refuses_seven_characters_accepts_eight_and_keeps_an_empty_password(string $role): void
    {
        [$account, $field, $data] = $this->createAccount($role);
        $url = $role === 'teacher' ? $this->teacherSpace($account, '/Profil') : $this->studentSpace($account, '/Profile');

        $this->assertPasswordUpdateRules('put', $url, $account, $field, $data, profile: true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertPasswordUpdateRules(string $method, string $url, Administrateur|Professeur|Etudiant $account, string $field, array $data, bool $profile = false): void
    {
        $send = fn (string $password) => $this->{$method}($url, [...$data, $field => $password] + ($profile ? ['current_password' => self::INITIAL, "{$field}_confirmation" => $password] : []));

        $send(self::SEVEN)
            ->assertSessionHasErrors([$field => self::MESSAGE]);
        $this->assertTrue(Hash::check(self::INITIAL, $account->fresh()->{$field}));

        $this->{$method}($url, [...$data, $field => ''])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::INITIAL, $account->fresh()->{$field}));

        $send(self::EIGHT)
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::EIGHT, $account->fresh()->{$field}));
    }

    /**
     * @return array{Administrateur|Professeur|Etudiant, string, array<string, mixed>}
     */
    private function createAccount(string $role): array
    {
        if ($role === 'admin') {
            $data = ['NomAdmin' => 'Konan', 'PrenomAdmin' => 'Fatou', 'EmailAdmin' => 'fatou@example.test', 'RoleAdmin' => 'admin'];

            return [Administrateur::create([...$data, 'MdpAdmin' => self::INITIAL]), 'MdpAdmin', $data];
        }

        if ($role === 'teacher') {
            $data = [
                'NomProf' => 'Koné', 'PrenomProf' => 'Ali', 'EmailProf' => 'ali@example.test',
                'IdMod' => Module::create(['NomMod' => 'Accueil'])->IdMod,
            ];

            return [Professeur::create([...$data, 'MdpProf' => Hash::make(self::INITIAL)]), 'MdpProf', $data];
        }

        $formation = Formation::create(['NomForm' => 'PNC']);
        $data = [
            'NomEtud' => 'Sy', 'PrenomEtud' => 'Moussa', 'EmailEtud' => 'moussa@example.test',
            'IdForm' => $formation->IdForm, 'SessionInscription' => now()->format('Y-m'),
        ];
        $student = Etudiant::create([...$data, 'MdpEtud' => Hash::make(self::INITIAL)]);

        return [$student, 'MdpEtud', [...$data, 'SessionMois' => now()->format('m'), 'SessionAnnee' => now()->format('Y')]];
    }
}
