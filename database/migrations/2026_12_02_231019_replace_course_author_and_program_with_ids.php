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
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedBigInteger('MatTeacher')->nullable();
            $table->unsignedBigInteger('IdFormation')->nullable();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['AuthorCourse', 'ProgramCourse']);
        });
    }

    /**
     * Restore the old text columns. Their original values cannot be reconstructed from numeric IDs.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('AuthorCourse')->nullable();
            $table->string('ProgramCourse')->nullable();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['MatTeacher', 'IdFormation']);
        });
    }
};
