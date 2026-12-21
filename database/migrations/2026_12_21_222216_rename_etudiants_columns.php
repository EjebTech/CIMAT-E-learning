<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ancien nom de colonne => nouveau nom.
     *
     * @var array<string, string>
     */
    private array $columns = [
        'MatEtud' => 'id',
        'NomEtud' => 'nom',
        'PrenomEtud' => 'prenom',
        'EmailEtud' => 'email',
        'TelEtud' => 'tel',
        'MdpEtud' => 'password',
        'IdForm' => 'formation_id',
    ];

    /**
     * SQLite (tests) ne sait pas supprimer ni nommer une clé étrangère : elle suit seule le renommage de la colonne.
     */
    private function gereLesClesEtrangeres(): bool
    {
        return Schema::getConnection()->getDriverName() !== 'sqlite';
    }

    public function up(): void
    {
        if ($this->gereLesClesEtrangeres()) {
            Schema::table('etudiants', function (Blueprint $table): void {
                $table->dropForeign('etudiants_idform_foreign');
            });
        }

        Schema::table('etudiants', function (Blueprint $table): void {
            foreach ($this->columns as $old => $new) {
                $table->renameColumn($old, $new);
            }
        });

        Schema::table('etudiants', function (Blueprint $table): void {
            $table->renameIndex('etudiants_emailetud_unique', 'etudiants_email_unique');

            if ($this->gereLesClesEtrangeres()) {
                $table->renameIndex('etudiants_idform_foreign', 'etudiants_formation_id_foreign');
            }
        });

        if ($this->gereLesClesEtrangeres()) {
            Schema::table('etudiants', function (Blueprint $table): void {
                $table->foreign('formation_id', 'etudiants_formation_id_foreign')->references('IdForm')->on('formations')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if ($this->gereLesClesEtrangeres()) {
            Schema::table('etudiants', function (Blueprint $table): void {
                $table->dropForeign('etudiants_formation_id_foreign');
            });
        }

        Schema::table('etudiants', function (Blueprint $table): void {
            $table->renameIndex('etudiants_email_unique', 'etudiants_emailetud_unique');

            if ($this->gereLesClesEtrangeres()) {
                $table->renameIndex('etudiants_formation_id_foreign', 'etudiants_idform_foreign');
            }
        });

        Schema::table('etudiants', function (Blueprint $table): void {
            foreach (array_flip($this->columns) as $current => $original) {
                $table->renameColumn($current, $original);
            }
        });

        if ($this->gereLesClesEtrangeres()) {
            Schema::table('etudiants', function (Blueprint $table): void {
                $table->foreign('IdForm', 'etudiants_idform_foreign')->references('IdForm')->on('formations')->restrictOnDelete();
            });
        }
    }
};
