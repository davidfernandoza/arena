<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\FormFieldController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicFormController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

// Llenar formularios por link (públicos sin login; cerrados piden login dentro del controlador).
Route::get('f/{uuid}', [PublicFormController::class, 'show'])->whereUuid('uuid')->name('forms.fill');
Route::post('f/{uuid}', [PublicFormController::class, 'submit'])->whereUuid('uuid')->middleware('throttle:forms-public')->name('forms.submit');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('companies', CompanyController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('teams', TeamController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('users/{user}/restore', [UserController::class, 'restore'])->withTrashed()->name('users.restore');

    Route::resource('projects', ProjectController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::resource('files', FileController::class)->only(['show', 'destroy']);
    Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
    Route::resource('forms', FormController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::resource('forms.fields', FormFieldController::class)->only(['store', 'update', 'destroy'])->scoped(['field' => 'id']);

    Route::scopeBindings()->group(function () {
        Route::resource('projects.statuses', StatusController::class)->only(['store', 'update', 'destroy']);
        Route::resource('projects.areas', AreaController::class)->only(['store', 'update', 'destroy']);
        Route::post('projects/{project}/areas/{area}/sprints/{group}/close', [AreaController::class, 'closeSprint'])->name('projects.areas.sprints.close');
        Route::resource('projects.groups', GroupController::class)->only(['store', 'update', 'destroy']);
        Route::resource('projects.tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('projects/{project}/tasks/{task}/move', [TaskController::class, 'move'])->name('projects.tasks.move');
        Route::resource('projects.tasks.comments', CommentController::class)->only(['store', 'update', 'destroy']);
        Route::post('projects/{project}/files', [FileController::class, 'store'])->name('projects.files.store');
        Route::get('projects/{project}/documents', [DocumentController::class, 'index'])->name('projects.documents.index');
    });
});

require __DIR__.'/settings.php';
