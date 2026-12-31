<?php

namespace ByTIC\EventDispatcher\Tests\Queue\Listeners;

use ByTIC\EventDispatcher\Queue\Listeners\CallQueuedListener;
use ByTIC\EventDispatcher\Tests\AbstractTest;
use ByTIC\EventDispatcher\Tests\Fixtures\Listeners\KeepingQueuedListener;
use ByTIC\EventDispatcher\Tests\Fixtures\Listeners\RecordingQueueListener;
use ByTIC\Queue\JobQueue\Jobs\Job;
use Symfony\Contracts\EventDispatcher\Event;

class CallQueuedListenerTest extends AbstractTest
{
    public function testJobCallsTheListener()
    {
        RecordingQueueListener::$events = [];
        $event = new Event();
        $job = new Job([CallQueuedListener::class, 'callListener']);
        $job->arguments([RecordingQueueListener::class, 'handle', $event]);

        // As the queue worker does it
        Job::fromPayload($job->createPayload())->fire();

        self::assertCount(1, RecordingQueueListener::$events);
        self::assertInstanceOf(Event::class, RecordingQueueListener::$events[0]);
    }

    public function testAnyEventReachesTheQueue()
    {
        $listener = new KeepingQueuedListener();
        $event = new Event();
        $listener->handle($event);

        self::assertSame($event, $listener->queued);
    }
}
