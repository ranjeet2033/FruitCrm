<?php

test('the application routes fresh install to setup and loads login page', function () {
    $this->get('/')->assertRedirect('/setup');
    $this->get('/setup')->assertOk();
    $this->get('/login')->assertOk();
});
