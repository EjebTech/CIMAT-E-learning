<?php

use Illuminate\Database\Migrations\Migration;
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
        Schema::table('groupes', function (Blueprint $table) {
            $table->string('SessionInscription', 7)->nullable();
        });

        Schema::table('groupe_professeur', function (Blueprint $table) {
            $table->unsignedBigInteger('IdMod')->nullable();
        });

        $this->backfillTeacherModules();

        Schema::table('groupe_professeur', function (Blueprint $table) {
            $table->unique(['IdGroupe', 'IdMod']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('groupe_professeur', function (Blueprint $table) {
            $table->dropUnique(['IdGroupe', 'IdMod']);
            $table->dropColumn('IdMod');
        });

        Schema::table('groupes', function (Blueprint $table) {
            $table->dropColumn('SessionInscription');
        });
    }

    /**
     * Renseigne le module d'après la spécialité du professeur. Quand un groupe compte plusieurs
     * professeurs d'une même spécialité, seul le premier la reçoit (index unique).
     */
    private function backfillTeacherModules(): void
    {
        $assignments = DB::table('groupe_professeur')
            ->join('professeurs', 'professeurs.MatProf', '=', 'groupe_professeur.MatProf')
            ->whereNotNull('professeurs.IdMod')
            ->orderBy('groupe_professeur.IdGroupe')
            ->orderBy('groupe_professeur.MatProf')
            ->get(['groupe_professeur.IdGroupe', 'groupe_professeur.MatProf', 'professeurs.IdMod'])
            ->unique(fn (object $assignment): string => "{$assignment->IdGroupe}-{$assignment->IdMod}");

        foreach ($assignments as $assignment) {
            DB::table('groupe_professeur')
                ->where('IdGroupe', $assignment->IdGroupe)
                ->where('MatProf', $assignment->MatProf)
                ->update(['IdMod' => $assignment->IdMod]);
        }
    }
};
