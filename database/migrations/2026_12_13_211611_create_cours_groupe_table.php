<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cours_groupe', function (Blueprint $table) {
            $table->unsignedBigInteger('IdCours');
            $table->unsignedBigInteger('IdGroupe');
            $table->primary(['IdCours', 'IdGroupe']);
        });

        // Groupes que le professeur de chaque cours gère aujourd'hui.
        DB::table('cours_groupe')->insertOrIgnoreUsing(
            ['IdCours', 'IdGroupe'],
            DB::table('cours')
                ->join('groupe_professeur', 'groupe_professeur.MatProf', '=', 'cours.MatProf')
                ->select('cours.IdCours', 'groupe_professeur.IdGroupe')
        );

        // Cours publiés avant que leur professeur soit remplacé : les étudiants les voient encore.
        DB::table('cours_groupe')->insertOrIgnoreUsing(
            ['IdCours', 'IdGroupe'],
            DB::table('cours')
                ->join('groupe_professeur_historique', fn (JoinClause $join) => $join
                    ->on('groupe_professeur_historique.MatProf', '=', 'cours.MatProf')
                    ->on('cours.created_at', '<=', 'groupe_professeur_historique.DateFin'))
                ->join('groupes', 'groupes.IdGroupe', '=', 'groupe_professeur_historique.IdGroupe')
                ->select('cours.IdCours', 'groupes.IdGroupe')
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cours_groupe');
    }
};
