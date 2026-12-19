<?php

/*
 * The scratch /test endpoint calls dd(); it must not be reachable outside local.
 */

it('does not expose the debug /test endpoint in the testing environment', function () {
    $this->get('/test')->assertNotFound();
});
