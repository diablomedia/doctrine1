<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

final class ValidatorPropertyTest extends TestCase
{
    use TestTrait;

    public function testEquivalentIntegerSpellingsAreValidNumbers(): void
    {
        $this->forAll(DoctrineGenerators::paddedInteger(), Generators::choose(1, 4))
            ->then(static function (string $digits, int $scale): void {
                foreach ([$digits, '+' . $digits, '-' . $digits, $digits . '.' . str_repeat('0', $scale), $digits . 'e0'] as $value) {
                    self::assertTrue(Doctrine_Validator::isValidType($value, 'integer'), $value);
                    self::assertTrue(Doctrine_Validator::isValidType($value, 'decimal'), $value);
                }
            });
    }

    public function testFractionalValuesRemainNonIntegralWithTrailingZeros(): void
    {
        $this->forAll(DoctrineGenerators::decimal(), Generators::choose(1, 4))
            ->then(static function (string $decimal, int $zeros): void {
                $value = '-' . $decimal . str_repeat('0', $zeros);
                foreach (['decimal', 'float', 'double'] as $type) {
                    self::assertTrue(Doctrine_Validator::isValidType($value, $type), $value);
                }
                self::assertFalse(Doctrine_Validator::isValidType($value, 'integer'), $value);
            });
    }

    public function testNumericPrefixesDoNotMakeMalformedValuesValid(): void
    {
        $this->forAll(DoctrineGenerators::paddedInteger(), Generators::elements('x', 'e+', '.0.1', '%', "\0"))
            ->then(static function (string $digits, string $suffix): void {
                foreach (['integer', 'float', 'double', 'decimal', 'boolean'] as $type) {
                    self::assertFalse(Doctrine_Validator::isValidType($digits . $suffix, $type), $type);
                }
            });
    }

    public function testBooleanValidationAcceptsOnlyZeroAndOneAmongNumbers(): void
    {
        $this->forAll(Generators::int(), Generators::bool(), DoctrineGenerators::decimal())
            ->then(static function (int $number, bool $flag, string $fraction): void {
                $valid = $number === 0 || $number === 1;
                foreach ([$number, (string) $number, $number . '.00'] as $value) {
                    self::assertSame($valid, Doctrine_Validator::isValidType($value, 'boolean'));
                }
                self::assertTrue(Doctrine_Validator::isValidType($flag, 'boolean'));
                self::assertTrue(Doctrine_Validator::isValidType('0' . (int) $flag, 'boolean'));
                self::assertFalse(Doctrine_Validator::isValidType($fraction, 'boolean'));
            });
    }

    public function testFalsyValuesAreValidatedByType(): void
    {
        $this->forAll(DoctrineGenerators::falsy())->then(static function (mixed $value): void {
            self::assertSame(in_array($value, [null, 0, 0.0, '0'], true), Doctrine_Validator::isValidType($value, 'integer'));
            self::assertSame($value !== '' && $value !== [], Doctrine_Validator::isValidType($value, 'boolean'));
            self::assertSame($value === null || $value === [], Doctrine_Validator::isValidType($value, 'array'));
            self::assertSame($value !== false && $value !== [], Doctrine_Validator::isValidType($value, 'string'));
        });
    }

    public function testDecimalLengthCountsDigitsWithoutSignOrFormattingZeros(): void
    {
        $this->forAll(DoctrineGenerators::decimal(), Generators::choose(1, 4))
            ->then(static function (string $decimal, int $padding): void {
                $digits = strlen($decimal) - 1;
                $zeros  = str_repeat('0', $padding);
                foreach ([$decimal, '-' . $zeros . $decimal . $zeros] as $value) {
                    foreach (['decimal', 'float'] as $type) {
                        self::assertTrue(Doctrine_Validator::validateLength($value, $type, $digits), $value);
                        self::assertFalse(Doctrine_Validator::validateLength($value, $type, $digits - 1), $value);
                    }
                }
            });
    }

    public function testRangeBoundsAreInclusiveAndIndependentlyOptional(): void
    {
        $this->forAll(Generators::int(), Generators::nat())->then(static function (int $min, int $width): void {
            $max         = $min + $width;
            $range       = new Doctrine_Validator_Range();
            $range->args = [$min, $max];
            self::assertTrue($range->validate($min));
            self::assertTrue($range->validate((string) $max));
            self::assertFalse($range->validate($min - 1));
            self::assertFalse($range->validate($max + 1));
            self::assertTrue($range->validate(null));
            $range->args = [null, $max];
            self::assertTrue($range->validate($min - 1));
            $range->args = [$min];
            self::assertTrue($range->validate($max + 1));
        });
    }

    public function testStringLimitsCountCharactersAndBlobLimitsCountBytes(): void
    {
        $this->forAll(Generators::seq(Generators::elements('a', '0', 'é', '東', '🎵', "\0")))
            ->then(static function (array $characters): void {
                $text           = 'é' . implode('', $characters);
                $characterCount = 1 + count($characters);
                $byteCount      = strlen($text);

                self::assertTrue(Doctrine_Validator::validateLength($text, 'string', $characterCount));
                self::assertFalse(Doctrine_Validator::validateLength($text, 'string', $characterCount - 1));
                self::assertTrue(Doctrine_Validator::validateLength($text, 'blob', $byteCount));
                self::assertFalse(Doctrine_Validator::validateLength($text, 'blob', $byteCount - 1));
            });
    }

    public function testArrayAndJsonLimitsApplyToTheEncodedValue(): void
    {
        $this->forAll(Generators::string(), Generators::seq(Generators::int()))
            ->then(static function (string $label, array $numbers): void {
                $value     = ['label' => $label, 'numbers' => $numbers];
                $encodings = ['array' => serialize($value), 'json' => json_encode($value, JSON_THROW_ON_ERROR)];

                foreach ($encodings as $type => $encoded) {
                    $bytes = strlen($encoded);
                    self::assertTrue(Doctrine_Validator::validateLength($value, $type, $bytes), $type);
                    self::assertFalse(Doctrine_Validator::validateLength($value, $type, $bytes - 1), $type);
                }
            });
    }
}
