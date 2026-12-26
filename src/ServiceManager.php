<?php

/**
 * Inane: Services
 *
 * Service Manager.
 *
 * $Id$
 *
 * $Date$
 *
 * PHP version 8.6
 *
 * @author   Philip Michael Raab<philip@cathedral.co.za>
 * @package  inanepain\services
 * @category services
 *
 * @license  UNLICENSE
 * @license  https://unlicense.org/UNLICENSE UNLICENSE
 */

declare(strict_types = 1);

namespace Inane\ServiceManager;

use Inane\Config\ConfigAware\{
    ConfigAwareAttribute,
    ConfigAwareTrait};
use Inane\ServiceManager\Exception\NotFoundException;
use Inane\Stdlib\{
    Array\OptionsInterface,
    Exception\RuntimeException,
    Options};
use Psr\Container\ContainerInterface;
use ReflectionObject;

use function call_user_func;

/**
 * The ServiceManager class is responsible for managing and providing access to services.
 * It allows for the registration of services along with their respective factory functions and
 * supports caching to optimise service retrieval.
 *
 * @version $Version$
 */
#[ConfigAwareAttribute(false)]
class ServiceManager implements ContainerInterface {
    /**
     * Trait ConfigAwareTrait
     *
     * Provides functionality for managing and accessing configuration settings.
     * Classes using this trait can store, retrieve, and work with configuration data.
     *
     * Implementing classes should ensure that the configuration is provided in an
     * appropriate format (e.g., array or object) and handle the edge cases for
     * undefined or missing configuration settings.
     */
    use ConfigAwareTrait;

    //#region Properties
    /**
     * instance
     *
     * @var static The ServiceManager instance
     */
    private static ServiceManager $instance;

    /**
     * @var OptionsInterface<class-string, array> Services container
     */
    private OptionsInterface $services;
    //#endregion Properties

    /**
     * Creates and initialises a new service manager instance with the given services.
     *
     * @param OptionsInterface $config config
     *
     * @return static A newly created service manager instance populated with the provided services.
     * @throws RuntimeException
     */
    public static function createServiceManager(OptionsInterface $config): static {
        if (isset(static::$instance)) return static::$instance;

        static::$instance = new static();
        static::$instance->config = $config;
        static::$instance->services = new Options();

        foreach($config->{__CLASS__}?->services ?? $config->services ?? [] as $id => $function) {
            static::$instance->register($id, $function);
        }

        return static::$instance;
    }

    /**
     *  @static       getInstance
     *
     *
     * @return static
     *
     * @throws RuntimeException
     */
    public static function getInstance(): static {
        return static::$instance ?? static::$instance = static::createServiceManager(new Options());
    }

    /**
     * Retrieves the configuration object.
     *
     * This method returns the configuration object associated with the instance.
     *
     * @return OptionsInterface The configuration object.
     */
    public function getConfig(): OptionsInterface {
        return $this->config;
    }

    #region Service Management

    /**
     * Registers a new service with the specified name and factory.
     *
     * @param class-string $id      The name of the service to register.
     * @param callable     $factory A callable factory responsible for creating the service instance.
     *
     * @return void
     * @throws RuntimeException
     */
    public function register(string $id, callable $factory): void {
        $this->services->set($id, [
            'factory' => $factory,
            'instance'  => null,
        ]);
    }

    /**
     * Checks if a service exists by its name.
     *
     * Determines whether a service with the specified name has been registered.
     *
     * @param class-string $id The name of the service to check for existence.
     *
     * @return bool True if the service exists, false otherwise.
     */
    public function has(string $id): bool {
        return $this->services->has($id);
    }

    /**
     * Retrieves a service by its id.
     *
     * A service is only built if it has not been cached. This method always returns the same instance of the service.
     *
     * @template T of object
     *
     * @param class-string<T> $id The id of the service to retrieve.
     *
     * @return T The cached instance of the service.
     *
     * @throws NotFoundException If the specified service is not found.
     */
    public function get(string $id): mixed {
        if (!$this->has($id)) {
            throw new NotFoundException("Service '$id' not found.");
        }

        if ($instance = $this->services->{$id}->instance) return $instance;

        $instance = $this->build($id);
        $this->services->{$id}->set('instance', $instance);

        return $instance;
    }

    /**
     * Builds a service by invoking its factory method.
     *
     * This always returns a new instance of the service.
     *
     * @template T of object
     *
     * @param class-string<T> $id The id of the service to build.
     *
     * @return T The instance of invoking the service's factory method.
     *
     * @throws NotFoundException If the specified service is not found.
     */
    public function build(string $id): mixed {
        if (!$this->has($id)) {
            throw new NotFoundException("Service '$id' not found.");
        }

        $object =  call_user_func($this->services->{$id}->factory, $this); // Pass the service manager for dependency resolution

        $reflection = new ReflectionObject($object);
        foreach($reflection->getAttributes() as $classAttribute) {
            if ($this->config->{__CLASS__}->attributes->has($classAttribute->getName())) {
                $this->config->{__CLASS__}->attributes->get($classAttribute->getName())($object);
            }
        }

        return $object;
    }
    #endregion Service Management
}
