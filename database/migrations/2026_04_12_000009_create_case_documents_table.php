<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('case_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_case_id')->constrained('court_cases')->cascadeOnDelete();
            $table->string('document_type', 100);
            $table->string('title', 255);
            $table->string('file_name', 255);
            $table->string('mime_type', 100)->nullable();
            $table->string('nextcloud_path', 500);
            $table->string('nextcloud_share_url', 1000)->nullable();
            $table->unsignedInteger('version_number')->default(1);
            $table->boolean('is_final')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('uploaded_at')->nullable();
            $table->timestamps();

            $table->index(['court_case_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_documents');
    }
};
