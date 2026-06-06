<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CourtCaseListController;
use App\Http\Controllers\CourtCaseDetailController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'profile.menu'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/court-cases', [CourtCaseListController::class, 'index'])->name('court-cases.index');
    Route::get('/court-cases/export/excel', [CourtCaseListController::class, 'exportExcel'])->name('court-cases.export.excel');
    Route::get('/court-cases/export/pdf', [CourtCaseListController::class, 'exportPdf'])->name('court-cases.export.pdf');
    Route::get('/court-cases/{courtCase}', [CourtCaseDetailController::class, 'show'])->name('court-cases.show');

    Route::post('/court-cases/{courtCase}/workflow/assign-judge', [WorkflowController::class, 'assignJudge'])->name('court-cases.workflow.assign-judge');
    Route::post('/court-cases/{courtCase}/workflow/submit-report', [WorkflowController::class, 'submitReport'])->name('court-cases.workflow.submit-report');
    Route::post('/court-cases/{courtCase}/workflow/send-to-prosecution', [WorkflowController::class, 'sendToProsecution'])->name('court-cases.workflow.send-to-prosecution');
    Route::post('/court-cases/{courtCase}/workflow/register-opinion', [WorkflowController::class, 'registerOpinion'])->name('court-cases.workflow.register-opinion');
    Route::post('/court-cases/{courtCase}/workflow/schedule-hearing', [WorkflowController::class, 'scheduleHearing'])->name('court-cases.workflow.schedule-hearing');
    Route::post('/court-cases/{courtCase}/workflow/render-decision', [WorkflowController::class, 'renderDecision'])->name('court-cases.workflow.render-decision');
    Route::post('/court-cases/{courtCase}/workflow/close', [WorkflowController::class, 'close'])->name('court-cases.workflow.close');
});
