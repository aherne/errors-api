<?php

namespace Lucinda\STDERR;

/**
 * Blueprint for handling an Throwable/Exception that got original client's
 * request go to STDERR
 */
interface FatalErrorHandler
{
    /**
     * Reports and renders a failure that interrupted ordinary error handling
     *
     * @param \Throwable $exception Failure being rendered, wrapped or inspected
     * @param ?\Throwable $previous Original failure preceding the current
     * reporting failure
     * @return void
     */
    public function handleFatal(
        \Throwable $exception,
        ?\Throwable $previous = null
    ): void;
}
