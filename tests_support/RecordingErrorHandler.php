<?php

namespace Test\Lucinda\STDERR\Support;

use Lucinda\STDERR\ErrorHandler;

/**
 * Captures ordinary and fatal failures passed to the handler contract
 */
class RecordingErrorHandler implements ErrorHandler
{
    /**
     * Number of ordinary error calls observed by this handler double
     */
    private int $handleCount = 0;
    /**
     * Number of fatal-error calls observed by this handler double
     */
    private int $fatalCount = 0;
    /**
     * Most recent ordinary failure recorded by the error-handler double
     */
    private ?\Throwable $lastHandled = null;
    /**
     * Most recent fatal failure recorded by the error-handler double
     */
    private ?\Throwable $lastFatal = null;
    /**
     * Most recent preceding failure recorded by the reporting double
     */
    private ?\Throwable $lastPrevious = null;

    /**
     * Captures one response-header line and resets state for a new HTTP
     * response
     *
     * @param \Throwable $exception Failure being rendered, wrapped or inspected
     * @return void
     */
    public function handle(\Throwable $exception): void
    {
        $this->handleCount++;
        $this->lastHandled = $exception;
    }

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
    ): void {
        $this->fatalCount++;
        $this->lastFatal = $exception;
        $this->lastPrevious = $previous;
    }

    /**
     * Returns the retained handle count
     *
     * @return int Number of ordinary error calls observed by this handler
     * double
     */
    public function getHandleCount(): int
    {
        return $this->handleCount;
    }

    /**
     * Returns the retained fatal count
     *
     * @return int Number of fatal-error calls observed by this handler double
     */
    public function getFatalCount(): int
    {
        return $this->fatalCount;
    }

    /**
     * Returns the retained last handled
     *
     * @return ?\Throwable Most recent ordinary failure recorded by the
     * error-handler double
     */
    public function getLastHandled(): ?\Throwable
    {
        return $this->lastHandled;
    }

    /**
     * Returns the retained last fatal
     *
     * @return ?\Throwable Most recent fatal failure recorded by the
     * error-handler double
     */
    public function getLastFatal(): ?\Throwable
    {
        return $this->lastFatal;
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
