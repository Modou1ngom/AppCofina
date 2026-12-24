<?php

test('registration is disabled', function () {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'New-Password1!',
        'password_confirmation' => 'New-Password1!',
    ])->assertNotFound();

    $this->assertGuest();
});
