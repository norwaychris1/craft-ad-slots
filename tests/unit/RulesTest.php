<?php

namespace urgesta\adslots\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\adslots\services\Rules;

class RulesTest extends TestCase
{
    /** @dataProvider slots */
    public function testSlotNames(string $slot, bool $ok): void
    {
        $this->assertSame($ok, Rules::validSlot($slot));
    }

    public static function slots(): array
    {
        return [['sidebar', true], ['top-banner-2', true], ['', false], ['Sidebar', false], ['a b', false], ['-x', false], ['a_b', false], [str_repeat('a', 65), false], [str_repeat('a', 64), true]];
    }

    /** @dataProvider destinations */
    public function testDestinations(string $url, bool $ok): void
    {
        $this->assertSame($ok, Rules::validDestination($url));
    }

    public static function destinations(): array
    {
        return [
            ['https://example.com/a?b=1', true],
            ['http://example.com', true],
            ['/offers/spring', true],
            ['javascript:alert(1)', false],
            ['JaVaScRiPt:alert(1)', false],
            ['data:text/html,<b>x</b>', false],
            ['//evil.test/x', false],
            ['/\\evil.test', false],
            ['https://', false],
            ['ftp://example.com', false],
            ["https://example.com/a\nb", false],
            ['https://exa mple.com', false],
            ['', false],
            ['example.com', false],
            ['https://example.com/' . str_repeat('a', 2000), false],
        ];
    }

    public function testDates(): void
    {
        $this->assertSame('2026-12-25', Rules::dateOrNull('2026-12-25'));
        $this->assertNull(Rules::dateOrNull(''));
        $this->assertNull(Rules::dateOrNull(null));
        $this->assertNull(Rules::dateOrNull('2026-02-30'));
        $this->assertNull(Rules::dateOrNull('25/12/2026'));
        $this->assertNull(Rules::dateOrNull(['date' => '12/25/2026', 'time' => '']), 'A form that posts an array is ignored, not a crash');
    }

    public function testOnlyAdminsMakeHtmlAds(): void
    {
        $this->assertTrue(Rules::mayEditAs(true, 'html', null));
        $this->assertFalse(Rules::mayEditAs(false, 'html', null));
        $this->assertFalse(Rules::mayEditAs(false, 'html', ['type' => 'image']), 'An image ad cannot be turned into an HTML ad by a non-admin');
        $this->assertTrue(Rules::mayEditAs(false, 'html', ['type' => 'html']));
        $this->assertTrue(Rules::mayEditAs(false, 'image', null));
    }

    public function testOnlyViewableAssetsCanBeChosen(): void
    {
        $this->assertTrue(Rules::mayUseAsset(null, false, null), 'No image chosen is fine');
        $this->assertTrue(Rules::mayUseAsset(5, true, null));
        $this->assertFalse(Rules::mayUseAsset(5, false, null), 'An asset the user cannot view cannot be put on a new ad');
        $this->assertFalse(Rules::mayUseAsset(5, false, ['assetId' => 4]), 'Nor swapped onto an existing ad');
        $this->assertTrue(Rules::mayUseAsset(5, false, ['assetId' => 5]), 'The image already on the ad stays when someone else edits it');
    }
}
