<?php

namespace Database\Seeders;

use App\Models\Evaluation;
use App\Models\Professeur;

class ContenuEnseignementSeeder extends EnseignementSeeder
{
    /**
     * Donne à chaque professeur quatre cours et quatre devoirs ou exercices dans sa matière,
     * répartis entre ses groupes.
     */
    public function run(): void
    {
        $contents = $this->contents();

        foreach (Professeur::query()->with(['specialite', 'groupes'])->get() as $professeur) {
            $content = $contents[$professeur->specialite?->NomMod] ?? null;

            if ($content === null) {
                continue;
            }

            $groupIds = $professeur->groupes->pluck('IdGroupe')->values();
            $courses = [];

            foreach ($content['cours'] as $courseData) {
                $courses[] = $this->createCourse($professeur, $professeur->specialite, $courseData);
            }

            foreach ($content['evaluations'] as $index => [$titre, $type, $note, $consignes]) {
                Evaluation::firstOrCreate(
                    ['TitreEval' => $titre, 'MatProf' => $professeur->MatProf],
                    [
                        'TypeEval' => $type,
                        'NoteMaxEval' => $note,
                        'Instructions' => $consignes,
                        'IdCours' => $courses[$index % count($courses)]->IdCours,
                        'IdGroupe' => $groupIds->isEmpty() ? null : $groupIds[$index % $groupIds->count()],
                    ]
                );
            }
        }
    }

