<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\JoinRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VolunteerController;
use App\Http\Middleware\VolunteerFormGuard;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Публичные страницы
|--------------------------------------------------------------------------
*/

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');

Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer.show');
Route::post('/volunteer', [VolunteerController::class, 'store'])
    ->middleware(['guest', VolunteerFormGuard::class])
    ->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

/*
|--------------------------------------------------------------------------
| Регистрация, вход, выход (без стартовых наборов — вручную)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Только POST: GET /logout отвечает 405
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Профиль
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

/*
|--------------------------------------------------------------------------
| Администрирование (права проверяются политиками в контроллерах)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->name('applications.reject');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/export.csv', [UserController::class, 'export'])->name('users.export');
});

/*
|--------------------------------------------------------------------------
| Команды, заявки, приглашения
|--------------------------------------------------------------------------
*/

// Страница приглашения доступна гостю (кнопки «Войти» и «Зарегистрироваться»)
Route::get('/invite/{token}', [InviteController::class, 'show'])->name('invites.show');

Route::middleware('auth')->group(function () {
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->whereNumber('team')->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');

    Route::post('/teams/leave', [TeamMemberController::class, 'leave'])->name('teams.leave');
    Route::delete('/teams/{team}/members/{user}', [TeamMemberController::class, 'destroy'])->name('teams.members.destroy');
    Route::post('/teams/{team}/captain', [TeamMemberController::class, 'transfer'])->name('teams.captain');

    Route::post('/teams/{team}/requests', [JoinRequestController::class, 'store'])->name('join-requests.store');
    Route::post('/join-requests/{joinRequest}/withdraw', [JoinRequestController::class, 'withdraw'])->name('join-requests.withdraw');
    Route::post('/join-requests/{joinRequest}/approve', [JoinRequestController::class, 'approve'])->name('join-requests.approve');
    Route::post('/join-requests/{joinRequest}/reject', [JoinRequestController::class, 'reject'])->name('join-requests.reject');

    Route::post('/teams/{team}/invites', [InviteController::class, 'store'])->name('invites.store');
    Route::post('/invites/{invite}/revoke', [InviteController::class, 'revoke'])->name('invites.revoke');
    Route::post('/invite/{token}', [InviteController::class, 'accept'])->name('invites.accept');

    Route::post('/users/{user}/block', [UserController::class, 'block'])->name('users.block');
    Route::post('/users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');
});

/*
|--------------------------------------------------------------------------
| Мероприятия
|--------------------------------------------------------------------------
*/

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');

Route::middleware('auth')->group(function () {
    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->whereNumber('event')->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->whereNumber('event')->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->whereNumber('event')->name('events.destroy');
    Route::post('/events/{event}/status', [EventController::class, 'status'])->whereNumber('event')->name('events.status');

    Route::post('/events/{event}/register', [EventRegistrationController::class, 'store'])->whereNumber('event')->name('registrations.store');
    Route::post('/events/{event}/waitlist', [EventRegistrationController::class, 'waitlist'])->whereNumber('event')->name('registrations.waitlist');
    Route::post('/events/{event}/attendance', [EventRegistrationController::class, 'attendance'])->whereNumber('event')->name('registrations.attendance');
    Route::post('/registrations/{registration}/cancel', [EventRegistrationController::class, 'cancel'])->name('registrations.cancel');
    Route::post('/registrations/{registration}/remove', [EventRegistrationController::class, 'remove'])->name('registrations.remove');
});

/*
|--------------------------------------------------------------------------
| Уведомления, журнал аудита, отчёты
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/events/{event}', [ReportController::class, 'event'])->whereNumber('event')->name('reports.event');
    Route::get('/reports/events/{event}.csv', [ReportController::class, 'eventCsv'])->whereNumber('event')->name('reports.event-csv');
});
