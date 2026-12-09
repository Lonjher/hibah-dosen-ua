<?php

use Illuminate\Support\Facades\Route;

test('renders the branded not found page', function () {
    config(['app.debug' => false]);

    $response = $this->get('/this-page-does-not-exist');

    $response
        ->assertNotFound()
        ->assertSee('404')
        ->assertSee('Sepertinya Anda tersesat');
});

test('renders the branded server error page', function () {
    config(['app.debug' => false]);

    Route::get('/test-server-error', fn () => abort(500));

    $response = $this->get('/test-server-error');

    $response
        ->assertInternalServerError()
        ->assertSee('500')
        ->assertSee('Terjadi kendala di pihak kami');
});
