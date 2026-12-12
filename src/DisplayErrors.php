<?php

namespace Lucinda\STDERR;

use Lucinda\MVC\Facet;

/**
 * Blueprint for a user-defined class that decides if it is safe to show errors
 * on screen
 */
interface DisplayErrors extends Facet
{
    /**
     * Determines whether error responses may include diagnostic details
     *
     * @return bool True when diagnostic details may appear in error responses
     */
    public function shouldDisplayErrors(): bool;
}
