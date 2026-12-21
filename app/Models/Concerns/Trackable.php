<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;

/**
 * Garde la trace de l'utilisateur connecté qui crée ou modifie un enregistrement.
 */
trait Trackable
{
    /**
     * Guard => type d'auteur enregistré (clés de la carte morphMap).
     *
     * @var array<string, string>
     */
    private static array $typesDAuteur = [
        'admin' => 'administrateur',
        'prof' => 'professeur',
        'etudiant' => 'etudiant',
    ];

    /**
     * Colonnes dont la seule modification ne change pas l'auteur (connexion, jeton « se souvenir de moi »).
     *
     * @var list<string>
     */
    private static array $colonnesSansAuteur = ['remember_token', 'DerniereConnexion', 'updated_at'];

    /**
     * Appelée automatiquement par Eloquent au démarrage du modèle,
     * grâce à la convention « boot » + nom du trait.
     */
    protected static function bootTrackable(): void
    {
        // Avant l'insertion : enregistre l'auteur de la création.
        static::creating(function ($model) {
            static::enregistrerAuteur($model);
        });

        // Avant la mise à jour : enregistre l'auteur de la modification.
        static::updating(function ($model) {
            if (array_diff(array_keys($model->getDirty()), self::$colonnesSansAuteur) === []) {
                return;
            }

            static::enregistrerAuteur($model);
        });
    }

    /**
     * Auteur de la dernière création ou modification.
     *
     * @return MorphTo<Model, $this>
     */
    public function auteur(): MorphTo
    {
        return $this->morphTo('auteur', 'user_type', 'user_id');
    }

    private static function enregistrerAuteur($model): void
    {
        [$type, $id] = static::auteurCourant();

        $model->user_id = $id;
        $model->user_type = $type;
    }

    /**
     * Identité du compte connecté ; sans utilisateur (console, seeders), l'administrateur 1 comme avant.
     *
     * @return array{string, int}
     */
    protected static function auteurCourant(): array
    {
        $guards = array_unique([Auth::getDefaultDriver(), ...array_keys(self::$typesDAuteur)]);

        foreach ($guards as $guard) {
            if (isset(self::$typesDAuteur[$guard]) && Auth::guard($guard)->hasUser()) {
                return [self::$typesDAuteur[$guard], (int) Auth::guard($guard)->id()];
            }
        }

        return ['administrateur', 1];
    }
}
