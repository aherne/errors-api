<?php

namespace Lucinda\STDERR;

use Lucinda\MVC\Response\Basic as Response;
use Lucinda\MVC\Exceptions\ConfigurationException;
use Lucinda\MVC\Controller\ViewAware;
use Lucinda\MVC\Facet;
use Lucinda\MVC\FacetRegistry;
use Lucinda\MVC\Exceptions\FacetException;
use Lucinda\MVC\ReflectionInjector;
use Lucinda\MVC\Response\HttpStatus;
use Lucinda\MVC\Response\View;
use Lucinda\MVC\Response\Http;
use Lucinda\MVC\Response\Console;
use Lucinda\MVC\Service\ViewDetector;
use Lucinda\STDERR\Service\ContentTypeDetector;
use Lucinda\STDERR\Service\ValidatedRequest;
use Lucinda\STDERR\XmlTags\ResolverInfo;
use Lucinda\STDERR\XmlTags\RouteInfo;
use Throwable;

/**
 * Error handler that bootstraps all uncaught exceptions and PHP errors as a
 * STDERR front controller that feeds on exception instances instead of
 * requests.
 */
final class FrontController implements ErrorHandler
{
    public const DEFAULT_EXIT_CODE = 1;

    /**
     * Explicit response format selected for error output
     */
    private ?string $displayFormat = null;
    /**
     * Path to the root XML configuration document
     */
    private string $documentDescriptor;
    /**
     * Application root for relative error-rendering resources
     */
    private string $includePath;
    /**
     * Reporter responsible for storing classified failures
     */
    private ErrorReporter $reporter;
    /**
     * Fallback renderer used if ordinary error handling fails
     */
    private FatalErrorResolver $emergencyResolver;
    /**
     * Facets available while constructing the error controller and resolver
     */
    protected FacetRegistry $facetRegistry;
    /**
     * Constructor injector backed by the error-flow facet registry
     */
    protected ReflectionInjector $reflectionInjector;
    /**
     * Policy deciding whether diagnostic error details may be shown
     */
    private DisplayErrors $displayErrors;

    /**
     * Whether this controller is already resolving an error
     */
    private bool $handling = false;
    /**
     * Exit status retained after the last console error response
     */
    private int $exitCode = self::DEFAULT_EXIT_CODE;

    /**
     * Redirects all uncaught exceptions and PHP errors in current application
     * to itself.
     *
     * @param string $documentDescriptor Path to XML file containing your
     * application settings.
     * @param string $includePath Absolute root path where reporters / resolvers
     * / controllers / views should be located
     * @param ErrorReporter $reporter Reporter responsible for storing
     * classified failures
     * @param FatalErrorResolver $emergencyResolver Handler to use if an error
     * occurs while FrontController handles an exception
     * @param DisplayErrors $displayErrors Policy deciding whether diagnostic
     * error details may be shown
     */
    public function __construct(
        string $documentDescriptor,
        string $includePath,
        ErrorReporter $reporter,
        FatalErrorResolver $emergencyResolver,
        DisplayErrors $displayErrors
    ) {
        // registers args to be used on demand
        $this->documentDescriptor = $documentDescriptor;
        $this->includePath = $includePath;
        $this->reporter = $reporter;
        $this->emergencyResolver = $emergencyResolver;
        $this->displayErrors = $displayErrors;
        $this->facetRegistry = new FacetRegistry();
        $this->reflectionInjector = new ReflectionInjector(
            $this->facetRegistry
        );

        $this->startListening();
    }

    /**
     * Registers an already hydrated application facet for constructor injection
     *
     * The registry retains the original instance under its concrete class name.
     * Register immediately after construction, before handling an exception.
     * An existing registration cannot be replaced.
     *
     * @param Facet $facet Existing application dependency shared by this flow
     * @return void
     * @throws FacetException If the concrete facet type is already registered
     */
    public function addFacet(Facet $facet): void
    {
        $this->facetRegistry->put($facet);
    }

    /**
     * Registers PHP exception, error and shutdown handlers for this controller
     *
     * @return void
     */
    private function startListening(): void
    {
        // sets up system to track errors
        ini_set("display_errors", 0);
        ini_set('log_errors', '1');              // ensure logging is on
        error_reporting(E_ALL);
        set_exception_handler([$this,"handle"]);
        set_error_handler(
            '\\Lucinda\\STDERR\\PHPException::nonFatalError',
            E_ALL
        );
        register_shutdown_function(
            '\\Lucinda\\STDERR\\PHPException::fatalError'
        );
        PHPException::setErrorHandler($this);
    }

    /**
     * Sets desired display format of rendered response
     *
     * @param string $displayFormat Explicit response format selected for error
     * output
     */
    public function setDisplayFormat(string $displayFormat): void
    {
        $this->displayFormat = $displayFormat;
    }

