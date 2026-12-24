<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureProcessingAllowed;
use App\Http\Middleware\EnsureSecondFactor;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\ErrorPage;
use EduKSX\Core\Eloquent\StaleModel;
use EduKSX\Core\Http\Middleware\SessionTimeout;
use EduKSX\Core\Http\Problem;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // API der angemeldeten Person: mit Sitzung und CSRF-Schutz, darum in der Gruppe «web»
        then: function (): void {
            Route::middleware(['web', 'auth', 'throttle:api'])->prefix('api/v1')->name('api.')->group(base_path('routes/api.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SessionTimeout::class,
            EnsureAccountActive::class,
            EnsureProcessingAllowed::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->alias(['second-factor' => EnsureSecondFactor::class]);
        $middleware->redirectGuestsTo('/anmelden');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Inhalte nie als «old input» in der Sitzung
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'code', 'content', 'instructions', 'response']);
        // Abgewiesene Anfragen sind keine Fehler; im Log stünde sonst, welche Person ein Limit erreicht hat
        $exceptions->dontReportWhen(fn (Throwable $e) => $e instanceof ProblemException && $e->status < 500);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        Problem::register($exceptions);
        // Jemand anderes hat denselben Eintrag inzwischen gespeichert: nichts überschreiben, Eingaben behalten
        $exceptions->render(fn (StaleModel $e, Request $request) => $request->is('api/*') ? null : back()->withInput()->with('error', 'Dieser Eintrag wurde inzwischen geändert. Laden Sie die Seite neu und prüfen Sie die Angaben.'));
        $exceptions->respond(ErrorPage::respond(...));
    })->create();
