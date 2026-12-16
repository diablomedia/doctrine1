<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class Doctrine_Record_ListenerChainTestCase extends TestCase
{
    public function testListenerOptionsDistinguishFalseFromMissing(): void
    {
        foreach ([new Doctrine_Record_Listener(), new Doctrine_Record_Listener_Chain()] as $listener) {
            $listener->setOption('enabled', false);
            self::assertFalse($listener->getOption('enabled'));
            self::assertNull($listener->getOption('unknown'));
        }
    }

    public function testNamedListenersDoNotReplaceNumberedListeners(): void
    {
        $chain  = new Doctrine_Record_Listener_Chain();
        $first  = new Doctrine_Record_Listener();
        $second = new Doctrine_Record_Listener();
        $chain->add($first);
        $chain->add($second, 'audit');

        self::assertSame($first, $chain->get(0));
        self::assertSame($second, $chain->get('audit'));
        self::assertNull($chain->get('unknown'));
    }

    public function testRejectsObjectsThatCannotHandleRecordEvents(): void
    {
        $chain = new Doctrine_Record_Listener_Chain();
        $this->expectException(Doctrine_EventListener_Exception::class);
        $chain->add(new stdClass());
    }

    public static function hooks(): iterable
    {
        foreach ([
            'preSerialize', 'postSerialize', 'preUnserialize', 'postUnserialize',
            'preDqlSelect', 'preDqlUpdate', 'preDqlDelete',
            'preSave', 'postSave', 'preInsert', 'postInsert', 'preUpdate', 'postUpdate',
            'preDelete', 'postDelete', 'preHydrate', 'postHydrate', 'preValidate', 'postValidate',
        ] as $hook) {
            yield $hook => [$hook];
        }
    }

    #[DataProvider('hooks')]
    public function testDisabledListenersDoNotBlockOtherListeners(string $hook): void
    {
        $event     = new Doctrine_Event($this, Doctrine_Event::RECORD_SAVE);
        $chain     = new Doctrine_Record_Listener_Chain();
        $otherHook = $hook === 'preSave' ? 'postSave' : 'preSave';
        $chain->setOption('disabled', [$otherHook]);

        foreach ([true, [$hook]] as $disabled) {
            $listener = $this->createPartialMock(Doctrine_Record_Listener::class, [$hook]);
            $listener->setOption('disabled', $disabled);
            $listener->expects(self::never())->method($hook);
            $chain->add($listener);
        }

        $active = $this->createPartialMock(Doctrine_Record_Listener::class, [$hook]);
        $active->setOption('disabled', [$otherHook]);
        $active->expects(self::once())->method($hook)->with(self::identicalTo($event));
        $chain->add($active);
        $chain->$hook($event);
    }

    #[DataProvider('hooks')]
    public function testChainCanDisableOneHookOrAllHooks(string $hook): void
    {
        $chain    = new Doctrine_Record_Listener_Chain();
        $listener = $this->createPartialMock(Doctrine_Record_Listener::class, [$hook]);
        $listener->expects(self::never())->method($hook);
        $chain->add($listener);

        foreach ([[$hook], true] as $disabled) {
            $chain->setOption('disabled', $disabled);
            $chain->$hook(new Doctrine_Event($this, Doctrine_Event::RECORD_SAVE));
        }
    }
}
