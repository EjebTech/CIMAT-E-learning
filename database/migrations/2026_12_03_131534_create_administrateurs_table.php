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
        Schema::create('administrateurs', function (Blueprint $table) {
            $table->id('MatAdmin');
            $table->string('FNameAdmin');
            $table->string('LNameAdmin');
            $table->string('EmailAdmin')->unique();
            $table->string('PhoneAdmin')->nullable();
            $table->string('PasswordAdmin');
            $table->string('StatusAdmin')->nullable();
            $table->string('RoleAdmin')->default('admin');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('administrateurs');
    }
};
