<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables dont les modèles utilisent le trait Trackable.
     *
     * @var list<string>
     */
    private array $trackedTables = [
        'formations',
        'modules',
        'groupes',
        'cours',
        'evaluations',
        'rendus',
        'corrections',
        'professeurs',
        'etudiants',
        'administrateurs',
    ];

    /**
     * @var list<string>
     */
    private array $accountTables = ['administrateurs', 'professeurs', 'etudiants'];

    public function up(): void
    {
        foreach ($this->trackedTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('user_type', 20)->nullable();
            });

            // Jusqu'ici user_id valait 1 : l'administrateur provisoire.
            DB::table($tableName)->update(['user_type' => 'administrateur']);
        }

        foreach ($this->accountTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dateTime('DerniereConnexion')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->trackedTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('user_type');
            });
        }

        foreach ($this->accountTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('DerniereConnexion');
            });
        }
    }
};
