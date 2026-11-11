<?php

it('renders the admin login page', function () {
    $this->get('/admin/login')->assertOk();
});
