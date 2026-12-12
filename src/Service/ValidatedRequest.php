<?php

namespace Lucinda\STDERR\Service;

use Lucinda\STDERR\Exceptions\Service\ValidationFailedException;
use Lucinda\MVC\Facet;
use Lucinda\MVC\RequestValidator;
use Lucinda\STDERR\Application;

/**
 * Binds information in Request and Application objects in order to detect final
 * route info
 */
final class ValidatedRequest implements RequestValidator, Facet
{
    /**
     * Requested page used to select the error route
     */
    private string $page;
    /**
     * Resolver format identifier
     */
    private string $format;

    /**
     * Bootstraps binding process
     *
     * @param Application $application Parsed application configuration used to
     * select routes and resolvers
     * @param \Throwable $handledThrowable Failure whose concrete type selects
     * the error route
     * @param string $overridenFormat Explicit format override, or empty for the
     * default
     */
    public function __construct(
        Application $application,
        \Throwable $handledThrowable,
        string $overridenFormat
    ) {
        $this->setRoute($application, $handledThrowable);
        $this->setFormat($application, $overridenFormat);
    }

    /**
     * Selects the exact exception route or the configured fallback route
     *
     * @param Application $application Parsed application configuration used to
     * select routes and resolvers
     * @param \Throwable $handledThrowable Failure whose concrete type selects
     * the error route
     * @return void
     * @throws ValidationFailedException If supplied values violate the
     * operation input contract
     */
    private function setRoute(
        Application $application,
        \Throwable $handledThrowable
    ): void {
        $targetClass = get_class($handledThrowable);
        $defaultRoute = $application->getApplicationInfo()->getDefaultRoute();
        if ($route = $application->getRoutes($targetClass)) {
            $this->page = $route->getID();
        } elseif ($route = $application->getRoutes($defaultRoute)) {
            $this->page = $route->getID();
        } else {
            throw new ValidationFailedException(
                "Default route matches no route!"
            );
        }
    }

    /**
     * Selects an available resolver format from the override and defaults
     *
     * @param Application $application Parsed application configuration used to
     * select routes and resolvers
     * @param string $overridenFormat Explicit format override, or empty for the
     * default
     * @return void
     * @throws ValidationFailedException If supplied values violate the
     * operation input contract
     */
    private function setFormat(
        Application $application,
        string $overridenFormat
    ): void {
        $defaultFormat = $application->getApplicationInfo()->getDefaultFormat();
        $format = $overridenFormat ?: $defaultFormat;

        if ($resolver = $application->getResolvers($format)) {
            $this->format = $resolver->getFormat();
        } elseif ($resolver = $application->getResolvers($defaultFormat)) {
            $this->format = $resolver->getFormat();
        } else {
            throw new ValidationFailedException(
                "Default format matches no resolver!"
            );
        }
    }

    /**
     * Gets final route detected after validation
     *
     * @return string Requested page used to select the error route
     */
    public function getRoute(): string
    {
        return $this->page;
    }

    /**
     * Gets final response format (extension) after validation
     *
     * @return string Resolver format identifier
     */
    public function getFormat(): string
    {
        return $this->format;
    }
}
