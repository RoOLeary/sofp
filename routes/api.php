<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\EventCategoryController;
use App\Http\Controllers\Api\V1\TicketTypeController;
use App\Http\Controllers\Api\V1\SpeakerController;
use App\Http\Controllers\Api\V1\TalkController;
use App\Http\Controllers\Api\V1\VenueController;

/*
|--------------------------------------------------------------------------
| Existing authenticated user endpoint
|--------------------------------------------------------------------------
*/

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Public API v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function () {
        

        // Events

        Route::get('/events', [EventController::class, 'index'])
            ->name('events.index');

        Route::get('/events/{event:slug}', [EventController::class, 'show'])
            ->name('events.show');

        // Venues

        Route::get('/venues', [VenueController::class, 'index'])
            ->name('venues.index');

        Route::get('/venues/id/{venue:id}', [VenueController::class, 'show'])
            ->whereNumber('venue')
            ->name('venues.show-by-id');

        Route::get('/venues/{venue:slug}/events', [VenueController::class, 'events'])
            ->name('venues.events');

        Route::get('/venues/{venue:slug}', [VenueController::class, 'show'])
            ->name('venues.show');

       // Talks

        Route::get('/talks', [TalkController::class, 'catalogue'])
            ->name('talks.index');

        Route::get(
            '/events/{event:id}/talks',
            [TalkController::class, 'index']
        );

        Route::get(
            '/talks/{talk:id}',
            [TalkController::class, 'show']
        );

        Route::get(
            '/speakers/{speaker:id}/talks',
            [TalkController::class, 'forSpeaker']
        );

        // Event categories

        Route::get('/categories', [EventCategoryController::class, 'index'])
            ->name('categories.index');

        Route::get('/categories/{category:slug}', [EventCategoryController::class, 'show'])
            ->name('categories.show');

        Route::get('/categories/{category:slug}/events', [EventCategoryController::class, 'events'])
            ->name('categories.events');

        // Ticket types

        Route::get('/events/{event:slug}/ticket-types', [TicketTypeController::class, 'index'])
            ->name('ticket-types.index');

        Route::get('/events/{event:slug}/ticket-types/{ticketType}', [TicketTypeController::class, 'show'])
            ->whereNumber('ticketType')
            ->name('ticket-types.show');


        // Speakers
        Route::get('/speakers', [SpeakerController::class, 'index'])
            ->name('api.speakers.index');

        Route::get('/events/{event}/speakers', [
            SpeakerController::class,
            'forEvent',
        ])->name('api.events.speakers.index');

        Route::get(
            '/speakers/id/{speaker:id}',
            [SpeakerController::class, 'show']
        )->whereNumber('speaker');

        Route::get(
            '/speakers/{speaker:id}',
            [SpeakerController::class, 'show']
        )->whereNumber('speaker');

    });
// Authenticated PLÉ attendee endpoints.
\Illuminate\Support\Facades\Route::middleware(
    \App\Http\Middleware\VerifySupabaseToken::class
)->prefix('v1')->group(function () {
    \Illuminate\Support\Facades\Route::get(
        '/me',
        \App\Http\Controllers\Api\V1\MeController::class
    );
});

// Authenticated mobile order creation.
Route::post(
    '/v1/orders',
    [\App\Http\Controllers\Api\V1\OrderController::class, 'store']
)
    ->middleware(\App\Http\Middleware\VerifySupabaseToken::class)
    ->name('api.v1.orders.store');

// Authenticated mobile order creation.
Route::post(
    '/v1/orders',
    [\App\Http\Controllers\Api\V1\OrderController::class, 'store']
)
    ->middleware(\App\Http\Middleware\VerifySupabaseToken::class)
    ->name('api.v1.orders.store');

// Authenticated checkout quotation (read-only).
Route::post(
    '/v1/checkout/quote',
    \App\Http\Controllers\Api\V1\CheckoutQuoteController::class
)
    ->middleware([
        \App\Http\Middleware\VerifySupabaseToken::class,
        'throttle:30,1',
    ])
    ->name('api.v1.checkout.quote');

// Restricted paid-checkout reservation preview.
Route::post(
    '/v1/checkout/reservations',
    \App\Http\Controllers\Api\V1\ReservationController::class
)
    ->middleware([
        \App\Http\Middleware\VerifySupabaseToken::class,
        'throttle:10,1',
    ])
    ->name('api.v1.checkout.reservations.store');

// Authenticated attendee tickets.
Route::get(
    '/v1/me/tickets',
    [\App\Http\Controllers\Api\V1\MyTicketsController::class, 'index']
)
    ->middleware(\App\Http\Middleware\VerifySupabaseToken::class)
    ->name('api.v1.me.tickets.index');


// Authenticated mobile event check-in.

Route::middleware([
    \App\Http\Middleware\VerifySupabaseToken::class,
    \App\Http\Middleware\RequireSupabaseScannerRole::class,
    'throttle:120,1',
])->prefix('v1/check-ins')->group(function () {

    Route::get('/events', [
        \App\Http\Controllers\Api\V1\ScannerController::class,
        'events',
    ])->name('api.v1.check-ins.events');

    Route::post('/redeem', [
        \App\Http\Controllers\Api\V1\ScannerController::class,
        'redeem',
    ])->name('api.v1.check-ins.redeem');

});


// Authenticated attendee ticket cancellation.

Route::post(
    '/v1/me/tickets/{ticket}/cancel',
    [\App\Http\Controllers\Api\V1\MyTicketsController::class, 'cancel']
)
    ->whereNumber('ticket')
    ->middleware(\App\Http\Middleware\VerifySupabaseToken::class)
    ->name('api.v1.me.tickets.cancel');
