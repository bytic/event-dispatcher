<?php

namespace ByTIC\EventDispatcher\Discovery;

use LogicException;
use Nip\Utility\Oop;
use Nip\Utility\Reflector;
use Nip\Utility\Str;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Class DiscoverEvents
 * @package ByTIC\EventDispatcher\ListenerProviders\Discover
 *
 * @internal
 */
class DiscoverEvents
{
    /**
     * Get all of the events and listeners by searching the given listener directory.
     *
     * @param array|string $listenerPaths
     * @return array
     */
    public static function within($listenerPaths): array
    {
        return static::getListenerEvents(
            static::getListenerClasses($listenerPaths)
        );
    }

    /**
     * @param array|string $paths
     * @return array
     */
    protected static function getListenerClasses($paths): iterable
    {
        $paths = is_array($paths) ? $paths : [$paths];
        $files = (new Finder())->files()->in($paths);

        foreach ($files as $file) {
            yield from static::classFromFile($file);
        }
    }

    /**
     * Extract the class name from the given file path.
     *
     * @param \SplFileInfo $file
     * @param string $basePath
     * @return array
     */
    protected static function classFromFile(SplFileInfo $file)
    {
        return Oop::classesInFile($file);
    }

    /**
     * @param array $listeners
     * @return array
     */
    protected static function getListenerEvents(iterable $listeners): array
    {
        $return = [];
        foreach ($listeners as $listener) {
            $return = static::getListenerEventsFromClass($listener, $return);
        }
        return array_filter($return);
    }

    /**
     * @param string $class
     * @param $listenerEvents
     * @return array
     */
    protected static function getListenerEventsFromClass(string $class, $listenerEvents = []): array
    {
        try {
            $listener = new ReflectionClass($class);
            foreach ($listener->getMethods() as $method) {
                if (!$method->isPublic()) {
                    continue;
                }
                if (!Str::is('handle*', $method->name) ||
                    !isset($method->getParameters()[0])) {
                    continue;
                }
                $events = Reflector::getParameterClassNames($method->getParameters()[0]);
                foreach ($events as $event) {
                    $key = $listener->name . '@' . $method->name;
                    $listenerEvents[$event][$key] = [$listener->getName(), $method->getName()];
                }
            }
            $listenerEvents = static::addAttributeListeners($listener, $listenerEvents);
        } catch (ReflectionException $e) {
        }
        return $listenerEvents;
    }

    /**
     * Listeners marked with Symfony's #[AsEventListener]. They have their priority as third value.
     */
    private static function addAttributeListeners(ReflectionClass $class, array $listenerEvents): array
    {
        if (!$class->isInstantiable()) {
            return $listenerEvents;
        }

        foreach ($class->getAttributes(AsEventListener::class) as $attribute) {
            $attribute = $attribute->newInstance();
            $method = $attribute->method ?? static::guessListenerMethod($class, $attribute->event);
            $listenerEvents = static::addAttributeListener($class, $method, $attribute, $listenerEvents);
        }

        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            foreach ($method->getAttributes(AsEventListener::class) as $attribute) {
                $listenerEvents = static::addAttributeListener(
                    $class,
                    $method->getName(),
                    $attribute->newInstance(),
                    $listenerEvents
                );
            }
        }

        return $listenerEvents;
    }

    private static function addAttributeListener(
        ReflectionClass $class,
        string $method,
        AsEventListener $attribute,
        array $listenerEvents
    ): array {
        if ($attribute->dispatcher !== null && !in_array($attribute->dispatcher, ['events', 'event_dispatcher'], true)) {
            return $listenerEvents;
        }
        if (!$class->hasMethod($method)) {
            throw new LogicException(
                sprintf('The event listener "%s" has no method "%s".', $class->getName(), $method)
            );
        }

        $events = [$attribute->event];
        if ($attribute->event === null) {
            $parameter = $class->getMethod($method)->getParameters()[0] ?? null;
            $events = $parameter ? Reflector::getParameterClassNames($parameter) : [];
        }
        if ($events === []) {
            throw new LogicException(sprintf(
                'Set the event of #[AsEventListener] on "%s", or give the first argument of "%s" the type of the event.',
                $class->getName(),
                $method
            ));
        }

        foreach ($events as $event) {
            $key = $class->getName() . '@' . $method;
            $listenerEvents[$event][$key] = [$class->getName(), $method, $attribute->priority ?? 0];
        }

        return $listenerEvents;
    }

    /**
     * The same rules as in Symfony: "on" and the name of the event, or __invoke().
     */
    private static function guessListenerMethod(ReflectionClass $class, ?string $event): string
    {
        if ($event === null) {
            return '__invoke';
        }

        $name = preg_replace_callback(
            ['/(?<=\b|_)[a-z]/i', '/[^a-z0-9]/i'],
            fn (array $matches): string => strtoupper($matches[0]),
            $event
        );
        $method = 'on' . preg_replace('/[^a-z0-9]/i', '', $name);

        return !$class->hasMethod($method) && $class->hasMethod('__invoke') ? '__invoke' : $method;
    }
}
