<?php

use App\Http\Middleware\ChatResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => Route::middleware(ChatResponse::class)->group(base_path('routes/commands.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/connect');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Bots only show the text of a 200, so unexpected errors in commands get a chat reply too.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $e instanceof HttpExceptionInterface && in_array(ChatResponse::class, $request->route()?->gatherMiddleware() ?? [])) {
                return response('Error: Something went wrong, please try again later.');
            }
        });
    })->create();
