<?php

namespace ByTIC\EventDispatcher\Tests\Discovery;

use ByTIC\EventDispatcher\Discovery\RegisterDiscoveredEvents;
use ByTIC\EventDispatcher\Tests\AbstractTest;
use ByTIC\EventDispatcher\Tests\Fixtures\Events\Event;
use Mockery;
use Mockery\Mock;

/**
 * Class DiscoverProviderTest
 * @package ByTIC\EventDispatcher\Tests\Discovery
 */
class DiscoverProviderTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();

        // The discovered events are cached, so one test must not see those of another
        app('cache.store')->clear();
    }

    public function test_discover()
    {
        $dispatcher = $this->newMockDispatcher();

        $provider = new RegisterDiscoveredEvents($dispatcher);
        $provider->addDiscoveryPath(TEST_FIXTURE_PATH . '/Listeners');
        $provider->register();

        $listeners = $dispatcher->getListeners(get_class(new Event()));

        self::assertGreaterThanOrEqual(2, count($listeners));
    }

    public function test_discover_once()
    {
        /** @var Mock|RegisterDiscoveredEvents $provider */
        $provider = Mockery::mock(RegisterDiscoveredEvents::class, [$this->newMockDispatcher()])
            ->shouldAllowMockingProtectedMethods()
            ->makePartial();
        $provider->shouldReceive('doDiscovery')->once()->andReturn([]);
        $provider->addDiscoveryPath(TEST_FIXTURE_PATH . '/Listeners');

        $provider->register();
        $provider->register();
        $provider->register();
    }
}
