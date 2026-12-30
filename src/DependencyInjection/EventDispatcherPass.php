<?php

namespace ByTIC\EventDispatcher\DependencyInjection;

use ByTIC\EventDispatcher\Dispatcher\EventDispatcher;
use ByTIC\EventDispatcher\Dispatcher\EventDispatcherInterface;
use ByTIC\EventDispatcher\EventServiceProvider;
use Psr\EventDispatcher\EventDispatcherInterface as PsrEventDispatcherInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher as SymfonyEventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface as SymfonyEventDispatcherInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface as ContractsEventDispatcherInterface;

/**
 * Makes a container built by a Symfony kernel use the ByTIC dispatcher, so that
 * bundles and ByTIC packages share the same listeners.
 *
 * Register it with the default type (before optimization): the dispatcher must be
 * replaced before Symfony decorates it in debug mode.
 */
class EventDispatcherPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $name = EventServiceProvider::SYMFONY_NAME;
        if (!$container->has($name)) {
            return;
        }

        $definition = $container->findDefinition($name);
        $class = $container->getParameterBag()->resolveValue($definition->getClass());
        // Leave a dispatcher chosen by the application alone
        if ($class === SymfonyEventDispatcher::class) {
            $definition->setClass(EventDispatcher::class);
            $class = EventDispatcher::class;
        }
        $definition->setPublic(true);

        $aliases = [
            EventServiceProvider::DIPATCHER_NAME,
            PsrEventDispatcherInterface::class,
            SymfonyEventDispatcherInterface::class,
            ContractsEventDispatcherInterface::class,
        ];
        if (is_a($class, EventDispatcherInterface::class, true)) {
            $aliases[] = EventDispatcherInterface::class;
        }
        foreach ($aliases as $alias) {
            $container->setAlias($alias, $name)->setPublic(true);
        }
    }
}
