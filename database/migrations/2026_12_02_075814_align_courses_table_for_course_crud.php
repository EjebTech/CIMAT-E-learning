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
        if (! Schema::hasTable('courses')) {
            Schema::create('courses', function (Blueprint $table) {
                $table->id('IdCourse');
                $table->string('TitleCourse');
                $table->string('DescCourse');
                $table->string('TypeCourse');
                $table->string('FileCourse')->nullable();
                $table->string('UrlCourse')->nullable();
                $table->string('AuthorCourse')->nullable();
                $table->string('ProgramCourse')->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'DescCourse')) {
                $table->string('DescCourse')->default('');
            }
            if (! Schema::hasColumn('courses', 'TypeCourse')) {
                $table->string('TypeCourse')->default('pdf');
            }
            if (! Schema::hasColumn('courses', 'FileCourse')) {
                $table->string('FileCourse')->nullable();
            }
            if (! Schema::hasColumn('courses', 'UrlCourse')) {
                $table->string('UrlCourse')->nullable();
            }
            if (! Schema::hasColumn('courses', 'AuthorCourse')) {
                $table->string('AuthorCourse')->nullable();
            }
            if (! Schema::hasColumn('courses', 'ProgramCourse')) {
                $table->string('ProgramCourse')->nullable();
            }
        });

        if (Schema::hasColumn('courses', 'PdfCourse')) {
            DB::table('courses')
                ->where('PdfCourse', '!=', '')
                ->update([
                    'TypeCourse' => 'pdf',
                    'FileCourse' => DB::raw('PdfCourse'),
                ]);
        }

        if (Schema::hasColumn('courses', 'VideoCourse')) {
            DB::table('courses')
                ->where('VideoCourse', '!=', '')
                ->update([
                    'TypeCourse' => 'video',
                    'FileCourse' => DB::raw('VideoCourse'),
                ]);
        }

        Schema::table('courses', function (Blueprint $table) {
            foreach (['DurationCourse', 'PictureCourse', 'PdfCourse', 'VideoCourse', 'IdMod', 'MatTeacher'] as $column) {
                if (Schema::hasColumn('courses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('courses')) {
            return;
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->string('DurationCourse')->nullable();
            $table->string('PictureCourse')->nullable();
            $table->string('PdfCourse')->nullable();
            $table->string('VideoCourse')->nullable();
            $table->integer('IdMod')->nullable();
            $table->integer('MatTeacher')->nullable();
        });

        DB::table('courses')
            ->where('TypeCourse', 'pdf')
            ->update(['PdfCourse' => DB::raw('FileCourse')]);

        DB::table('courses')
            ->where('TypeCourse', 'video')
            ->update(['VideoCourse' => DB::raw('FileCourse')]);

        Schema::table('courses', function (Blueprint $table) {
            foreach (['TypeCourse', 'FileCourse', 'UrlCourse', 'AuthorCourse', 'ProgramCourse'] as $column) {
                if (Schema::hasColumn('courses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
