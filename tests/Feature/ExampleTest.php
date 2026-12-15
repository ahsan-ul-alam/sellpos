<?php

use App\Models\User;

test('guests are sent to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the login page renders', function () {
    $this->get(route('login'))->assertOk();
});

test('a user can log in and see the dashboard', function () {
    $user = User::factory()->create(['password' => 'secret-pass']);

    $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass'])
        ->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertOk();
});
