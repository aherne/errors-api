<?php

namespace Test\Lucinda\STDERR\Support;

use Lucinda\STDERR\ErrorReporter;
use Lucinda\STDERR\ErrorType;

/**
 * Captures classified failures and their preceding reporting failures
 */
class RecordingReporter implements ErrorReporter
{
    /**
     * List entries retained for compilation into console output
     *
     * @var array<int, array{error:\Throwable, previous:? \Throwable}>
     */
    private array $entries = [];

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
    ): void {
        $this->entries[] = [
            "error" => $error,
            "previous" => $previous
        ];
    }

    /**
     * Returns the retained count
     *
     * @return int Number of reporting calls recorded by this test double
     */
    public function getCount(): int
    {
        return count($this->entries);
    }

    /**
     * Returns the retained last error
     *
     * @return ?\Throwable Most recent failure recorded by the reporter double
     */
    public function getLastError(): ?\Throwable
    {
        return $this->entries ? $this->entries[array_key_last(
            $this->entries
        )]["error"] : null;
    }

    /**
     * Returns the retained last previous
     *
     * @return ?\Throwable Most recent preceding failure recorded by the
     * reporting double
     */
    public function getLastPrevious(): ?\Throwable
    {
        return $this->entries ? $this->entries[array_key_last(
            $this->entries
        )]["previous"] : null;
    }
}
