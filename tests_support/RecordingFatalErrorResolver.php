<?php

namespace Test\Lucinda\STDERR\Support;

use Lucinda\STDERR\FatalErrorResolver;

/**
 * Captures failures delegated to the emergency rendering contract
 */
class RecordingFatalErrorResolver implements FatalErrorResolver
{
    /**
     * Number of reporting calls recorded by this test double
     */
    private int $count = 0;
    /**
     * Most recent failure recorded by the emergency resolver double
     */
    private ?\Throwable $lastException = null;
    /**
     * Most recent preceding failure recorded by the reporting double
     */
    private ?\Throwable $lastPrevious = null;

    /**
     * Resolves the selected input into its output representation
     *
     * @param \Throwable $exception Failure being rendered, wrapped or inspected
     * @param ?\Throwable $previous Original failure preceding the current
     * reporting failure
     * @return string Resolved resolve produced by this recording fatal error
     * resolver
     */
    public function resolve(
        \Throwable $exception,
        ?\Throwable $previous = null
    ): string {
        $this->count++;
        $this->lastException = $exception;
        $this->lastPrevious = $previous;

        return "";
    }

    /**
     * Returns the retained count
     *
     * @return int Number of reporting calls recorded by this test double
     */
    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * Returns the retained last exception
     *
     * @return ?\Throwable Most recent failure recorded by the emergency
     * resolver double
     */
    public function getLastException(): ?\Throwable
    {
        return $this->lastException;
    }

    /**
     * Returns the retained last previous
     *
     * @return ?\Throwable Most recent preceding failure recorded by the
     * reporting double
     */
    public function getLastPrevious(): ?\Throwable
    {
        return $this->lastPrevious;
    }
}
