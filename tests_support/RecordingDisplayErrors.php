<?php

namespace Test\Lucinda\STDERR\Support;

use Lucinda\STDERR\DisplayErrors;

/**
 * Retains the display policy exercised by error-rendering tests
 */
class RecordingDisplayErrors implements DisplayErrors
{
    /**
     * Initializes the recording display errors fixture and its retained inputs
     *
     * @param bool $displayErrors Policy deciding whether diagnostic error
     * details may be shown
     */
    public function __construct(
        /**
         * Policy deciding whether diagnostic error details may be shown
         */
        private bool $displayErrors = false
    ) {
    }

    /**
     * Determines whether error responses may include diagnostic details
     *
     * @return bool True when diagnostic details may appear in error responses
     */
    public function shouldDisplayErrors(): bool
    {
        return $this->displayErrors;
    }
}
