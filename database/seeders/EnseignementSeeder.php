<?php

namespace Database\Seeders;

use App\Models\Cours;
use App\Models\Evaluation;
use App\Models\Groupe;
use App\Models\Module;
use App\Models\Professeur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class EnseignementSeeder extends Seeder
{
    /**
     * Ajoute des professeurs avec leur spécialité, leurs groupes, leurs cours et leurs devoirs.
     */
    public function run(): void
    {
        $groupes = Groupe::query()->orderBy('IdGroupe')->get();

        foreach ($this->teachers() as $teacherData) {
            $module = Module::firstOrCreate(['NomMod' => $teacherData['module']]);

            $professeur = Professeur::firstOrCreate(
                ['EmailProf' => $teacherData['email']],
                [
                    'NomProf' => $teacherData['nom'],
                    'PrenomProf' => $teacherData['prenom'],
                    'TelProf' => $teacherData['tel'],
                    'MdpProf' => Hash::make('password123'),
                    'IdMod' => $module->IdMod,
                ]
            );

            $professeur->groupes()->syncWithoutDetaching(
                $groupes->whereIn('IdGroupe', $teacherData['groupes'])->pluck('IdGroupe')->all()
            );

            foreach ($teacherData['cours'] as $courseData) {
                $this->createCourse($professeur, $module, $courseData);

                foreach ($courseData['evaluations'] as $evaluationData) {
                    Evaluation::firstOrCreate(
                        ['TitreEval' => $evaluationData['titre'], 'IdMod' => $module->IdMod],
                        [
                            'TypeEval' => $evaluationData['type'],
                            'Instructions' => $evaluationData['consignes'],
                            'DateEcheance' => now()->addMonth(),
                            'MatProf' => $professeur->MatProf,
                            'IdGroupe' => $professeur->groupes()->orderBy('groupes.IdGroupe')->value('groupes.IdGroupe'),
                        ]
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $courseData
     */
    protected function createCourse(Professeur $professeur, Module $module, array $courseData): Cours
    {
        $attributes = [
            'DescCours' => $courseData['description'],
            'TypeCours' => $courseData['type'],
            'IdMod' => $module->IdMod,
        ];

        if ($courseData['type'] === 'pdf') {
            $path = 'courses/pdf/'.str($courseData['titre'])->slug().'.pdf';
            Storage::disk('public')->put($path, $this->buildPdf($courseData['titre'], $courseData['description']));
            $attributes['FichierCours'] = $path;
        } else {
            $attributes['UrlCours'] = $courseData['url'];
        }

        $course = Cours::firstOrCreate(
            ['TitreCours' => $courseData['titre'], 'MatProf' => $professeur->MatProf],
            $attributes
        );

        if ($course->wasRecentlyCreated) {
            $course->groupes()->attach($professeur->groupes()->pluck('groupes.IdGroupe')->all());
        }

        return $course;
    }

    protected function buildPdf(string $title, string $text): string
    {
        $escape = fn (string $value) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], mb_convert_encoding($value, 'ISO-8859-1', 'UTF-8'));
        $stream = "BT /F1 18 Tf 72 740 Td ({$escape($title)}) Tj 0 -28 Td /F1 12 Tf ({$escape($text)}) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function teachers(): array
    {
        return [
            [
                'nom' => 'Diallo', 'prenom' => 'Awa', 'email' => 'awa.diallo@cimat.test', 'tel' => '+225 07 11 22 33 44',
                'module' => 'Anglais', 'groupes' => [1, 2],
                'cours' => [
                    [
                        'titre' => 'Anglais aéronautique : vocabulaire de base', 'type' => 'pdf',
                        'description' => 'Vocabulaire essentiel pour les échanges avec les passagers et les équipages.',
                        'evaluations' => [
                            ['titre' => 'Quiz : vocabulaire de cabine', 'type' => 'exercice', 'consignes' => 'Répondez aux 20 questions de vocabulaire.'],
                            ['titre' => 'Rédaction : accueillir un passager en anglais', 'type' => 'devoir', 'consignes' => 'Rédigez un dialogue d’accueil de 150 mots.'],
                        ],
                    ],
                    [
                        'titre' => 'Prononciation et annonces à bord', 'type' => 'video',
                        'description' => 'Travail de la prononciation pour les annonces en vol.',
                        'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        'evaluations' => [],
                    ],
                ],
            ],
            [
                'nom' => 'Yao', 'prenom' => 'Kouadio', 'email' => 'kouadio.yao@cimat.test', 'tel' => '+225 05 22 33 44 55',
                'module' => 'Informatique', 'groupes' => [1],
                'cours' => [
                    [
                        'titre' => 'Bureautique : traitement de texte', 'type' => 'pdf',
                        'description' => 'Mise en forme, styles et sommaires automatiques.',
                        'evaluations' => [
                            ['titre' => 'Exercice : mise en page d’un courrier', 'type' => 'exercice', 'consignes' => 'Reproduisez le courrier modèle.'],
                        ],
                    ],
                    [
                        'titre' => 'Tableur : formules essentielles', 'type' => 'video',
                        'description' => 'Somme, moyenne, conditions et références.',
                        'url' => 'https://www.youtube.com/watch?v=3JZ_D3ELwOQ',
                        'evaluations' => [
                            ['titre' => 'Devoir : budget mensuel', 'type' => 'devoir', 'consignes' => 'Construisez un budget avec formules.'],
                        ],
                    ],
                ],
            ],
            [
                'nom' => 'Traoré', 'prenom' => 'Fatou', 'email' => 'fatou.traore@cimat.test', 'tel' => '+225 01 33 44 55 66',
                'module' => 'Billetterie', 'groupes' => [1],
                'cours' => [
                    [
                        'titre' => 'Billetterie : codes IATA et tarification', 'type' => 'pdf',
                        'description' => 'Codes aéroports, compagnies et construction d’un tarif.',
                        'evaluations' => [
                            ['titre' => 'Devoir : construction d’un tarif aller-retour', 'type' => 'devoir', 'consignes' => 'Calculez le tarif d’un aller-retour Abidjan – Paris.'],
                            ['titre' => 'Quiz : codes IATA', 'type' => 'exercice', 'consignes' => 'Associez chaque code à son aéroport.'],
                        ],
                    ],
                ],
            ],
            [
                'nom' => 'Koné', 'prenom' => 'Ibrahim', 'email' => 'ibrahim.kone@cimat.test', 'tel' => '+225 07 44 55 66 77',
                'module' => 'PNC', 'groupes' => [2],
                'cours' => [
                    [
                        'titre' => 'Service à bord et relation passager', 'type' => 'pdf',
                        'description' => 'Étapes du service, posture et communication.',
                        'evaluations' => [
                            ['titre' => 'Mise en situation : service d’un repas', 'type' => 'exercice', 'consignes' => 'Décrivez les étapes du service repas.'],
                        ],
                    ],
                    [
                        'titre' => 'Gestion des situations difficiles', 'type' => 'video',
                        'description' => 'Prévention et gestion des conflits en cabine.',
                        'url' => 'https://www.youtube.com/watch?v=9bZkp7q19f0',
                        'evaluations' => [
                            ['titre' => 'Étude de cas : passager indiscipliné', 'type' => 'devoir', 'consignes' => 'Analysez la situation et proposez une conduite à tenir.'],
                        ],
                    ],
                ],
            ],
            [
                'nom' => 'Coulibaly', 'prenom' => 'Marie', 'email' => 'marie.coulibaly@cimat.test', 'tel' => '+225 05 55 66 77 88',
                'module' => 'Tarification', 'groupes' => [1, 2],
                'cours' => [
                    [
                        'titre' => 'Tarification aérienne : construction d’un tarif', 'type' => 'pdf',
                        'description' => 'Règles de tarification, taxes et calcul d’un tarif de bout en bout.',
                        'evaluations' => [
                            ['titre' => 'Exercice : calcul de taxes aéroportuaires', 'type' => 'exercice', 'consignes' => 'Calculez les taxes de trois itinéraires.'],
                            ['titre' => 'Devoir : tarif multi-segments', 'type' => 'devoir', 'consignes' => 'Construisez le tarif d’un voyage à trois segments.'],
                        ],
                    ],
                    [
                        'titre' => 'Tarification : classes de réservation', 'type' => 'video',
                        'description' => 'Classes de réservation et conditions tarifaires.',
                        'url' => 'https://www.youtube.com/watch?v=kJQP7kiw5Fk',
                        'evaluations' => [],
                    ],
                ],
            ],
        ];
    }
}
