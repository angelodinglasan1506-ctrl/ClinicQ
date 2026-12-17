<?php

test('the clinic homepage redirects visitors to login', function () {
    $response = $this->get('/');

    $response->assertRedirectToRoute('login');
});
