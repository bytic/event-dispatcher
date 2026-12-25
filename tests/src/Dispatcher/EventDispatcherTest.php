<?php

namespace ByTIC\EventDispatcher\Tests\Dispatcher;

use ByTIC\EventDispatcher\Dispatcher\EventDispatcher;
use ByTIC\EventDispatcher\Tests\AbstractTest;
use ByTIC\EventDispatcher\Tests\Fixtures\Events\Event;
use ByTIC\EventDispatcher\Tests\Fixtures\Listeners\FooSubscriber;
use ByTIC\EventDispatcher\Tests\Fixtures\Listeners\SimpleListener;
use Nip\Container\Container;

/**
 * The dispatcher must behave as Symfony's own.
 */
class EventDispatcherTest extends AbstractTest
{
    public function testSubscriberReceivesAllArguments()
    {
        $dispatcher = new EventDispatcher();
        $subscriber = new FooSubscriber();
        $dispatcher->addSubscriber($subscriber);

        $event = new Event();
        $dispatcher->dispatch($event, 'foo');

        self::assertSame([[$event, 'foo', $dispatcher]], $subscriber->calls);
        self::assertSame(5, $dispatcher->getListenerPriority('foo', [$subscriber, 'onFoo']));
        self::assertCount(1, $dispatcher->getListeners());
    }

    public function testSubscriberCanBeRemoved()
    {
        $dispatcher = new EventDispatcher();
        $subscriber = new FooSubscriber();
        $dispatcher->addSubscriber($subscriber);
        $dispatcher->removeSubscriber($subscriber);

        self::assertFalse($dispatcher->hasListeners('foo'));
    }

    public function testLazyListener()
    {
        $dispatcher = new EventDispatcher();
        $subscriber = new FooSubscriber();
        $dispatcher->addListener('foo', [fn () => $subscriber, 'onFoo']);
        $dispatcher->dispatch(new Event(), 'foo');

        self::assertCount(1, $subscriber->calls);
    }

    public function testClassListenerIsResolvedFromContainer()
    {
        $listener = new SimpleListener();
        Container::getInstance()->set(SimpleListener::class, $listener);

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener('foo', [SimpleListener::class, 'handle'], 3);
        $dispatcher->dispatch(Event::named('foo'), 'foo');

        self::assertTrue($listener->invoked('foo'));
        self::assertSame(3, $dispatcher->getListenerPriority('foo', [SimpleListener::class, 'handle']));

        $dispatcher->removeListener('foo', [SimpleListener::class, 'handle']);
        self::assertFalse($dispatcher->hasListeners('foo'));
    }
}
