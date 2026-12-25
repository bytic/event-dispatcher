<?php

namespace ByTIC\EventDispatcher\Tests;

use ByTIC\EventDispatcher\Dispatcher\EventDispatcher;
use ByTIC\EventDispatcher\EventServiceProvider;
use Nip\Container\Container;
use Psr\EventDispatcher\EventDispatcherInterface as PsrEventDispatcherInterface;

/**
 * Class EventServiceProviderTest
 * @package ByTIC\EventDispatcher\Tests
 */
class EventServiceProviderTest extends AbstractTest
{
    protected $provider;

    public function testRegister()
    {
        self::assertFalse($this->provider->getContainer()->has('events'));

        $this->provider->register();

        self::assertTrue($this->provider->getContainer()->has('events'));
    }

    /**
     * Every provided id has to resolve to the same dispatcher.
     */
    public function testProvidedIdsShareTheDispatcher()
    {
        $container = $this->provider->getContainer();
        $container->addServiceProvider($this->provider);
        $dispatcher = $container->get('events');

        self::assertInstanceOf(EventDispatcher::class, $dispatcher);
        foreach ($this->provider->provides() as $id) {
            self::assertSame($dispatcher, $container->get($id), $id);
        }
    }

    public function testDispatcherResolvedByInterfaceFirst()
    {
        $container = $this->provider->getContainer();
        $container->addServiceProvider($this->provider);

        self::assertSame($container->get(PsrEventDispatcherInterface::class), $container->get('events'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container();
        Container::setInstance($container);

        $this->provider = new EventServiceProvider();
        $this->provider->setContainer($container);
    }
}
