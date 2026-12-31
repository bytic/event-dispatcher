<?php

namespace ByTIC\EventDispatcher\Tests\Fixtures\AttributeListeners;

use ByTIC\EventDispatcher\Tests\Fixtures\Events\Event;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

class MethodListener
{
    #[AsEventListener(priority: 20)]
    public function handleFirst(Event $event): void
    {
        InvokableListener::$calls[] = 'method';
    }
}
