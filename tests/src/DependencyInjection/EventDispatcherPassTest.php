<?php

namespace ByTIC\EventDispatcher\Tests\DependencyInjection;

use ByTIC\EventDispatcher\DependencyInjection\EventDispatcherPass;
use ByTIC\EventDispatcher\Dispatcher\EventDispatcher;
use ByTIC\EventDispatcher\Dispatcher\EventDispatcherInterface;
use ByTIC\EventDispatcher\Tests\AbstractTest;
use ByTIC\EventDispatcher\Tests\Fixtures\Events\Event;
use ByTIC\EventDispatcher\Tests\Fixtures\Listeners\FooSubscriber;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\DependencyInjection\RegisterListenersPass;
use Symfony\Component\EventDispatcher\EventDispatcher as SymfonyEventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface as SymfonyEventDispatcherInterface;

class EventDispatcherPassTest extends AbstractTest
{
    public function testTaggedSubscribersReachTheSharedDispatcher()
    {
        $container = $this->newContainer(SymfonyEventDispatcher::class);
        $container->register('subscriber', FooSubscriber::class)
            ->setPublic(true)
            ->addTag('kernel.event_subscriber');
        $container->compile();

        $dispatcher = $container->get('events');
        self::assertInstanceOf(EventDispatcher::class, $dispatcher);
        self::assertSame($dispatcher, $container->get('event_dispatcher'));
        self::assertSame($dispatcher, $container->get(EventDispatcherInterface::class));
        self::assertSame($dispatcher, $container->get(SymfonyEventDispatcherInterface::class));

        $dispatcher->dispatch(new Event(), 'foo');
        self::assertCount(1, $container->get('subscriber')->calls);
    }

    public function testCustomDispatcherIsKept()
    {
        $custom = new class () extends SymfonyEventDispatcher {
        };
        $container = $this->newContainer(get_class($custom));
        $container->compile();

        self::assertInstanceOf(get_class($custom), $container->get('events'));
        self::assertFalse($container->has(EventDispatcherInterface::class));
    }

    public function testContainerWithoutDispatcher()
    {
        $container = new ContainerBuilder();
        $container->addCompilerPass(new EventDispatcherPass());
        $container->compile();

        self::assertFalse($container->has('events'));
    }

    private function newContainer(string $class): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register('event_dispatcher', $class);
        $container->addCompilerPass(new EventDispatcherPass());
        $container->addCompilerPass(new RegisterListenersPass());

        return $container;
    }
}
