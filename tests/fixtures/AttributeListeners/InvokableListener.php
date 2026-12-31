<?php

namespace ByTIC\EventDispatcher\Tests\Fixtures\AttributeListeners;

use ByTIC\EventDispatcher\Tests\Fixtures\Events\Event;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(priority: 10)]
#[AsEventListener(event: 'user.registered')]
#[AsEventListener(event: 'elsewhere', dispatcher: 'security.event_dispatcher.main')]
class InvokableListener
{
    public static array $calls = [];

    public function __invoke(Event $event): void
    {
        self::$calls[] = 'invoke';
    }

    public function onUserRegistered(object $event): void
    {
        self::$calls[] = 'registered';
    }
}
