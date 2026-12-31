# Event dispatcher for bytic

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/event-dispatcher.svg?style=flat-square)](https://packagist.org/packages/bytic/event-dispatcher)
[![Latest Stable Version](https://poser.pugx.org/bytic/event-dispatcher/v/stable)](https://packagist.org/packages/bytic/event-dispatcher)
[![Latest Unstable Version](https://poser.pugx.org/bytic/event-dispatcher/v/unstable)](https://packagist.org/packages/bytic/event-dispatcher)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://img.shields.io/travis/bytic/event-dispatcher/master.svg?style=flat-square)](https://travis-ci.org/bytic/framework)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/event-dispatcher.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/event-dispatcher)
[![StyleCI](https://styleci.io/repos/216234643/shield?branch=master)](https://styleci.io/repos/216234643)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/event-dispatcher.svg?style=flat-square)](https://packagist.org/packages/bytic/event-dispatcher)


## Usage

`EventServiceProvider` registers one dispatcher in the container. It can be fetched as `events`, as `event_dispatcher`
(the id used by Symfony) or by any of the ByTIC, PSR-14 and Symfony `EventDispatcherInterface` names.

`ByTIC\EventDispatcher\Dispatcher\EventDispatcher` works with Symfony subscribers and with the listeners registered by
Symfony's `RegisterListenersPass`. Listeners given by class name, such as `[SendWelcomeMail::class, 'handle']`, are
resolved from the container, or queued if they implement `ShouldQueue`.

### Listeners found in a folder

The classes in the `Listeners` folder of the application, or in the folders of `event-dispatcher.listener_paths`, are
registered by themselves. A listener is a public `handle...()` method with the type of the event, or has Symfony's
attribute:

```php
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(priority: 10)]
class SendWelcomeMail
{
    public function __invoke(UserRegistered $event): void
    {
    }
}
```

The attribute also works on methods. The found listeners are cached, so clear the cache after adding one.

### Queued listeners

A listener that implements `ByTIC\EventDispatcher\Queue\Listeners\ShouldQueue` runs in a job of `bytic/queue`, for
any event object that can be serialized. Its public properties `connection`, `queue` and `delay` say where and when.
With the `messenger` driver of `bytic/queue`, Symfony Messenger runs it.

### With Symfony bundles

In a container built by a Symfony kernel, add `EventDispatcherPass`, so that bundles and ByTIC packages share the same
dispatcher:

```php
use ByTIC\EventDispatcher\DependencyInjection\EventDispatcherPass;

protected function build(ContainerBuilder $container): void
{
    $container->addCompilerPass(new EventDispatcherPass());
}
```

A custom `event_dispatcher` class set by the application is kept.
