<?php

namespace ByTIC\EventDispatcher\Dispatcher\Traits;

use ByTIC\EventDispatcher\Queue\Dispatcher\QueuedListenerTrait;
use Closure;
use Nip\Utility\Str;

/**
 * Trait MakeListenerTrait
 * @package ByTIC\EventDispatcher\Dispatcher\Traits
 */
trait MakeListenerTrait
{
    use QueuedListenerTrait;

    /**
     * Closures created for class based listeners, by "class@method", so that
     * the same listener can be found again when it is removed.
     *
     * @var array<string, Closure>
     */
    private array $classListeners = [];

    /**
     * {@inheritdoc}
     */
    public function addListener(string $eventName, callable|array $listener, int $priority = 0): void
    {
        parent::addListener($eventName, $this->prepareListener($listener), $priority);
    }

    /**
     * {@inheritdoc}
     */
    public function removeListener(string $eventName, callable|array $listener): void
    {
        parent::removeListener($eventName, $this->prepareListener($listener));
    }

    /**
     * {@inheritdoc}
     */
    public function getListenerPriority(string $eventName, callable|array $listener): ?int
    {
        return parent::getListenerPriority($eventName, $this->prepareListener($listener));
    }

    /**
     * Objects, closures and the lazy [Closure, method] pairs added by Symfony's
     * RegisterListenersPass are left to the Symfony dispatcher. Only listeners
     * given by class name have to be resolved from the container or queued.
     */
    private function prepareListener(callable|array $listener): callable|array
    {
        if (is_object($listener)) {
            return $listener;
        }

        if (is_array($listener) && is_object($listener[0] ?? null)) {
            return $listener;
        }

        if (is_array($listener) && is_string($listener[0] ?? null)) {
            $key = $listener[0] . '@' . ($listener[1] ?? '__invoke');

            return $this->classListeners[$key] ??= $this->makeListener($listener);
        }

        return $this->makeListener($listener);
    }

    /**
     * Register an event listener with the dispatcher.
     *
     * @param Closure|string|array $listener
     * @return Closure
     */
    public function makeListener($listener): Closure
    {
        if (is_string($listener) || is_array($listener)) {
            return $this->createClassListener($listener);
        }
        if (is_object($listener)) {
            return $this->createObjectListener($listener);
        }

        return function ($event) use ($listener) {
            return $listener($event);
        };
    }

    /**
     * Create a class based listener using the IoC container.
     *
     * @param string $listener
     * @return Closure
     */
    protected function createClassListener($listener): Closure
    {
        return function ($event) use ($listener) {
            return call_user_func_array(
                $this->createClassCallable($listener),
                [$event]
            );
        };
    }

    /**
     * @param $listener
     * @return Closure
     */
    protected function createObjectListener($listener): Closure
    {
        return function ($event) use ($listener) {
            return $listener($event);
        };
    }

    /**
     * Create the class based event callable.
     *
     * @param string|array $listener
     * @return callable
     */
    protected function createClassCallable($listener)
    {
        [$class, $method] = $this->parseClassCallable($listener);

        if ($this->handlerShouldBeQueued($class)) {
            return $this->createQueuedHandlerCallable($class, $method);
        }

        $listenerObject = is_object($class) ? $class : app($class);
        return [$listenerObject, $method];
    }

    /**
     * Parse the class listener into class and method.
     *
     * @param string|array $listener
     * @return array
     */
    protected function parseClassCallable($listener)
    {
        if (is_array($listener)) {
            return $listener;
        }
        return Str::parseCallback($listener, 'handle');
    }
}
