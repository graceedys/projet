<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('court_cases', function (Blueprint $table) {
            if (!Schema::hasColumn('court_cases', 'claimant_lawyer_id')) $table->unsignedBigInteger('claimant_lawyer_id')->nullable()->after('registry_number');
            if (!Schema::hasColumn('court_cases', 'defendant_lawyer_id')) $table->unsignedBigInteger('defendant_lawyer_id')->nullable()->after('claimant_lawyer_id');
            if (!Schema::hasColumn('court_cases', 'report_completed')) $table->boolean('report_completed')->default(false)->after('response_memo_notified_at');
            if (!Schema::hasColumn('court_cases', 'draft_decision_completed')) $table->boolean('draft_decision_completed')->default(false)->after('report_finalized_at');
            if (!Schema::hasColumn('court_cases', 'prosecution_opinion_completed')) $table->boolean('prosecution_opinion_completed')->default(false)->after('prosecutor_assigned_at');
            if (!Schema::hasColumn('court_cases', 'decision_rendered_flag')) $table->boolean('decision_rendered_flag')->default(false)->after('deliberation_date');
            if (!Schema::hasColumn('court_cases', 'decision_signed_flag')) $table->boolean('decision_signed_flag')->default(false)->after('decision_rendered_at');
        });
    }

    public function down(): void
    {
        Schema::table('court_cases', function (Blueprint $table) {
            foreach (['claimant_lawyer_id','defendant_lawyer_id','report_completed','draft_decision_completed','prosecution_opinion_completed','decision_rendered_flag','decision_signed_flag'] as $column) {
                if (Schema::hasColumn('court_cases', $column)) $table->dropColumn($column);
            }
        });
    }
};
