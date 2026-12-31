<?php

namespace ByTIC\EventDispatcher\Tests\Discovery;

use ByTIC\EventDispatcher\Discovery\DiscoverEvents;
use ByTIC\EventDispatcher\Discovery\RegisterDiscoveredEvents;
use ByTIC\EventDispatcher\Dispatcher\EventDispatcher;
use ByTIC\EventDispatcher\Tests\AbstractTest;
use ByTIC\EventDispatcher\Tests\Fixtures\AttributeListeners\InvokableListener;
use ByTIC\EventDispatcher\Tests\Fixtures\AttributeListeners\MethodListener;
use ByTIC\EventDispatcher\Tests\Fixtures\Events\Event;

class AttributeListenersTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();
        app('cache.store')->clear();
        InvokableListener::$calls = [];
    }

    public function testAttributesAreDiscovered()
    {
        $events = DiscoverEvents::within(TEST_FIXTURE_PATH . '/AttributeListeners');
        ksort($events[Event::class]);

        self::assertSame([
            [InvokableListener::class, '__invoke', 10],
            [MethodListener::class, 'handleFirst', 20],
        ], array_values($events[Event::class]));
        self::assertSame(
            [[InvokableListener::class, 'onUserRegistered', 0]],
            array_values($events['user.registered'])
        );
        self::assertArrayNotHasKey('elsewhere', $events);
    }

    public function testListenersAreCalledByPriority()
    {
        $dispatcher = new EventDispatcher();
        $this->register($dispatcher);

        $dispatcher->dispatch(new Event());
        self::assertSame(['method', 'invoke'], InvokableListener::$calls);

        $dispatcher->dispatch(new Event(), 'user.registered');
        self::assertSame(['method', 'invoke', 'registered'], InvokableListener::$calls);
    }

    public function testListenerRegisteredBySymfonyIsNotCalledTwice()
    {
        $dispatcher = new EventDispatcher();
        // The form that RegisterListenersPass uses
        $dispatcher->addListener(Event::class, [fn () => new InvokableListener(), '__invoke'], 10);
        $this->register($dispatcher);

        $dispatcher->dispatch(new Event());
        self::assertSame(['method', 'invoke'], InvokableListener::$calls);
    }

    private function register(EventDispatcher $dispatcher): void
    {
        $provider = new RegisterDiscoveredEvents($dispatcher);
        $provider->addDiscoveryPath(TEST_FIXTURE_PATH . '/AttributeListeners');
        $provider->register();
    }
}
