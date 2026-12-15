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
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            \App\Http\Middleware\ActivateMyStoreTenant::class,
        ]);

        // Ensure ActivateMyStoreTenant executes right after StartSession and strictly before SubstituteBindings & Authenticate
        $middleware->appendToPriorityList(
            \Illuminate\Session\Middleware\StartSession::class,
            \App\Http\Middleware\ActivateMyStoreTenant::class,
        );

        $middleware->alias([
            'access.enforce' => \App\Http\Middleware\EnforceModuleAccess::class,
            'super.admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'admin/employees/clock-in',
            'admin/employees/store-location',
            'admin/access/*',
            'access/*',
            'admin/price-tracker/*',
            'admin/receipts/*',
            'pos/order',
            'pos/orders/*',
            'order/submit',
            'order/chat/*',
            'order/rewards/*',
            'admin/receipts/upload-image',
            'admin/receipts/scan-ocr',
            'webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
