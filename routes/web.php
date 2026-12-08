<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\Auth\PasswordResetCodeController;
use App\Http\Controllers\Auth\VerifyEmailCodeController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CompanyAreaController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyDocumentController;
use App\Http\Controllers\CompanyFolderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\FormFieldController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\InvitationAcceptController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MyCompanyController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileImageController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectFormController;
use App\Http\Controllers\ProjectNotificationRuleController;
use App\Http\Controllers\PublicFormController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

// Llenar formularios por link (públicos sin login; cerrados piden login dentro del controlador).
Route::get('f/{uuid}', [PublicFormController::class, 'show'])->whereUuid('uuid')->name('forms.fill');
Route::post('f/{uuid}', [PublicFormController::class, 'submit'])->whereUuid('uuid')->middleware('throttle:forms-public')->name('forms.submit');

// Aceptar invitación: el botón del correo (enlace firmado) lleva a terminar el registro. Sin "guest":
// si el equipo ya tiene una sesión abierta, show() la cierra para abrir la del invitado.
// Throttle para limitar intentos.
Route::middleware(['throttle:invitations'])->group(function () {
    Route::get('invitations/accept', [InvitationAcceptController::class, 'show'])->name('invitations.accept');
    Route::post('invitations/accept', [InvitationAcceptController::class, 'store'])->name('invitations.accept.store');
    // Botón del correo: enlace firmado que lleva directo a terminar el registro.
    Route::get('invitations/accept/{id}', [InvitationAcceptController::class, 'link'])
        ->whereNumber('id')->middleware('signed')->name('invitations.accept.link');
});

// Verificar el correo con el código que llega por email (reemplaza el enlace).
// Throttle "verification-code" (FortifyServiceProvider): máx. 6 intentos por minuto por usuario.
Route::post('email/verify-code', [VerifyEmailCodeController::class, 'store'])
    ->middleware(['auth', 'throttle:verification-code'])
    ->name('verification.code');

// Restablecer contraseña con un código por correo (reemplaza resetPasswords de Fortify,
// mismos nombres de ruta). Sin enlaces con token.
Route::middleware('guest')->group(function () {
    Route::get('forgot-password', [PasswordResetCodeController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetCodeController::class, 'send'])
        ->middleware('throttle:password-reset')->name('password.email');
    Route::get('reset-password', [PasswordResetCodeController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetCodeController::class, 'update'])
        ->middleware('throttle:password-reset')->name('password.update');
});

// Foto de perfil y logo (bloque V). Sin "verified"/"onboarding": se ven también dentro
// del asistente de empresa y antes de verificar el correo.
Route::middleware('auth')->group(function () {
    Route::get('users/{user}/avatar', [ProfileImageController::class, 'avatar'])->name('users.avatar');
    Route::get('companies/{company}/logo', [ProfileImageController::class, 'logo'])->name('companies.logo');
    Route::get('projects/{project}/avatar', [ProfileImageController::class, 'projectAvatar'])->name('projects.avatar');
    Route::get('teams/{team}/avatar', [ProfileImageController::class, 'teamAvatar'])->name('teams.avatar');
});

