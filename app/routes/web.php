<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DiagnosticController;
use App\Http\Middleware\DoctorSecurityHeaders;

Route::middleware(DoctorSecurityHeaders::class)
    ->group(function () {
        Route::get('/', [DiagnosticController::class, 'index'])
            ->name('doctor.index');

        Route::post('/analyze', [
            DiagnosticController::class, 'analyze'
        ])
            ->middleware('throttle:5,1')
            ->name('doctor.analyze');
    });
