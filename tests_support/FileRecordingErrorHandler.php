<?php

namespace Test\Lucinda\STDERR\Support;

use Lucinda\STDERR\ErrorHandler;

/**
 * Writes observed error-handler calls to a private fixture file
 */
class FileRecordingErrorHandler implements ErrorHandler
{
    /**
     * Initializes the file recording error handler fixture and its retained
     * inputs
     *
     * @param string $outputFile Private file receiving recorded child-process
     * error output
     */
    public function __construct(
        /**
         * Private file receiving recorded child-process error output
         */
        private string $outputFile
    ) {
    }

    /**
     * Captures one response-header line and resets state for a new HTTP
     * response
     *
     * @param \Throwable $exception Failure being rendered, wrapped or inspected
     * @return void
     */
    public function handle(\Throwable $exception): void
    {
        file_put_contents(
            $this->outputFile,
            json_encode([
                "mode" => "handle",
                "class" => $exception::class,
                "message" => $exception->getMessage()
            ], JSON_THROW_ON_ERROR)
        );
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
        file_put_contents(
            $this->outputFile,
            json_encode([
                "mode" => "fatal",
                "class" => $exception::class,
                "message" => $exception->getMessage(),
                "previous" => $previous?->getMessage()
            ], JSON_THROW_ON_ERROR)
        );
    }
}
