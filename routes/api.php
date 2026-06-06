<?php

use App\Http\Controllers\Api\CaseController;
use App\Http\Controllers\Api\CaseWorkflowController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NextcloudController;
use App\Http\Controllers\Api\ReferenceController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\CaseStepController;
use App\Http\Controllers\Api\NextcloudWorkflowController;
use App\Http\Controllers\Api\CockpitController;

Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

Route::get('/cases', [CaseController::class, 'index']);
Route::post('/cases', [CaseController::class, 'store']);
Route::get('/cases/{courtCase}', [CaseController::class, 'show']);
Route::post('/cases/{courtCase}/workflow', CaseWorkflowController::class);

Route::post('/cases/{courtCase}/nextcloud/reprovision', [NextcloudController::class, 'reprovision']);
Route::post('/cases/{courtCase}/documents', [NextcloudController::class, 'registerDocument']);

Route::get('/chambers', [ReferenceController::class, 'chambers']);
Route::post('/chambers', [ReferenceController::class, 'storeChamber']);
Route::put('/chambers/{chamber}', [ReferenceController::class, 'updateChamber']);
Route::delete('/chambers/{chamber}', [ReferenceController::class, 'deleteChamber']);

Route::get('/legal-matters', [ReferenceController::class, 'legalMatters']);
Route::post('/legal-matters', [ReferenceController::class, 'storeLegalMatter']);
Route::put('/legal-matters/{legalMatter}', [ReferenceController::class, 'updateLegalMatter']);
Route::delete('/legal-matters/{legalMatter}', [ReferenceController::class, 'deleteLegalMatter']);

Route::get('/procedure-types', [ReferenceController::class, 'procedureTypes']);
Route::post('/procedure-types', [ReferenceController::class, 'storeProcedureType']);
Route::put('/procedure-types/{procedureType}', [ReferenceController::class, 'updateProcedureType']);
Route::delete('/procedure-types/{procedureType}', [ReferenceController::class, 'deleteProcedureType']);

Route::get('/users', [ReferenceController::class, 'users']);
Route::post('/users', [ReferenceController::class, 'storeUser']);
Route::put('/users/{user}', [ReferenceController::class, 'updateUser']);
Route::delete('/users/{user}', [ReferenceController::class, 'deleteUser']);

Route::get('/clerks', [ReferenceController::class, 'clerks']);
Route::get('/judges', [ReferenceController::class, 'judges']);
Route::get('/claimants', [ReferenceController::class, 'claimants']);
Route::get('/defendants', [ReferenceController::class, 'defendants']);
Route::get('/lawyers', [ReferenceController::class, 'lawyers']);

Route::post('/claimants', fn (\Illuminate\Http\Request $request, ReferenceController $controller) => $controller->storePerson($request, 'claimant'));
Route::post('/defendants', fn (\Illuminate\Http\Request $request, ReferenceController $controller) => $controller->storePerson($request, 'defendant'));
Route::post('/lawyers', fn (\Illuminate\Http\Request $request, ReferenceController $controller) => $controller->storePerson($request, 'lawyer'));

Route::put('/claimants/{person}', [ReferenceController::class, 'updatePerson']);
Route::put('/defendants/{person}', [ReferenceController::class, 'updatePerson']);
Route::put('/lawyers/{person}', [ReferenceController::class, 'updatePerson']);

Route::delete('/claimants/{person}', [ReferenceController::class, 'deletePerson']);
Route::delete('/defendants/{person}', [ReferenceController::class, 'deletePerson']);
Route::delete('/lawyers/{person}', [ReferenceController::class, 'deletePerson']);

Route::get('/cases/{courtCase}/form-state', [CaseStepController::class, 'formState']);
Route::put('/cases/{courtCase}/step/reception', [CaseStepController::class, 'updateReception']);
Route::put('/cases/{courtCase}/step/distribution', [CaseStepController::class, 'updateDistribution']);
Route::put('/cases/{courtCase}/step/instruction', [CaseStepController::class, 'updateInstruction']);
Route::put('/cases/{courtCase}/step/prosecution', [CaseStepController::class, 'updateProsecution']);
Route::put('/cases/{courtCase}/step/judgment', [CaseStepController::class, 'updateJudgment']);
Route::post('/cases/{courtCase}/transition', [CaseStepController::class, 'transition']);

Route::post('/cases/{courtCase}/nextcloud/sync-metadata', [NextcloudWorkflowController::class, 'syncCaseMetadata']);

Route::get('/cockpit/president', [CockpitController::class, 'president']);