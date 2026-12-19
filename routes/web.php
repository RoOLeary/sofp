<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::view('/dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])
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

    // Categories
    Route::livewire('/categories', 'pages::categories.index')
        ->name('categories.index');

    // Ticket Types
    Route::livewire('/ticket-types', 'pages::ticket-types.index')
        ->name('ticket-types.index');

    // Orders
    Route::livewire('/orders', 'pages::orders.index')
        ->name('orders.index');

    Route::livewire('/orders/{order}', 'pages::orders.show')
        ->name('orders.show');

    // Issued tickets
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

    // Check-ins
    Route::livewire('/check-ins', 'pages::check-ins.index')
        ->name('check-ins.index');

    Route::livewire('/scanner', 'pages::check-ins.scanner')
        ->name('scanner');
});

if (app()->isLocal()) {

    Route::get('/api/v1/demo/tickets/{ticket}', function (
        \App\Models\Ticket $ticket
    ) {

        return (new \App\Http\Resources\TicketResource($ticket))
            ->additional([
                'qr_token' => $ticket->qr_token,
            ]);

    })->middleware(['auth', 'verified'])
      ->name('api.v1.demo.tickets.show');

}

require __DIR__.'/settings.php';
