<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

final class EventListenerPropertyTest extends TestCase
{
    use TestTrait;

    public function testInvalidListenersAreRejected(): void
    {
        $this->expectException(Doctrine_EventListener_Exception::class);
        (new Doctrine_EventListener_Chain())->add(new stdClass());
    }

    public function testConnectionEventsReachEachRegisteredListenerInOrder(): void
    {
        $hooks = array_filter(
            get_class_methods(Doctrine_EventListener_Chain::class),
            static fn(string $method): bool => str_starts_with($method, 'pre') || str_starts_with($method, 'post'),
        );
        $this->forAll(Generators::seq(Generators::elements([null, 'audit', 'log'])))->withMaxSize(12)
            ->then(function (array $names) use ($hooks): void {
                $chain = new Doctrine_EventListener_Chain();
                $active = [];
                $calls = [];
                foreach ($names as $index => $name) {
                    $listener = new PropertyRecordListener(
                        static function (string $hook, Doctrine_Event $event) use (&$calls, $index): void {
                            $calls[] = [$index, $hook, $event];
                        },
                    );
                    $chain->add($listener, $name);
                    if ($name === null) {
                        $active[] = $index;
                    } else {
                        $active[$name] = $index;
                    }
                    self::assertSame($listener, $chain->get($name ?? array_key_last($active)));
                }

                $expected = [];
                foreach ($hooks as $hook) {
                    $event = new Doctrine_Event(null, Doctrine_Event::CONN_QUERY);
                    $chain->$hook($event);
                    foreach ($active as $index) {
                        $expected[] = [$index, $hook, $event];
                    }
                }
                self::assertSame($expected, $calls, json_encode($names, JSON_THROW_ON_ERROR));
            });
    }
}
