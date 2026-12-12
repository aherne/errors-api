<?php

namespace Lucinda\STDERR;

/**
 * Blueprint for handling an Throwable/Exception that got original client's
 * request go to STDERR
 */
interface FatalErrorResolver
{
    /**
     * Resolves the selected input into its output representation
     *
     * @param \Throwable $exception Failure being rendered, wrapped or inspected
     * @param ?\Throwable $previous Original failure preceding the current
     * reporting failure
     * @return string Resolved resolve produced by this fatal error resolver
     */
    public function resolve(
        \Throwable $exception,
        ?\Throwable $previous = null
    ): string;
}
