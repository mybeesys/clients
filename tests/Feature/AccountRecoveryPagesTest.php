<?php

beforeEach(function () {
    config(['app.url' => 'http://localhost']);
    \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
});

test('the sign-in page links to company code and password recovery', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('/login/company-code', false)
        ->assertSee('/login/forgot-password', false)
        ->assertSee('--bs-btn-hover-bg: var(--login-accent)', false)
        ->assertSee('#ebb81e', false);
});

test('recovery pages render inside the same sign-in shell', function () {
    $this->get('/login/company-code')->assertOk()->assertSee('name@company.com', false);
    $this->get('/login/forgot-password')->assertOk()->assertSee('/login/forgot-password', false);

    $this->get('/login/reset-password/'.str_repeat('b', 64))
        ->assertOk()
        ->assertSee('/login/forgot-password', false);
});
