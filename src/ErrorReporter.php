<?php

namespace Lucinda\STDERR;

/**
 * Accepts classified failures for application-specific error logging
 */
interface ErrorReporter
{
    /**
     * Reports the classified failure and its optional preceding failure
     *
     * @param ErrorType $errorType Classification determining reporting severity
     * and handling policy
     * @param \Throwable $error Current failure passed to the error reporter
     * @param ?\Throwable $previous Original failure preceding the current
     * reporting failure
     * @return void
     */
    public function report(
        ErrorType $errorType,
        \Throwable $error,
        ?\Throwable $previous = null
    ): void;
}
