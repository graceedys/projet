<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('roles')->insert([
            ['code' => 'admin', 'name' => 'Administrateur', 'description' => 'Administration technique', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'registry', 'name' => 'Greffe', 'description' => 'Gestion du greffe', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'president', 'name' => 'Premier Président', 'description' => 'Distribution et supervision', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'judge', 'name' => 'Magistrat', 'description' => 'Instruction et jugement', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'prosecution', 'name' => 'Parquet', 'description' => 'Avis et conclusions', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('chambers')->insert([
            ['code' => 'CIV1', 'name' => 'Première chambre civile', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'CIV2', 'name' => 'Deuxième chambre civile', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'ADM', 'name' => 'Chambre administrative', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'PEN', 'name' => 'Chambre pénale', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'COM', 'name' => 'Chambre commerciale', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'SOC', 'name' => 'Chambre sociale', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('legal_matters')->insert([
            ['code' => 'CIVIL', 'name' => 'Civile', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'ADMIN', 'name' => 'Administrative', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'PENAL', 'name' => 'Pénale', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'SOCIAL', 'name' => 'Sociale', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'COMMERCIAL', 'name' => 'Commerciale', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('procedure_types')->insert([
            ['code' => 'CASSATION', 'name' => 'Pourvoi en cassation', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'ANNULATION', 'name' => 'Recours en annulation', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'RETRACTATION', 'name' => 'Pourvoi en rétractation', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'REVISION', 'name' => 'Demande en révision', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'RECUSATION', 'name' => 'Demande de récusation', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        DB::table('procedure_types')->truncate();
        DB::table('legal_matters')->truncate();
        DB::table('chambers')->truncate();
        DB::table('roles')->truncate();
    }
};
