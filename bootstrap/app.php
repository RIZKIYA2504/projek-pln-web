<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'check_role' => \App\Http\Middleware\CheckRole::class,
            'diterima'   => \App\Http\Middleware\EnsureDiterima::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Total isi form melebihi post_max_size PHP: kembali ke form dengan pesan yang jelas
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            return back()->withInput($request->except(['foto', 'file', 'bukti']))->with(
                'error',
                'Unggahan ditolak server karena melebihi batas post_max_size PHP (' . ini_get('post_max_size')
                . '). Hubungi admin untuk menaikkannya.'
            );
        });
    })->create();
