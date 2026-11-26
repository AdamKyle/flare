<?php

test('features page renders', function () {
    $response = $this->get(route('game.features'));

    $response->assertOk();
});
