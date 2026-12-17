<?php

test('the application redirects root to login for guests and loads login page', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/login')->assertOk();
});
