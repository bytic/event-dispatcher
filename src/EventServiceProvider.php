<?php

namespace ByTIC\EventDispatcher;

use ByTIC\EventDispatcher\Discovery\RegisterDiscoveredEvents;
use ByTIC\EventDispatcher\Dispatcher\EventDispatcher;
use ByTIC\EventDispatcher\Dispatcher\EventDispatcherInterface;
use Nip\Container\ServiceProviders\Providers\AbstractSignatureServiceProvider;
use Nip\Container\ServiceProviders\Providers\BootableServiceProviderInterface;
use Psr\EventDispatcher\EventDispatcherInterface as PsrEventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface as SymfonyEventDispatcherInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface as ContractsEventDispatcherInterface;

/**
 * Class EventServiceProvider
 * @package ByTIC\EventDispatcher
 */
class EventServiceProvider extends AbstractSignatureServiceProvider implements BootableServiceProviderInterface
{
    public const DIPATCHER_NAME = 'events';

    /**
     * The id Symfony and its bundles use for the dispatcher.
     */
    public const SYMFONY_NAME = 'event_dispatcher';

    /**
     * @inheritdoc
     */
    public function register()
    {
        $this->registerDispatcher();
    }

    public function boot()
    {
        $dispatcher = $this->getContainer()->get(static::DIPATCHER_NAME);
        $provider = new RegisterDiscoveredEvents($dispatcher);
        $provider->register();
    }

    protected function registerDispatcher()
    {
        $container = $this->getContainer();
        $container->share(self::DIPATCHER_NAME, function () {
            return new EventDispatcher();
        });

        // All the other ids point to the same dispatcher
        foreach ($this->provides() as $id) {
            if ($id !== self::DIPATCHER_NAME) {
                $container->share($id, function () use ($container) {
                    return $container->get(self::DIPATCHER_NAME);
                });
            }
        }
    }

    /**
     * @inheritdoc
     */
    public function provides(): array
    {
        return [
            self::DIPATCHER_NAME,
            self::SYMFONY_NAME,
            EventDispatcherInterface::class,
            PsrEventDispatcherInterface::class,
            SymfonyEventDispatcherInterface::class,
            ContractsEventDispatcherInterface::class,
        ];
    }
}
