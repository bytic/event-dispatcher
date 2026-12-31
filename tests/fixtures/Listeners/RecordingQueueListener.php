<?php

namespace ByTIC\EventDispatcher\Tests\Fixtures\Listeners;

use ByTIC\EventDispatcher\Queue\Listeners\ShouldQueue;

class RecordingQueueListener implements ShouldQueue
{
    public static array $events = [];

    public function handle($event): void
    {
        self::$events[] = $event;
    }
}
