<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('case_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_case_id')->constrained('court_cases')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->restrictOnDelete();
            $table->string('role', 30);
            $table->string('lawyer_name', 255)->nullable();
            $table->string('lawyer_email', 255)->nullable();
            $table->string('lawyer_phone', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['court_case_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_parties');
    }
};
