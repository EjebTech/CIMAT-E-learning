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
        Schema::create('cours', function (Blueprint $table) {
            $table->id('IdCours');
            $table->string('TitreCours');
            $table->text('DescCours')->nullable();
            $table->string('TypeCours');
            $table->string('FichierCours')->nullable();
            $table->string('UrlCours')->nullable();
            $table->unsignedBigInteger('IdMod');
            $table->unsignedBigInteger('MatProf');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cours');
    }
};