Route::middleware(['auth', 'verified', 'onboarding'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Asistente de empresa nueva (solo el dueño, hasta terminarlo).
    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::put('onboarding/profile', [OnboardingController::class, 'updateProfile'])->name('onboarding.profile');
    Route::put('onboarding/company', [OnboardingController::class, 'updateCompany'])->name('onboarding.company');
    Route::put('onboarding/my-teams', [OnboardingController::class, 'updateMyTeams'])->name('onboarding.my-teams');
    Route::post('onboarding/next', [OnboardingController::class, 'next'])->name('onboarding.next');
    Route::post('onboarding/finish', [OnboardingController::class, 'finish'])->name('onboarding.finish');

    Route::resource('invitations', InvitationController::class)->only(['store', 'update', 'destroy']);
    Route::post('invitations/{invitation}/resend', [InvitationController::class, 'resend'])->name('invitations.resend');

    Route::resource('companies', CompanyController::class)->only(['index', 'store', 'update', 'destroy']);
    // "Mi empresa": la empresa propia para roles de compañía (el administrador la edita).
    Route::get('my-company', [MyCompanyController::class, 'show'])->name('my-company.show');
    Route::put('my-company', [MyCompanyController::class, 'update'])->name('my-company.update');
    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('teams', TeamController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('users/{user}/restore', [UserController::class, 'restore'])->withTrashed()->name('users.restore');

    Route::resource('projects', ProjectController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::resource('files', FileController::class)->only(['show', 'destroy']);

    // Módulo Documentos de la empresa (bloque W).
    Route::get('documents', [CompanyDocumentController::class, 'index'])->name('documents.index');
    Route::post('documents/areas', [CompanyAreaController::class, 'store'])->name('documents.areas.store');
    Route::put('documents/areas/{area}', [CompanyAreaController::class, 'update'])->name('documents.areas.update');
    Route::delete('documents/areas/{area}', [CompanyAreaController::class, 'destroy'])->name('documents.areas.destroy');
    Route::post('documents/areas/{area}/folders', [CompanyFolderController::class, 'store'])->name('documents.folders.store');
    Route::put('documents/folders/{group}', [CompanyFolderController::class, 'update'])->name('documents.folders.update');
    Route::delete('documents/folders/{group}', [CompanyFolderController::class, 'destroy'])->name('documents.folders.destroy');
    Route::post('documents/folders/{group}/files', [CompanyFolderController::class, 'upload'])->name('documents.folders.files.store');

    Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
    Route::patch('preferences', [PreferenceController::class, 'update'])->name('preferences.update');
    // Modal de bienvenida: se marca como visto al cerrarlo (una sola vez por persona).
    Route::post('welcome', [WelcomeController::class, 'store'])->name('welcome.store');

    // Notificaciones (bloque A): campanita y módulo. Cada uno solo toca sus avisos.
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('notifications/{id}/open', [NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');
    Route::patch('notifications/{id}/read', [NotificationController::class, 'toggle'])->whereUuid('id')->name('notifications.toggle');
    Route::put('projects/{project}/notification-rules', [ProjectNotificationRuleController::class, 'update'])->name('projects.notification-rules.update');
    Route::resource('forms', FormController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('forms/{form}/duplicate', [FormController::class, 'duplicate'])->name('forms.duplicate');
    Route::patch('forms/{form}/responses', [FormController::class, 'toggleResponses'])->name('forms.responses');
    Route::resource('forms.fields', FormFieldController::class)->only(['store', 'update', 'destroy'])->scoped(['field' => 'id']);

    Route::scopeBindings()->group(function () {
        Route::resource('projects.statuses', StatusController::class)->only(['store', 'update', 'destroy']);
        Route::resource('projects.areas', AreaController::class)->only(['store', 'update', 'destroy']);
        Route::post('projects/{project}/areas/{area}/sprints', [AreaController::class, 'startSprint'])->name('projects.areas.sprints.store');
        Route::post('projects/{project}/areas/{area}/sprints/{group}/close', [AreaController::class, 'closeSprint'])->name('projects.areas.sprints.close');
        Route::post('projects/{project}/areas/{area}/sprints/{group}/move-open-tasks', [AreaController::class, 'moveOpenTasks'])->name('projects.areas.sprints.move-open-tasks');
        Route::resource('projects.groups', GroupController::class)->only(['store', 'update', 'destroy']);
        Route::resource('projects.tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('projects/{project}/tasks/{task}/move', [TaskController::class, 'move'])->name('projects.tasks.move');
        Route::resource('projects.tasks.comments', CommentController::class)->only(['store', 'update', 'destroy']);
        Route::post('projects/{project}/files', [FileController::class, 'store'])->name('projects.files.store');
        Route::get('projects/{project}/documents', [DocumentController::class, 'index'])->name('projects.documents.index');
        Route::get('projects/{project}/forms', [ProjectFormController::class, 'index'])->name('projects.forms.index');
    });
});

require __DIR__.'/settings.php';
