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
        Schema::create('formation_module', function (Blueprint $table) {
            $table->unsignedBigInteger('IdForm');
            $table->unsignedBigInteger('IdMod');
            $table->primary(['IdForm', 'IdMod']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formation_module');
    }
};
