<?php

namespace Lucinda\STDERR;

use Lucinda\STDERR\Exceptions\PHPErrorException;

/**
 * Routes native PHP errors to the registered STDERR error handler
 *
 * The static registration identifies the active application error handler.
 * Enabled PHP errors are forwarded as PHPErrorException instances; fatalError()
 * examines the final PHP error during shutdown.
 */
class PHPException
{
    /**
     * Object to which error handling will be delegated to.
     *
     * @var ?ErrorHandler $errorHandler
     */
    private static ?ErrorHandler $errorHandler = null;


    /**
     * Sets object to which error handling will be delegated to.
     *
     * @param ErrorHandler $errorHandler STDERR handler receiving converted PHP
     * errors
     */
    public static function setErrorHandler(ErrorHandler $errorHandler): void
    {
        self::$errorHandler = $errorHandler;
    }

    /**
     * Gets object to which error handling are delegated to.
     *
     * @return ?ErrorHandler STDERR handler receiving converted PHP errors
     */
    public static function getErrorHandler(): ?ErrorHandler
    {
        return self::$errorHandler;
    }

    /**
     * Function called automatically when a non-fatal PHP error is encountered.
     *
     * @param integer $errorNumber Native PHP error severity to classify
     * @param string $message Diagnostic text describing the reported failure
     * @param string $file File or stream selected for this operation
     * @param integer $line Current output line or source line under inspection
     * @return bool True when non fatal error holds for the current state
     */
    public static function nonFatalError(
        int $errorNumber,
        string $message,
        string $file,
        int $line
    ): bool {
        // respect @ suppression
        if ((error_reporting() & $errorNumber) === 0) {
            return true; // handled: do nothing
        }
        if (!self::$errorHandler) {
            // PHP will log/display depending on ini
            return false;
        }

        $e = new PHPErrorException($message, 0, $errorNumber, $file, $line);
        self::$errorHandler->handle($e);
        return true;
    }

    /**
     * Function called automatically when a fatal PHP error is encountered.
     */
    public static function fatalError(): void
    {
        $error = error_get_last();
        $fatalTypes = [
            E_ERROR,
            E_PARSE,
            E_CORE_ERROR,
            E_COMPILE_ERROR,
            E_USER_ERROR
        ];
        if (
            !$error || !self::$errorHandler || !in_array(
                $error['type'],
                $fatalTypes,
                true
            )
        ) {
            // PHP will log/display depending on ini
            return;
        }

        $e = new PHPErrorException(
            $error['message'],
            0,
            $error['type'],
            $error['file'],
            $error['line']
        );
        self::$errorHandler->handleFatal($e);
    }
}
