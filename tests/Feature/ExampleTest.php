<?php

test('the home page opens the login screen', function () {
    $this->get('/')->assertRedirect(route('admin.login'));
});
