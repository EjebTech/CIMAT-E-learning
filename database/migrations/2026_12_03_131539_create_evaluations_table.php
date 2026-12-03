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
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id('CodeEval');
            $table->string('TitreEval');
            $table->string('TypeEval');
            $table->decimal('NoteMaxEval', total: 5, places: 2)->default(20);
            $table->text('Instructions')->nullable();
            $table->string('FichierEval')->nullable();
            $table->unsignedBigInteger('IdCours');
            $table->unsignedBigInteger('MatProf');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};
