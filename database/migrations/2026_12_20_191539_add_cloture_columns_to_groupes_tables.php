<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('groupes', function (Blueprint $table) {
            $table->dateTime('TermineLe')->nullable();
        });

        Schema::table('groupe_professeur', function (Blueprint $table) {
            $table->dateTime('TermineLe')->nullable();
        });

        Schema::table('etudiant_groupe', function (Blueprint $table) {
            $table->decimal('Moyenne', 5, 2)->nullable();
            $table->string('Resultat')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('etudiant_groupe', function (Blueprint $table) {
            $table->dropColumn(['Moyenne', 'Resultat']);
        });

        Schema::table('groupe_professeur', function (Blueprint $table) {
            $table->dropColumn('TermineLe');
        });

        Schema::table('groupes', function (Blueprint $table) {
            $table->dropColumn('TermineLe');
        });
    }
};