    /**
     * @return array<string, array{cours: array<int, array<string, mixed>>, evaluations: array<int, array{string, string, int, string}>}>
     */
    private function contents(): array
    {
        return [
            'Anglais' => [
                'cours' => [
                    ['titre' => 'Anglais : les temps du passé', 'type' => 'pdf', 'description' => 'Prétérit simple, présent parfait et plus-que-parfait.'],
                    ['titre' => 'Anglais : compréhension orale', 'type' => 'video', 'description' => 'Exercices d’écoute à partir de dialogues aéroportuaires.', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
                    ['titre' => 'Anglais : rédiger un e-mail professionnel', 'type' => 'pdf', 'description' => 'Structure, formules de politesse et ton professionnel.'],
                    ['titre' => 'Anglais : phrases clés du service client', 'type' => 'pdf', 'description' => 'Expressions utiles pour renseigner et rassurer un passager.'],
                ],
                'evaluations' => [
                    ['Exercice : conjugaison au prétérit', 'exercice', 20, 'Conjuguez les verbes entre parenthèses.'],
                    ['Devoir : rédiger un e-mail de réclamation', 'devoir', 20, 'Répondez à un passager mécontent en 120 mots.'],
                    ['Exercice : compréhension orale', 'exercice', 10, 'Répondez aux questions sur l’enregistrement.'],
                    ['Devoir : jeu de rôle au comptoir', 'devoir', 20, 'Rédigez le dialogue d’un enregistrement de bagages.'],
                ],
            ],
            'Informatique' => [
                'cours' => [
                    ['titre' => 'Informatique : traitement de texte', 'type' => 'pdf', 'description' => 'Mise en forme, styles et sommaires automatiques.'],
                    ['titre' => 'Informatique : formules du tableur', 'type' => 'video', 'description' => 'Somme, moyenne, conditions et références.', 'url' => 'https://www.youtube.com/watch?v=3JZ_D3ELwOQ'],
                    ['titre' => 'Informatique : présentations efficaces', 'type' => 'pdf', 'description' => 'Concevoir un diaporama clair et professionnel.'],
                    ['titre' => 'Informatique : sécurité et bonnes pratiques', 'type' => 'pdf', 'description' => 'Mots de passe, sauvegardes et vigilance face au phishing.'],
                ],
                'evaluations' => [
                    ['Exercice : mise en forme d’un rapport', 'exercice', 20, 'Appliquez les styles demandés au document fourni.'],
                    ['Devoir : budget avec formules', 'devoir', 20, 'Construisez un budget mensuel avec formules.'],
                    ['Exercice : diaporama de présentation', 'exercice', 20, 'Créez un diaporama de cinq diapositives.'],
                    ['Devoir : charte informatique', 'devoir', 20, 'Rédigez dix règles de bonne conduite numérique.'],
                ],
            ],
            'Billetterie' => [
                'cours' => [
                    ['titre' => 'Billetterie : lecture d’un billet électronique', 'type' => 'pdf', 'description' => 'Champs d’un billet, statuts de coupons et validité.'],
                    ['titre' => 'Billetterie : réservation et émission', 'type' => 'video', 'description' => 'Étapes d’une réservation jusqu’à l’émission.', 'url' => 'https://www.youtube.com/watch?v=9bZkp7q19f0'],
                    ['titre' => 'Billetterie : modifications et remboursements', 'type' => 'pdf', 'description' => 'Conditions de changement, d’annulation et de remboursement.'],
                    ['titre' => 'Billetterie : codes villes et compagnies', 'type' => 'pdf', 'description' => 'Codes IATA des villes, aéroports et compagnies.'],
                ],
                'evaluations' => [
                    ['Exercice : lecture d’un billet', 'exercice', 10, 'Relevez les informations demandées sur le billet.'],
                    ['Devoir : dossier de remboursement', 'devoir', 20, 'Traitez le remboursement d’un billet non utilisé.'],
                    ['Exercice : codes villes', 'exercice', 20, 'Associez chaque code à sa ville.'],
                    ['Devoir : itinéraire multi-villes', 'devoir', 20, 'Proposez un itinéraire et décrivez les étapes d’émission.'],
                ],
            ],
            'PNC' => [
                'cours' => [
                    ['titre' => 'PNC : accueil et embarquement', 'type' => 'pdf', 'description' => 'Accueil des passagers et gestion de l’embarquement.'],
                    ['titre' => 'PNC : démonstration de sécurité', 'type' => 'video', 'description' => 'Gestes et annonces de la démonstration en cabine.', 'url' => 'https://www.youtube.com/watch?v=kJQP7kiw5Fk'],
                    ['titre' => 'PNC : présentation et savoir-être', 'type' => 'pdf', 'description' => 'Tenue, posture et communication.'],
                    ['titre' => 'PNC : service des repas et boissons', 'type' => 'pdf', 'description' => 'Organisation du service et gestion du chariot.'],
                ],
                'evaluations' => [
                    ['Exercice : accueil d’un passager', 'exercice', 20, 'Simulez l’accueil d’un passager à l’embarquement.'],
                    ['Devoir : fiche de démonstration de sécurité', 'devoir', 20, 'Rédigez les étapes de la démonstration.'],
                    ['Exercice : posture professionnelle', 'exercice', 10, 'Identifiez les bonnes et mauvaises pratiques.'],
                    ['Devoir : organisation d’un service repas', 'devoir', 20, 'Planifiez le service pour une cabine de 120 passagers.'],
                ],
            ],
            'Tarification' => [
                'cours' => [
                    ['titre' => 'Tarification : bases et vocabulaire', 'type' => 'pdf', 'description' => 'Tarif de base, taxes, surcharges et règles d’application.'],
                    ['titre' => 'Tarification : classes de réservation', 'type' => 'video', 'description' => 'Classes de réservation et conditions tarifaires.', 'url' => 'https://www.youtube.com/watch?v=kJQP7kiw5Fk'],
                    ['titre' => 'Tarification : calcul d’un aller-retour', 'type' => 'pdf', 'description' => 'Méthode de calcul pas à pas.'],
                    ['titre' => 'Tarification : taxes et conversions de devises', 'type' => 'pdf', 'description' => 'Taxes aéroportuaires et taux de change.'],
                ],
                'evaluations' => [
                    ['Exercice : vocabulaire tarifaire', 'exercice', 10, 'Associez chaque terme à sa définition.'],
                    ['Devoir : tarif aller-retour', 'devoir', 20, 'Calculez le tarif d’un aller-retour avec taxes.'],
                    ['Exercice : conversion de devises', 'exercice', 20, 'Convertissez les tarifs proposés.'],
                    ['Devoir : tarif multi-segments', 'devoir', 20, 'Construisez le tarif d’un voyage à trois segments.'],
                ],
            ],
        ];
    }
}
