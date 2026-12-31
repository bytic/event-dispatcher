<?php

namespace ByTIC\EventDispatcher\Queue\Listeners;

use ByTIC\EventDispatcher\Events\EventInterface;
use ByTIC\EventDispatcher\Listeners\ListenerInterface;
use ByTIC\Queue\JobQueue\Bus\PendingDispatch;
use ByTIC\Queue\JobQueue\Jobs\Job;
use ReflectionClass;

/**
 * Class CallQueuedListener
 * @package ByTIC\EventDispatcher\Queue\Listeners
 */
class CallQueuedListener implements ListenerInterface
{
    protected $listener;

    protected $listenerObject;

    /**
     * @inheritDoc
     */
    public function handle(object $event)
    {
        $this->queueEvent($event);
    }

    /**
     * @param mixed $listener
     */
    public function setListener($listener): void
    {
        $this->listener = $listener;
        $class = $listener[0];
        try {
            $this->listenerObject = (new ReflectionClass($class))->newInstanceWithoutConstructor();
        } catch (\ReflectionException $e) {
        }
    }

    /**
     * @param EventInterface $event
     */
    protected function queueEvent(object $event)
    {
        $job = new Job([self::class, 'callListener']);

        if (isset($this->listenerObject->connection)) {
            $job->onConnection($this->listenerObject->connection);
        }
        if (isset($this->listenerObject->queue)) {
            $job->onQueue($this->listenerObject->queue);
        }
        if (isset($this->listenerObject->delay)) {
            $job->delay($this->listenerObject->delay);
        }
        $job->arguments([$this->listener[0], $this->listener[1], $event]);

        (new PendingDispatch($job));
    }

    /**
     * Runs in the queue worker. The listener is created there, from the container when there is one.
     */
    public static function callListener(string $class, string $method, object $event): void
    {
        $listener = function_exists('app') ? app($class) : new $class();
        $listener->{$method}($event);
    }
}
