<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('administrateurs')->get(['MatAdmin', 'MdpAdmin'])
            ->filter(fn (object $admin) => Hash::info($admin->MdpAdmin)['algoName'] === 'unknown')
            ->each(fn (object $admin) => DB::table('administrateurs')
                ->where('MatAdmin', $admin->MatAdmin)
                ->update(['MdpAdmin' => Hash::make($admin->MdpAdmin)]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Un mot de passe haché ne peut pas être remis en clair.
    }
};
