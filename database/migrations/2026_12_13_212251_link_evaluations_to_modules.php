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
        Schema::table('evaluations', function (Blueprint $table) {
            $table->foreignId('IdMod')->nullable()->constrained('modules', 'IdMod')->restrictOnDelete();
        });

        // Chaque évaluation reprend le module de son cours.
        DB::table('evaluations')->update([
            'IdMod' => DB::raw('(select modules.IdMod from cours inner join modules on modules.IdMod = cours.IdMod where cours.IdCours = evaluations.IdCours)'),
        ]);

        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn('IdCours');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->unsignedBigInteger('IdCours')->nullable();
            $table->dropConstrainedForeignId('IdMod');
        });
    }
};
