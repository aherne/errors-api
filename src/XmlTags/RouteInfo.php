<?php

namespace Lucinda\STDERR\XmlTags;

use Lucinda\MVC\Exceptions\ConfigurationException;
use Lucinda\MVC\Response\HttpStatus;
use Lucinda\MVC\XmlReader\Element;
use Lucinda\STDERR\ErrorType;

/**
 * Encapsulates a route that matches a handled exception
 */
class RouteInfo extends \Lucinda\MVC\XmlTags\RouteInfo
{
    /**
     * HTTP response status code selected for this route or response
     */
    private ?HttpStatus $httpStatus = null;
    /**
     * Classification determining reporting severity and handling policy
     */
    private ErrorType $errorType;
    /**
     * Process exit status associated with the console response
     */
    private ?int $exitCode = null;

    /**
     * Detects route info from <exception> tag
     *
     * @param Element $element Parsed element whose attributes and children are
     * being processed
     * @throws ConfigurationException If required settings or dependencies are
     * missing or invalid
     */
    public function __construct(Element $element)
    {
        $this->controller = "";
        $this->view = "";
        $this->format = "";
        parent::__construct($element);
        $attributes = $element->getAttributes();
        $this->setHttpStatus($attributes);
        $this->setErrorType($attributes);
        $this->setExitCode($attributes);
    }

    /**
     * Sets http status associated to exception handled.
     *
     * @param array $attributes XML or markup attributes indexed by attribute
     * name
     * @throws ConfigurationException If required settings or dependencies are
     * missing or invalid
     */
    private function setHttpStatus(array $attributes): void
    {
        if (empty($attributes["http_status"])) {
            return;
        }

        $httpStatus = $attributes["http_status"];
        $cases = HttpStatus::cases();
        foreach ($cases as $case) {
            if (str_starts_with($case->value, $httpStatus)) {
                $this->httpStatus = $case;
                return;
            }
        }
        throw new ConfigurationException("Invalid http status: " . $httpStatus);
    }

    /**
     * Gets HTTP status associated to exception handled.
     *
     * @return ?HttpStatus HTTP response status code selected for this route or
     * response
     */
    public function getHttpStatus(): ?HttpStatus
    {
        return $this->httpStatus;
    }

    /**
     * Sets HTTP status associated to exception handled.
     *
     * @param array $attributes XML or markup attributes indexed by attribute
     * name
     * @throws ConfigurationException If required settings or dependencies are
     * missing or invalid
     */
    private function setErrorType(array $attributes): void
    {
        if (empty($attributes["error_type"])) {
            throw new ConfigurationException(
                "STDERR attribute 'error_type' is mandatory for 'route' tag"
            );
        }

        $errorType = $attributes["error_type"];
        if ($case = ErrorType::tryFrom($errorType)) {
            $this->errorType = $case;
        } else {
            throw new ConfigurationException(
                "Invalid error type: " . $errorType
            );
        }
    }

    /**
     * Gets error type associated to exception handled.
     *
     * @return ErrorType Classification determining reporting severity and
     * handling policy
     */
    public function getErrorType(): ErrorType
    {
        return $this->errorType;
    }

    /**
     * Reads the configured process exit status, defaulting to one
     *
     * @param array $attributes XML or markup attributes indexed by attribute
     * name
     * @return void
     */
    private function setExitCode(array $attributes): void
    {
        $this->exitCode = (int) ($attributes["exit_code"] ?? 1);
    }

    /**
     * Returns the exit status retained by the console response or error handler
     *
     * @return int Process exit status associated with the console response
     */
    public function getExitCode(): int
    {
        return $this->exitCode;
    }
}
