<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('court_cases', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_number');
            $table->unsignedSmallInteger('year');
            $table->string('case_number', 30)->unique();
            $table->string('registry_number', 50)->nullable();
            $table->dateTime('received_at');
            $table->foreignId('procedure_type_id')->constrained('procedure_types')->restrictOnDelete();
            $table->foreignId('legal_matter_id')->constrained('legal_matters')->restrictOnDelete();
            $table->foreignId('chamber_id')->nullable()->constrained('chambers')->nullOnDelete();
            $table->text('subject');
            $table->text('challenged_decision_summary')->nullable();
            $table->string('source_court_name', 255)->nullable();
            $table->string('status', 80)->index();
            $table->dateTime('distribution_date')->nullable();
            $table->unsignedTinyInteger('judgment_deadline_months')->nullable();
            $table->date('target_judgment_date')->nullable();
            $table->foreignId('reporting_judge_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reporting_judge_assigned_at')->nullable();
            $table->foreignId('prosecutor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('prosecutor_assigned_at')->nullable();
            $table->dateTime('request_notified_at')->nullable();
            $table->dateTime('response_memo_received_at')->nullable();
            $table->dateTime('response_memo_notified_at')->nullable();
            $table->dateTime('report_finalized_at')->nullable();
            $table->dateTime('draft_decision_finalized_at')->nullable();
            $table->dateTime('sent_to_prosecution_at')->nullable();
            $table->dateTime('prosecution_opinion_finalized_at')->nullable();
            $table->dateTime('returned_to_registry_at')->nullable();
            $table->dateTime('hearing_date')->nullable();
            $table->dateTime('deliberation_date')->nullable();
            $table->dateTime('decision_rendered_at')->nullable();
            $table->string('decision_registry_number', 50)->nullable();
            $table->text('decision_summary')->nullable();
            $table->dateTime('decision_signed_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->string('nextcloud_folder_path', 500)->nullable();
            $table->string('nextcloud_share_url', 1000)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['year', 'order_number']);
            $table->index(['chamber_id', 'status']);
            $table->index(['reporting_judge_user_id', 'status']);
            $table->index(['prosecutor_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('court_cases');
    }
};