    /**
     * Handles errors by delegating to registered storage mediums (if any) then
     * output using display method (if any)
     *
     * @param \Throwable $exception Encapsulates error information.
     * @throws ConfigurationException If required settings or dependencies are
     * missing or invalid
     */
    public function handle(\Throwable $exception): void
    {
        // avoid recursive reentry while already handling an exception
        if (!$this->startHandling()) {
            return;
        }

        try {
            // sets include path
            set_include_path($this->includePath);

            // adds display errors
            $this->facetRegistry->put($this->displayErrors);

            // finds application settings based on XML and development
            // environment
            $application = new Application($this->documentDescriptor);
            $this->facetRegistry->put($application->getApplicationInfo());

            // detects route to handle
            $requestValidator = new ValidatedRequest(
                $application,
                $exception,
                $this->displayFormat ?? ""
            );
            $routeInfo = $application->getRoutes($requestValidator->getRoute());
            $resolverInfo = $application->getResolvers(
                $requestValidator->getFormat()
            );
            $this->facetRegistry->put($requestValidator);

            // reports immediately
            $this->reporter->report($routeInfo->getErrorType(), $exception);

            // finds and instances routes based on XML and exception received
            $request = new Request($routeInfo, $exception);
            $this->facetRegistry->put($request);

            // compiles a response object from content type and http status
            $response = $this->generateResponse(
                $application,
                $routeInfo,
                $resolverInfo
            );

            // locates and runs controller
            $filledView = $this->runController($request);
            $viewDetector = new ViewDetector(
                $application,
                $requestValidator,
                $filledView
            );
            if ($view = $viewDetector->getView()) {
                $this->runViewResolver($resolverInfo, $response, $view);
            }

            // sets http status and commits response to caller
            $response->run();

            if ($response instanceof Console) {
                $this->exitCode = $response->getExitCode();
            }
        } catch (\Throwable $apiException) {
            $this->handleFatal($apiException, $exception);
        } finally {
            $this->handling = false;
        }
    }

    /**
     * Reports and renders a failure that interrupted ordinary error handling
     *
     * @param Throwable $exception Failure being rendered, wrapped or inspected
     * @param ?Throwable $previous Original failure preceding the current
     * reporting failure
     * @return void
     */
    public function handleFatal(
        Throwable $exception,
        ?Throwable $previous = null
    ): void {
        try {
            $this->reporter->report(ErrorType::INTERNAL, $exception, $previous);

            $body = $this->emergencyResolver->resolve($exception, $previous);

            $response = null;
            if (PHP_SAPI !== 'cli') {
                $response = new Http();
                $response->setStatus(HttpStatus::INTERNAL_SERVER_ERROR);
            } else {
                $response = new Console(self::DEFAULT_EXIT_CODE, STDERR);
            }
            $response->setBody($body);
            $response->run();

            if ($response instanceof Console) {
                $this->exitCode = $response->getExitCode();
            }
        } catch (\Throwable $exception) {
            // swallow: emergency path must never recurse
        }
    }

    /**
     * Detects and runs exception controller, if any
     *
     * @param Request $request Current request supplying input values and caller
     * context
     * @return ?View Resolved run controller produced by this front controller
     */
    protected function runController(Request $request): ?View
    {
        if ($className = $request->getRoute()->getController()) {
            $object = $this->reflectionInjector->create($className);
            if ($object instanceof ViewAware) {
                return $object->run();
            } else {
                $object->run();
            }
        }
        return null;
    }

    /**
     * Signals that handling is active. Returns false if handling already
     * started
     *
     * @return bool True when start handling holds for the current state
     */
    private function startHandling(): bool
    {
        if ($this->handling) {
            return false;
        }
        $this->handling = true;
        return true;
    }

    /**
     * Detects resolver to compile view into response body, if not already
     * written
     *
     * @param ResolverInfo $resolverInfo Configured resolver class and output
     * options for the selected format
     * @param Response $response Response whose status, headers or body are
     * being inspected or changed
     * @param View $view View data and optional template selected for rendering
     * @return void No return value
     */
    protected function runViewResolver(
        ResolverInfo $resolverInfo,
        Response $response,
        View $view
    ): void {
        $resolver = $this->reflectionInjector->create(
            $resolverInfo->getViewResolver()
        );
        $response->resolve($view, $resolver);
    }

    /**
     * Generates preliminary body-less response based on information gathered
     * from route and format
     *
     * @param Application $application Parsed application configuration used to
     * select routes and resolvers
     * @param RouteInfo $route Configured route used to dispatch this request
     * @param ResolverInfo $resolverInfo Configured resolver class and output
     * options for the selected format
     * @return Response Resolved generate response produced by this front
     * controller
     * @throws ConfigurationException If required settings or dependencies are
     * missing or invalid
     */
    protected function generateResponse(
        Application $application,
        RouteInfo $route,
        ResolverInfo $resolverInfo
    ): Response {
        if (PHP_SAPI !== 'cli') {
            $detector = new ContentTypeDetector($resolverInfo);
            $contentType = $detector->getContentType();

            $status = $route->getHttpStatus();
            $httpStatus = ($status ?: HttpStatus::INTERNAL_SERVER_ERROR);

            $response = new Http();
            $response->setStatus($httpStatus);
            $response->setHeader("Content-Type", $contentType);
            return $response;
        } else {
            return new Console(
                $route->getExitCode() ?: self::DEFAULT_EXIT_CODE,
                STDERR
            );
        }
    }

    /**
     * Returns the exit status retained by the console response or error handler
     *
     * @return int Exit status retained after the last console error response
     */
    public function getExitCode(): int
    {
        return $this->exitCode;
    }
}
