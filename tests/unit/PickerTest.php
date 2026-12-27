<?php

namespace urgesta\adslots\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\adslots\services\Picker;

class PickerTest extends TestCase
{
    private function ad(int $id, array $over = []): array
    {
        return $over + ['id' => $id, 'enabled' => true, 'startDate' => null, 'endDate' => null, 'sortOrder' => 0];
    }

    public function testSwitchedOffAdNeverShows(): void
    {
        $this->assertNull(Picker::pick([$this->ad(1, ['enabled' => false])], '2026-12-25', []));
        $this->assertNull(Picker::pick([$this->ad(1, ['enabled' => 0])], '2026-12-25', []));
    }

    public function testDatesAreInclusiveAndOpenWhenEmpty(): void
    {
        $ad = $this->ad(1, ['startDate' => '2026-12-25', 'endDate' => '2026-12-31']);
        $this->assertNull(Picker::pick([$ad], '2026-12-24', []));
        $this->assertSame(1, Picker::pick([$ad], '2026-12-25', [])['id']);
        $this->assertSame(1, Picker::pick([$ad], '2026-12-31', [])['id']);
        $this->assertNull(Picker::pick([$ad], '2027-01-01', []));
        $this->assertSame(1, Picker::pick([$this->ad(1)], '2030-01-01', [])['id']);
    }

    public function testDatabaseDatesWithATimeAreRead(): void
    {
        $ad = $this->ad(1, ['endDate' => '2026-12-31 00:00:00']);
        $this->assertSame(1, Picker::pick([$ad], '2026-12-31', [])['id']);
    }

    public function testNoAdsGivesNull(): void
    {
        $this->assertNull(Picker::pick([], '2026-12-25', []));
    }

    public function testTurnShowsTheLeastShownAdFirst(): void
    {
        $ads = [$this->ad(1), $this->ad(2), $this->ad(3)];
        $this->assertSame(1, Picker::pick($ads, 'x', [])['id']);
        $this->assertSame(2, Picker::pick($ads, 'x', [1 => 1])['id']);
        $this->assertSame(3, Picker::pick($ads, 'x', [1 => 1, 2 => 1])['id']);
        $this->assertSame(1, Picker::pick($ads, 'x', [1 => 1, 2 => 1, 3 => 1])['id']);
        $this->assertSame(3, Picker::pick($ads, 'x', [1 => 9, 2 => 9])['id']);
    }

    public function testTurnTiesGoToSortOrderThenId(): void
    {
        $ads = [$this->ad(5, ['sortOrder' => 2]), $this->ad(7, ['sortOrder' => 1]), $this->ad(6, ['sortOrder' => 1])];
        $this->assertSame(6, Picker::pick($ads, 'x', [])['id']);
    }

    public function testRandomUsesOnlyLiveAds(): void
    {
        $ads = [$this->ad(1), $this->ad(2, ['enabled' => false]), $this->ad(3)];
        $seen = [];
        foreach ([0, 1] as $n) {
            $seen[] = Picker::pick($ads, 'x', [], 'random', fn(int $min, int $max) => $n)['id'];
        }
        $this->assertSame([1, 3], $seen);
    }

    public function testRandomRangeMatchesLiveCount(): void
    {
        $got = null;
        Picker::pick([$this->ad(1), $this->ad(2)], 'x', [], 'random', function (int $min, int $max) use (&$got) {
            $got = [$min, $max];

            return 0;
        });
        $this->assertSame([0, 1], $got);
    }

    public function testAnAdThatRendersNothingDoesNotEmptyTheSlot(): void
    {
        $ads = [
            ['id' => 1, 'enabled' => 1, 'startDate' => null, 'endDate' => null, 'sortOrder' => 0],
            ['id' => 2, 'enabled' => 1, 'startDate' => null, 'endDate' => null, 'sortOrder' => 0],
        ];
        $render = static fn(array $ad): string => $ad['id'] === 1 ? '' : 'ad ' . $ad['id'];
        // Ad 1 is the least shown, so turn mode picks it first; it renders nothing, so ad 2 is shown instead.
        $this->assertSame([$ads[1], 'ad 2'], \urgesta\adslots\services\Picker::pickRendered($ads, '2026-12-25', [2 => 5], 'turn', $render));
        $this->assertNull(\urgesta\adslots\services\Picker::pickRendered([$ads[0]], '2026-12-25', [], 'turn', $render));
    }
}
