<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\PublicCalendarController;
use App\Http\Controllers\Admin\CalendarController;

// Ruta pública - Calendario
Route::get('/', [PublicCalendarController::class, 'index'])->name('calendar.public');
Route::get('/api/public/events', [PublicCalendarController::class, 'getEvents'])->name('calendar.public.events');
Route::post('/appointments', [PublicCalendarController::class, 'store'])->name('appointments.store');

// Rutas protegidas - Panel administrativo
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    // Calendario administrativo
    Route::get('/admin/calendar', [CalendarController::class, 'index'])->name('admin.calendar');
    Route::get('/api/admin/events', [CalendarController::class, 'getEvents'])->name('admin.calendar.events');

    Route::post('/admin/appointments/{id}/accept', [CalendarController::class, 'accept'])->name('admin.appointments.accept');
    Route::post('/admin/appointments/{id}/reject', [CalendarController::class, 'reject'])->name('admin.appointments.reject');
    Route::post('/admin/appointments/{id}/cancel', [CalendarController::class, 'cancel'])->name('admin.appointments.cancel');
});
