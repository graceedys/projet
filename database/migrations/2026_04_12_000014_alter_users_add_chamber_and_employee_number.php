<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('chamber_id')->nullable()->after('role_id')->constrained('chambers')->nullOnDelete();
            $table->string('employee_number', 50)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chamber_id');
            $table->dropColumn('employee_number');
        });
    }
};
