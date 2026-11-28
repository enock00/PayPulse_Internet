<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Redirect unauthenticated visitors to the customer login page.
        $middleware->redirectGuestsTo(function (Request $request) {
            return $request->is('admin/*')
                ? route('admin.login')
                : route('customer.login');
        });

        // Exclude the M-Pesa callback from CSRF verification.
        $middleware->validateCsrfTokens(
            except: ['mpesa/callback']
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
