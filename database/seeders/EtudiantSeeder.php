<?php

namespace Database\Seeders;

use App\Models\Etudiant;
use App\Models\Groupe;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EtudiantSeeder extends Seeder
{
    /**
     * Ajoute des étudiants répartis dans les groupes existants.
     */
    public function run(): void
    {
        $groups = Groupe::query()->orderBy('IdGroupe')->get();

        if ($groups->isEmpty()) {
            return;
        }

        foreach ($this->students() as $index => [$prenom, $nom, $email, $tel]) {
            $group = $groups[$index % $groups->count()];

            $etudiant = Etudiant::firstOrCreate(
                ['EmailEtud' => $email],
                [
                    'NomEtud' => $nom,
                    'PrenomEtud' => $prenom,
                    'TelEtud' => $tel,
                    'MdpEtud' => Hash::make('password123'),
                    'IdForm' => $group->IdForm,
                    'SessionInscription' => now()->format('Y-m'),
                ]
            );

            if ($etudiant->groupes()->doesntExist()) {
                $etudiant->groupes()->attach($group->IdGroupe, ['DateDebut' => now()->toDateString()]);
            }
        }
    }

    /**
     * @return array<int, array{string, string, string, string}>
     */
    private function students(): array
    {
        return [
            ['Aya', 'Kouassi', 'aya.kouassi@cimat.test', '+225 07 01 01 01 01'],
            ['Yannick', 'Bamba', 'yannick.bamba@cimat.test', '+225 05 02 02 02 02'],
            ['Mariam', 'Ouattara', 'mariam.ouattara@cimat.test', '+225 01 03 03 03 03'],
            ['Serge', 'N’Guessan', 'serge.nguessan@cimat.test', '+225 07 04 04 04 04'],
            ['Nadège', 'Aka', 'nadege.aka@cimat.test', '+225 05 05 05 05 05'],
            ['Cédric', 'Soro', 'cedric.soro@cimat.test', '+225 01 06 06 06 06'],
            ['Estelle', 'Tano', 'estelle.tano@cimat.test', '+225 07 07 07 07 07'],
            ['Moussa', 'Sylla', 'moussa.sylla@cimat.test', '+225 05 08 08 08 08'],
            ['Larissa', 'Gnahoré', 'larissa.gnahore@cimat.test', '+225 01 09 09 09 09'],
            ['Habib', 'Cissé', 'habib.cisse@cimat.test', '+225 07 10 10 10 10'],
            ['Prisca', 'Dago', 'prisca.dago@cimat.test', '+225 05 11 11 11 11'],
            ['Landry', 'Zadi', 'landry.zadi@cimat.test', '+225 01 12 12 12 12'],
        ];
    }
}
