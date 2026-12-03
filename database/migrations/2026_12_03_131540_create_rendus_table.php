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
        Schema::create('rendus', function (Blueprint $table) {
            $table->id('CodeRendu');
            $table->string('FichierRendu');
            $table->unsignedBigInteger('MatEtud');
            $table->unsignedBigInteger('CodeEval');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rendus');
    }
};
