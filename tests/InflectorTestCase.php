<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class Doctrine_InflectorTestCase extends TestCase
{
    public function testUnaccentPreservesLegacyLatinTransliterations(): void
    {
        // These spellings are part of existing slugs, including the legacy
        // case mappings for the Latin extended N characters.
        $groups = [
            'A'  => 'ÀÁÂÃĀĂĄ', 'a' => 'àáâãæāăą',
            'C'  => 'ÇĆĈĊČ', 'c' => 'çćĉċč',
            'D'  => 'ĎĐ', 'd' => 'ďđ',
            'E'  => 'ÈÉÊËĒĔĖĘĚ', 'e' => 'èéêëēĕėęě',
            'G'  => 'ĜĞĠĢ', 'g' => 'ĝğġģ',
            'H'  => 'ĤĦ', 'h' => 'ĥħ',
            'I'  => 'ÌÍÎÏĨĪĬĮİ', 'i' => 'ìíîïĩīĭįı',
            'J'  => 'Ĵ', 'j' => 'ĵ',
            'K'  => 'Ķ', 'k' => 'ķĸ',
            'L'  => 'ĹĻĽĿŁ', 'l' => 'ĺļľŀł',
            'N'  => 'ÑŃŅŇŉŋ', 'n' => 'ñńņňŊ',
            'O'  => 'ÒÓÔÕØŌŎŐ', 'o' => 'òóôõøōŏő',
            'R'  => 'ŔŖŘ', 'r' => 'ŕŗř',
            'S'  => 'ŚŜŞŠ', 's' => 'śŝşšſ',
            'T'  => 'ŢŤŦ', 't' => 'ţťŧ',
            'U'  => 'ÙÚÛŨŪŬŮŰŲ', 'u' => 'ùúûũūŭůűų',
            'W'  => 'Ŵ', 'w' => 'ŵ',
            'Y'  => 'ÝŶŸ', 'y' => 'ýÿŷ',
            'Z'  => 'ŹŻŽ', 'z' => 'źżž',
            'Aa' => 'Å', 'aa' => 'å',
            'Ae' => 'ÄÆ', 'ae' => 'ä',
            'IJ' => 'Ĳ', 'ij' => 'ĳ',
            'OE' => 'Œ', 'oe' => 'öœ', 'Oe' => 'Ö',
            'Ue' => 'Ü', 'ue' => 'ü', 'ss' => 'ß',
        ];

        foreach ($groups as $expected => $letters) {
            foreach (preg_split('//u', $letters, -1, PREG_SPLIT_NO_EMPTY) as $letter) {
                self::assertSame("[$expected]", Doctrine_Inflector::unaccent("[$letter]"), $letter);
            }
        }
    }

    public function testUnaccentConvertsCurrencySignsAndPreservesUnmappedText(): void
    {
        self::assertSame('Cafe E5 / 3 東京 🎵', Doctrine_Inflector::unaccent('Café €5 / £3 東京 🎵'));
    }

    public function testUtf8DetectionRecognizesCompleteLegacyByteSequences(): void
    {
        // Characterize the legacy heuristic, which also recognizes five- and six-byte forms.
        foreach (["\xf8\x88\x80\x80\x80", "\xfc\x84\x80\x80\x80\x80"] as $sequence) {
            self::assertTrue(Doctrine_Inflector::seemsUtf8($sequence));
            self::assertFalse(Doctrine_Inflector::seemsUtf8(substr($sequence, 0, -1)));
        }
    }

    public function testUtf8DetectionChecksEveryContinuationByte(): void
    {
        self::assertTrue(Doctrine_Inflector::seemsUtf8('ABC é 東京 🎵'));
        self::assertFalse(Doctrine_Inflector::seemsUtf8("ABC\x80"));
        self::assertFalse(Doctrine_Inflector::seemsUtf8("ABC\xc3!"));
        self::assertFalse(Doctrine_Inflector::seemsUtf8("ABC\xe2\x82"));
        self::assertFalse(Doctrine_Inflector::seemsUtf8("ABC\xf0\x9f\x8e!"));
    }
}
