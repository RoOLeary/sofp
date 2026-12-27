<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Dashboard

Route::view('/dashboard', 'dashboard')
    ->middleware([
        'auth',
        'verified',
        'can:access-ticketing-admin',
    ])
    ->name('dashboard');

    // Administration

    Route::middleware([
        'auth',
        'verified',
        'can:access-ticketing-admin',
    ])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

        // Events

        Route::livewire('/events', 'pages::events.index')
            ->name('events.index');

        Route::livewire('/events/create', 'pages::events.create')
            ->name('events.create');

        Route::livewire('/events/{event}/edit', 'pages::events.edit')
            ->name('events.edit');

        Route::livewire('/events/{event}', 'pages::events.show')
            ->name('events.show');

        // Talks

        Route::livewire('/talks', 'pages::talks.index')
            ->name('talks.index');

        Route::livewire('/talks/create', 'pages::talks.form')
            ->name('talks.create');

        Route::livewire('/talks/{talk}', 'pages::talks.show')
            ->name('talks.show');

        Route::livewire('/talks/{talk}/edit', 'pages::talks.form')
            ->name('talks.edit');

        // Media library

        Route::livewire('/media', 'pages::media')
            ->name('media.index');

        // Categories

        Route::livewire('/categories', 'pages::categories.index')
            ->name('categories.index');

        // Ticket Types

        Route::livewire('/ticket-types', 'pages::ticket-types.index')
            ->name('ticket-types.index');

        Route::livewire('/ticket-types/create', 'pages::ticket-types.form')
            ->name('ticket-types.create');

        Route::livewire('/ticket-types/{ticketType}/edit', 'pages::ticket-types.form')
            ->name('ticket-types.edit');

        // Speakers

        Route::livewire('/speakers', 'pages::speakers.index')
            ->name('speakers.index');

        Route::livewire('/speakers/create', 'pages::speakers.form')
            ->name('speakers.create');

        Route::livewire('/speakers/{speaker}/edit', 'pages::speakers.form')
            ->name('speakers.edit');

   
        // Users

        Route::middleware('can:manage-staff-users')->group(function () {

            Route::livewire('/users', 'pages::admin.users.index')
                ->name('users.index');

            Route::livewire('/users/create', 'pages::admin.users.form')
                ->name('users.create');

            Route::livewire('/users/{user}/edit', 'pages::admin.users.form')
                ->name('users.edit');

        });

        // Speaker Categories

        Route::livewire(
            '/speaker-categories',
            'pages::speaker-categories.index'
        )->name('speaker-categories.index');

        // Orders

        Route::livewire('/orders', 'pages::orders.index')
            ->name('orders.index');

        Route::livewire('/orders/{order}', 'pages::orders.show')
            ->name('orders.show');

        // Issued Tickets

        Route::livewire('/tickets', 'pages::tickets.index')
            ->name('tickets.index');

        Route::livewire('/tickets/{ticket}', 'pages::tickets.show')
            ->name('tickets.show');

        // Customers

        Route::livewire('/customers', 'pages::customers.index')
            ->name('customers.index');

        Route::livewire('/customers/{customer}', 'pages::customers.show')
            ->name('customers.show');

        // Payments

        Route::livewire('/payments', 'pages::payments.index')
            ->name('payments.index');

        // Reporting

        Route::livewire('/reports', 'pages::reports.index')
            ->name('reports.index');

        Route::post(
            '/reports/export',
            \App\Http\Controllers\ReportExportController::class
        )
            ->middleware([
                'can:access-ticketing-demo',
                'throttle:10,1',
            ])
            ->name('reports.export');

        // Audit log — super-admin only

        Route::livewire('/audit-logs', 'pages::audit-logs.index')
            ->middleware('can:access-audit-log')
            ->name('audit-logs.index');

        Route::post(
            '/audit-logs/export',
            \App\Http\Controllers\AuditLogExportController::class
        )
            ->middleware([
                'can:access-audit-log',
                'throttle:10,1',
            ])
            ->name('audit-logs.export');

        // Check-ins

        Route::livewire('/check-ins', 'pages::check-ins.index')
            ->name('check-ins.index');

        Route::livewire('/scanner', 'pages::check-ins.scanner')
            ->name('scanner');

        // Venues

        Route::livewire('/venues', 'pages::venues.index')
            ->name('venues.index');

        Route::livewire('/venues/create', 'pages::venues.form')
            ->name('venues.create');

        Route::livewire('/venues/{venue}/edit', 'pages::venues.form')
            ->name('venues.edit');

        Route::livewire('/venues/{venue}', 'pages::venues.show')
            ->name('venues.show');

    });

// Protected Demo Ticket API

if (app()->isLocal() || config('ticketing.demo_enabled')) {

    Route::get('/api/v1/demo/tickets/{ticket}', function (
        \App\Models\Ticket $ticket
    ) {

        return (new \App\Http\Resources\TicketResource($ticket))
            ->additional([
                'qr_token' => $ticket->qr_token,
            ]);

    })->middleware([
        'auth',
        'verified',
        'can:access-ticketing-demo',
    ])->name('api.v1.demo.tickets.show');

}

require __DIR__.'/settings.php';