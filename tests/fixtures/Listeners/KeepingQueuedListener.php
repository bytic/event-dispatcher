<?php

namespace ByTIC\EventDispatcher\Tests\Fixtures\Listeners;

use ByTIC\EventDispatcher\Queue\Listeners\CallQueuedListener;

class KeepingQueuedListener extends CallQueuedListener
{
    public ?object $queued = null;

    protected function queueEvent(object $event)
    {
        $this->queued = $event;
    }
}
