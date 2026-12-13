<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('etudiants', function (Blueprint $table) {
            $table->foreignId('IdForm')
                ->nullable()
                ->constrained('formations', 'IdForm')
                ->restrictOnDelete();
            $table->string('SessionInscription', 7)->nullable();
        });

        $this->backfillExistingStudents();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('etudiants', function (Blueprint $table) {
            $table->dropForeign(['IdForm']);
            $table->dropColumn(['IdForm', 'SessionInscription']);
        });
    }

    /**
     * Reprend la formation du premier groupe et le mois de création des étudiants existants.
     */
    private function backfillExistingStudents(): void
    {
        DB::table('etudiants')->orderBy('MatEtud')->chunkById(200, function ($students) {
            foreach ($students as $student) {
                $formationId = DB::table('etudiant_groupe')
                    ->join('groupes', 'groupes.IdGroupe', '=', 'etudiant_groupe.IdGroupe')
                    ->where('etudiant_groupe.MatEtud', $student->MatEtud)
                    ->orderBy('etudiant_groupe.DateDebut')
                    ->orderBy('etudiant_groupe.IdGroupe')
                    ->value('groupes.IdForm');

                DB::table('etudiants')->where('MatEtud', $student->MatEtud)->update([
                    'IdForm' => $formationId,
                    'SessionInscription' => $student->created_at ? Carbon::parse($student->created_at)->format('Y-m') : null,
                ]);
            }
        }, 'MatEtud');
    }
};
