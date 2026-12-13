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
        Schema::table('corrections', function (Blueprint $table) {
            $table->unsignedBigInteger('MatProf')->nullable()->change();
            $table->unsignedBigInteger('MatAdmin')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Les corrections de l'administration reprennent le professeur de l'évaluation, MatProf redevenant obligatoire.
        DB::table('corrections')->whereNull('MatProf')->update([
            'MatProf' => DB::raw('(select evaluations.MatProf from rendus inner join evaluations on evaluations.CodeEval = rendus.CodeEval where rendus.CodeRendu = corrections.CodeRendu)'),
        ]);

        Schema::table('corrections', function (Blueprint $table) {
            $table->unsignedBigInteger('MatProf')->nullable(false)->change();
            $table->dropColumn('MatAdmin');
        });
    }
};
