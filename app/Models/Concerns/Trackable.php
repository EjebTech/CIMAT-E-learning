<?php

namespace App\Models\Concerns;

/**
 * Garde la trace de l'utilisateur qui crée ou modifie un enregistrement.
 */
trait Trackable
{
    /**
     * Appelée automatiquement par Eloquent au démarrage du modèle,
     * grâce à la convention « boot » + nom du trait.
     */
    protected static function bootTrackable(): void
    {
        // Avant l'insertion : enregistre l'auteur de la création.
        static::creating(function ($model) {
            $model->user_id = static::utilisateurCourant();
        });

        // Avant la mise à jour : enregistre l'auteur de la modification.
        static::updating(function ($model) {
            $model->user_id = static::utilisateurCourant();
        });
    }

    protected static function utilisateurCourant(): int
    {
        // Utilisateur provisoire : à remplacer par Auth::id() quand l'authentification existera.
        return 1;
    }
}
