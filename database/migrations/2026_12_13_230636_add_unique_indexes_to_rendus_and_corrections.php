<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Output\ConsoleOutput;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $submissions = $this->removeDuplicateSubmissions();
            $corrections = $this->removeDuplicateCorrections();

            if (! app()->runningUnitTests()) {
                (new ConsoleOutput)->writeln("Doublons retirés : {$submissions} rendu(s), {$corrections} correction(s).");
            }
        });

        Schema::table('rendus', function (Blueprint $table) {
            $table->unique(['MatEtud', 'CodeEval']);
        });

        Schema::table('corrections', function (Blueprint $table) {
            $table->unique('CodeRendu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rendus', function (Blueprint $table) {
            $table->dropUnique(['MatEtud', 'CodeEval']);
        });

        Schema::table('corrections', function (Blueprint $table) {
            $table->dropUnique(['CodeRendu']);
        });
    }

    /**
     * Garde le rendu le plus récent de chaque étudiant et évaluation ; les fichiers restent sur le disque.
     * Les corrections des rendus retirés sont rattachées au rendu conservé.
     */
    private function removeDuplicateSubmissions(): int
    {
        $removed = 0;
        $duplicates = DB::table('rendus')->select('MatEtud', 'CodeEval')
            ->groupBy('MatEtud', 'CodeEval')->havingRaw('COUNT(*) > 1')->get();

        foreach ($duplicates as $duplicate) {
            $ids = DB::table('rendus')
                ->where('MatEtud', $duplicate->MatEtud)
                ->where('CodeEval', $duplicate->CodeEval)
                ->orderByDesc('created_at')->orderByDesc('CodeRendu')
                ->pluck('CodeRendu');
            $keptId = $ids->shift();

            DB::table('corrections')->whereIn('CodeRendu', $ids)->update(['CodeRendu' => $keptId]);
            $removed += DB::table('rendus')->whereIn('CodeRendu', $ids)->delete();
        }

        return $removed;
    }

    /**
     * Garde la correction la plus récente de chaque rendu.
     */
    private function removeDuplicateCorrections(): int
    {
        $removed = 0;
        $duplicates = DB::table('corrections')->select('CodeRendu')
            ->groupBy('CodeRendu')->havingRaw('COUNT(*) > 1')->pluck('CodeRendu');

        foreach ($duplicates as $submissionId) {
            $ids = DB::table('corrections')
                ->where('CodeRendu', $submissionId)
                ->orderByDesc('updated_at')->orderByDesc('CodeCorrection')
                ->pluck('CodeCorrection');
            $ids->shift();

            $removed += DB::table('corrections')->whereIn('CodeCorrection', $ids)->delete();
        }

        return $removed;
    }
};
