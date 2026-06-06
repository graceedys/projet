<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\SimpleAuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\CourtCaseListController;
use App\Http\Controllers\Api\CourtCaseDetailController;
use App\Http\Controllers\Api\CourtCaseCreateController;
use App\Http\Controllers\Api\ClerkWorkflowController;
use App\Http\Controllers\Api\ClerkWorkflowFormController;
use App\Http\Controllers\Api\WebReferenceController;
use App\Http\Controllers\Api\ChamberWebController;
use App\Http\Controllers\Api\LegalMatterWebController;
use App\Http\Controllers\Api\ProcedureTypeWebController;
use App\Http\Controllers\Api\UserWebController;
use App\Http\Controllers\Api\PersonWebController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\AuditTrailController;
use Illuminate\Support\Facades\Auth;

Route::get('/raw-cookie-test', function () {
    return response('raw cookie ok')
        ->withHeaders([
            'Set-Cookie' => 'raw_test_cookie=ok; Path=/; SameSite=Lax',
        ]);
});

//Route::middleware('web')->group(function () {

    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [SimpleAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [SimpleAuthController::class, 'login'])->name('login.post');
    });

    Route::get('/password/reset', function () {
        return view('auth.reset-password', [
            'request' => request(),
        ]);
    })->middleware('auth:web')->name('password.request');


    Route::get('/dev-cookie', function (Request $request) {
        session(['test' => 'Laravel OK']);

        return response()->json([
            'session_id' => session()->getId(),
            'auth_check' => auth()->check(),
            'user' => auth()->user(),
            'session' => session('test'),
            'all' => session()->all(),
        ]);
    });

    Route::post('/logout', [SimpleAuthController::class, 'logout'])
        ->middleware('auth:web')
        ->name('logout');

    /*
|--------------------------------------------------------------------------
| Routes sécurisées
|--------------------------------------------------------------------------
*/

Route::middleware('auth:web')->group(function () {

    Route::post('/logout', [SimpleAuthController::class, 'logout'])
        ->name('logout');

    Route::get('/', fn () => redirect()->route('dashboard'));


    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:admin,president,chamber_president,registry,judge,prosecution')
        ->name('dashboard');

    Route::get('/api/dashboard/summary', [DashboardController::class, 'summary'])
        ->middleware('role:admin,president,chamber_president,registry,judge,prosecution')
        ->name('dashboard.summary');


    /*
    |--------------------------------------------------------------------------
    | Audit + Administration
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,president')->group(function () {

        Route::get('/audit-trail', [AuditTrailController::class, 'index'])
            ->name('audit.index');

        Route::get('/references', [WebReferenceController::class, 'index'])
            ->name('references.index');

        Route::resource('references/chambers', ChamberWebController::class)
            ->names('references.chambers');

        Route::resource('references/legal-matters', LegalMatterWebController::class)
            ->names('references.legal-matters');

        Route::resource('references/procedure-types', ProcedureTypeWebController::class)
            ->names('references.procedure-types');

        Route::resource('references/users', UserWebController::class)
            ->names('references.users');

        Route::resource('references/persons', PersonWebController::class)
            ->names('references.persons');
    });


    /*
    |--------------------------------------------------------------------------
    | Liste + détail dossiers
    |--------------------------------------------------------------------------
    */

    Route::get('/court-cases', [CourtCaseListController::class, 'index'])
        ->name('court-cases.index');

    Route::get('/court-cases/export/excel', [CourtCaseListController::class, 'exportExcel'])
        ->name('court-cases.export.excel');

    Route::get('/court-cases/export/pdf', [CourtCaseListController::class, 'exportPdf'])
        ->name('court-cases.export.pdf');



    /*
    |--------------------------------------------------------------------------
    | Création + Greffe
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,president,registry,chamber_president')->group(function () {

        Route::get('/court-cases/create', [CourtCaseCreateController::class, 'create'])
            ->name('court-cases.create');

        Route::post('/court-cases', [CourtCaseCreateController::class, 'store'])
            ->name('court-cases.store');


        Route::get('/court-cases/{courtCase}/workflow/reception/form', [ClerkWorkflowFormController::class, 'reception'])
            ->name('court-cases.workflow.reception.form');

        Route::get('/court-cases/{courtCase}/workflow/distribution/form', [ClerkWorkflowFormController::class, 'distribution'])
            ->name('court-cases.workflow.distribution.form');


        Route::post('/court-cases/{courtCase}/workflow/reception', [ClerkWorkflowController::class, 'reception'])
            ->name('court-cases.workflow.reception');

        Route::post('/court-cases/{courtCase}/workflow/distribution', [ClerkWorkflowController::class, 'distribution'])
            ->name('court-cases.workflow.distribution');


        Route::post('/court-cases/{courtCase}/nextcloud/provision', [ClerkWorkflowController::class, 'provisionNextcloud'])
            ->name('court-cases.nextcloud.provision');

        Route::post('/court-cases/{courtCase}/nextcloud/sync', [ClerkWorkflowController::class, 'syncNextcloudMetadata'])
            ->name('court-cases.nextcloud.sync');
    });

    Route::get('/court-cases/{courtCase}', [CourtCaseDetailController::class, 'show'])
            ->name('court-cases.show');


    /*
    |--------------------------------------------------------------------------
    | Juge
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,judge')->group(function () {

        Route::get('/court-cases/{courtCase}/workflow/instruction/form', [ClerkWorkflowFormController::class, 'instruction'])
            ->name('court-cases.workflow.instruction.form');

        Route::post('/court-cases/{courtCase}/workflow/instruction', [ClerkWorkflowController::class, 'instruction'])
            ->name('court-cases.workflow.instruction');
    });


    /*
    |--------------------------------------------------------------------------
    | Parquet
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,prosecution')->group(function () {

        Route::get('/court-cases/{courtCase}/workflow/prosecution/form', [ClerkWorkflowFormController::class, 'prosecution'])
            ->name('court-cases.workflow.prosecution.form');

        Route::post('/court-cases/{courtCase}/workflow/prosecution', [ClerkWorkflowController::class, 'prosecution'])
            ->name('court-cases.workflow.prosecution');
    });


    /*
    |--------------------------------------------------------------------------
    | Président
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,president')->group(function () {

        Route::get('/court-cases/{courtCase}/workflow/judgment/form', [ClerkWorkflowFormController::class, 'judgment'])
            ->name('court-cases.workflow.judgment.form');

        Route::post('/court-cases/{courtCase}/workflow/judgment', [ClerkWorkflowController::class, 'judgment'])
            ->name('court-cases.workflow.judgment');
    });


    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::view('/nextcloud', 'nextcloud.index')
        ->name('nextcloud.index');

    Route::view('/statistics', 'statistics.index')
        ->name('statistics.index');

});
//});