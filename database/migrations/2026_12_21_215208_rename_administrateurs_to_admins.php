<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ancien nom de colonne => nouveau nom.
     *
     * @var array<string, string>
     */
    private array $columns = [
        'MatAdmin' => 'id',
        'NomAdmin' => 'nom',
        'PrenomAdmin' => 'prenom',
        'EmailAdmin' => 'email',
        'TelAdmin' => 'numero',
        'MdpAdmin' => 'password',
        'RoleAdmin' => 'role',
    ];

    public function up(): void
    {
        Schema::rename('administrateurs', 'admins');

        Schema::table('admins', function (Blueprint $table): void {
            foreach ($this->columns as $old => $new) {
                $table->renameColumn($old, $new);
            }
        });

        Schema::table('admins', function (Blueprint $table): void {
            $table->renameIndex('administrateurs_emailadmin_unique', 'admins_email_unique');
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->renameIndex('admins_email_unique', 'administrateurs_emailadmin_unique');
        });

        Schema::table('admins', function (Blueprint $table): void {
            foreach (array_flip($this->columns) as $current => $original) {
                $table->renameColumn($current, $original);
            }
        });

        Schema::rename('admins', 'administrateurs');
    }
};
