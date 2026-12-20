<?php

// The home page opens without an error.
it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
