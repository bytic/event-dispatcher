<?php

namespace ByTIC\EventDispatcher\Tests\Fixtures\Listeners;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Records the arguments it is called with.
 */
class FooSubscriber implements EventSubscriberInterface
{
    public array $calls = [];

    public static function getSubscribedEvents(): array
    {
        return ['foo' => ['onFoo', 5]];
    }

    public function onFoo(object $event, ?string $eventName = null, ?object $dispatcher = null): void
    {
        $this->calls[] = [$event, $eventName, $dispatcher];
    }
}
