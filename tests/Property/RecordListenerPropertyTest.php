<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

final class RecordListenerPropertyTest extends TestCase
{
    use TestTrait;

    public function testOnlyEnabledListenersRunOnceInRegistrationOrder(): void
    {
        $hooks = array_filter(
            get_class_methods(Doctrine_Record_Listener::class),
            static fn(string $method): bool => str_starts_with($method, 'pre') || str_starts_with($method, 'post'),
        );
        $options = [
            true,
            false,
            [],
            ['preSave', 'postSave'],
            array_filter($hooks, static fn(string $hook): bool => str_starts_with($hook, 'pre')),
            array_filter($hooks, static fn(string $hook): bool => str_starts_with($hook, 'post')),
        ];
        $registrations = [];
        foreach ([null, 'audit', 'notify'] as $name) {
            foreach ($options as $disabled) {
                $registrations[] = [$name, $disabled];
            }
        }

        $this->forAll(Generators::seq(Generators::elements($registrations)), Generators::elements($options))
            ->withMaxSize(18)->then(function (array $entries, bool|array $disabled) use ($hooks): void {
                $chain = new Doctrine_Record_Listener_Chain();
                $chain->setOption('disabled', $disabled);
                $calls = [];
                $active = [];
                foreach ($entries as $index => [$name, $blocked]) {
                    $listener = new PropertyRecordListener(
                        static function (string $hook, Doctrine_Event $event) use (&$calls, $index): void {
                            $calls[] = [$index, $hook, spl_object_id($event)];
                        },
                        $blocked,
                    );
                    $chain->add($listener, $name);
                    // Replacing a named listener keeps its position. Anonymous entries are independent.
                    $active[$name ?? $index] = [$index, $blocked];
                }
                $expected = [];
                foreach ($hooks as $hook) {
                    $event = new Doctrine_Event(null, Doctrine_Event::RECORD_SAVE);
                    $chain->$hook($event);
                    if ($disabled === true || in_array($hook, (array) $disabled, true)) {
                        continue;
                    }
                    foreach ($active as [$index, $blocked]) {
                        if ($blocked !== true && !in_array($hook, (array) $blocked, true)) {
                            $expected[] = [$index, $hook, spl_object_id($event)];
                        }
                    }
                }
                self::assertSame($expected, $calls, json_encode([$entries, $disabled], JSON_THROW_ON_ERROR));
            });
    }
}
