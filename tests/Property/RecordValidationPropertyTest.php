<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class RecordValidationPropertyTest extends WritePropertyTestBase
{
    public function prepareData(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        // Exercise address validation without a DNS lookup.
        $this->conn->getTable(Email::class)->setColumnOptions('address', ['email' => ['check_mx' => false]]);
        $this->conn->insert($this->objTable, ['id' => 1, 'type' => 0, 'name' => 'The Saint', 'loginname' => 'Nobody']);
    }

    public function testRevalidationReplacesErrorsAndRespectsInsertAndUpdateHooks(): void
    {
        $this->forAll(Generators::bool(), Generators::bool(), DoctrineGenerators::paddedInteger())
            ->then($this->isolated(function (bool $existing, bool $hooks, string $invalid): void {
                $this->objTable->setRecordListener(new Doctrine_Record_Listener());
                $user = $existing ? $this->objTable->find(1) : new User();
                self::assertInstanceOf(User::class, $user);
                $calls = [];
                $this->objTable->setRecordListener(new PropertyRecordListener(
                    static function (string $hook, Doctrine_Event $event) use (&$calls, $user): void {
                        self::assertSame($user, $event->getInvoker());
                        $calls[] = $hook;
                    },
                ));
                // The User fixture requires different credentials on insert and update.
                $field = $existing ? 'loginname' : 'password';
                $error = $existing ? 'notNobody' : 'pwNotTopSecret';
                $user->name = $invalid;
                $user->set($field, $invalid);
                $state = $user->state();
                $modified = $user->getModified();
                $errors = ['name' => ['notTheSaint'], $field => [$error]];
                foreach ([$errors, $errors, [$field => [$error]], []] as $step => $expected) {
                    if ($step === 2) {
                        $user->name = 'The Saint';
                    } elseif ($step === 3) {
                        $user->set($field, $existing ? 'Nobody' : 'Top Secret');
                    }
                    self::assertSame($expected === [], $user->isValid(false, $hooks));
                    self::assertSame($expected, $user->getErrorStack()->toArray());
                    self::assertSame($state, $user->state());
                    if ($step < 2) {
                        self::assertSame($modified, $user->getModified());
                    }
                }
                $expectedCalls = $hooks ? ['preSave', $existing ? 'preUpdate' : 'preInsert'] : [];
                for ($i = 0; $i < 4; ++$i) {
                    $expectedCalls[] = 'preValidate';
                    $expectedCalls[] = 'postValidate';
                }
                self::assertSame($expectedCalls, $calls);
                self::assertSame(1, $this->objTable->count());
            }));
    }

    public function testErrorSummaryCountsFieldsAndGroupsValidatorsUntilCorrected(): void
    {
        $this->forAll(Generators::choose(49, 52), Generators::bool())->then(function (int $length, bool $badPassword): void {
            $user = new User();
            $user->name = str_repeat('a', $length);
            $user->password = $badPassword ? 'invalid' : 'Top Secret';
            self::assertFalse($user->isValid(false, false));
            $summary = $user->getErrorStackAsString();
            self::assertIsString($summary);
            self::assertStringContainsString($badPassword ? '2 fields had validation errors' : '1 field had validation error', $summary);
            self::assertStringContainsString(
                $length > 50 ? '2 validators failed on name (length, notTheSaint)' : '1 validator failed on name (notTheSaint)',
                $summary,
            );
            self::assertSame($badPassword, str_contains($summary, '1 validator failed on password (pwNotTopSecret)'));
            $user->name = 'The Saint';
            $user->password = 'Top Secret';
            self::assertTrue($user->isValid(false, false));
            self::assertFalse($user->getErrorStackAsString());
        });
    }

    public function testDeepValidationFindsInvalidChildrenAndRestoresParentState(): void
    {
        $this->forAll(Generators::bool(), Generators::bool(), Generators::choose(0, 3), Generators::choose(1, 10))
            ->then($this->isolated(function (bool $existing, bool $single, int $index, int $excess): void {
                $user = $existing ? $this->objTable->find(1) : new User();
                self::assertInstanceOf(User::class, $user);
                $user->name = 'The Saint';
                $user->password = 'Top Secret';
                if ($single) {
                    $child = $user->Email;
                    $child->address = 'invalid';
                    $field = 'address';
                } else {
                    for ($i = 0; $i <= $index; ++$i) {
                        $user->Phonenumber[$i]->phonenumber = "00$i";
                    }
                    $child = $user->Phonenumber[$index];
                    $child->phonenumber = str_repeat('1', 20 + $excess);
                    $field = 'phonenumber';
                }
                $state = $user->state();
                self::assertTrue($user->isValid(false, false));
                self::assertFalse($user->isValid(true, false));
                self::assertSame([], $user->getErrorStack()->toArray());
                self::assertTrue($child->getErrorStack()->contains($field));
                self::assertSame($state, $user->state());
                $child->set($field, $single ? 'test@example.org' : '001');
                self::assertTrue($user->isValid(true, false));
                self::assertSame([], $child->getErrorStack()->toArray());
                self::assertSame($state, $user->state());
            }));
    }

    public function testTypeAndLengthValidationFlagsAreIndependent(): void
    {
        $this->forAll(Generators::choose(19, 22), Generators::bool())
            ->then(function (int $length, bool $numeric): void {
                $phone = new Phonenumber();
                $phone->phonenumber = str_repeat('0', $length);
                $phone->entity_id = $numeric ? '01' : '1x';
                foreach ([Doctrine_Core::VALIDATE_TYPES, Doctrine_Core::VALIDATE_LENGTHS, Doctrine_Core::VALIDATE_ALL] as $flags) {
                    $phone->getTable()->setAttribute(Doctrine_Core::ATTR_VALIDATE, $flags);
                    $badType = !$numeric && ($flags & Doctrine_Core::VALIDATE_TYPES) !== 0;
                    $tooLong = $length > 20 && ($flags & Doctrine_Core::VALIDATE_LENGTHS) !== 0;
                    self::assertSame(!$badType && !$tooLong, $phone->isValid(false, false));
                    self::assertSame($badType ? ['type'] : null, $phone->getErrorStack()->get('entity_id'));
                    self::assertSame($tooLong ? ['length'] : null, $phone->getErrorStack()->get('phonenumber'));
                }
            });
    }
}
