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
        Schema::create('etudiant_groupe', function (Blueprint $table) {
            $table->unsignedBigInteger('MatEtud');
            $table->unsignedBigInteger('IdGroupe');
            $table->date('DateDebut');
            $table->date('DateFin')->nullable();
            $table->primary(['MatEtud', 'IdGroupe']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('etudiant_groupe');
    }
};
