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
        Schema::create('corrections', function (Blueprint $table) {
            $table->id('CodeCorrection');
            $table->decimal('Note', total: 5, places: 2);
            $table->text('Commentaire')->nullable();
            $table->unsignedBigInteger('CodeRendu');
            $table->unsignedBigInteger('MatProf');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('corrections');
    }
};
