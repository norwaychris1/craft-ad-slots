<?php

namespace urgesta\adslots\services;

/** Chooses which ad a slot shows. Works on plain arrays, so it needs no database. */
class Picker
{
    /**
     * An ad is live when it is switched on and today lies between its start and end dates
     * (both days included; an empty date is open).
     *
     * @param array{enabled:mixed,startDate:?string,endDate:?string} $ad
     */
    public static function isLive(array $ad, string $today): bool
    {
        if (!(bool)$ad['enabled']) {
            return false;
        }
        if (!empty($ad['startDate']) && $today < substr((string)$ad['startDate'], 0, 10)) {
            return false;
        }
        if (!empty($ad['endDate']) && $today > substr((string)$ad['endDate'], 0, 10)) {
            return false;
        }

        return true;
    }

    /**
     * @param array<int, array<string,mixed>> $ads   ads of one slot
     * @param array<int,int> $shownToday             impressions today by ad id
     * @param string $mode                           'turn' or 'random'
     * @param callable|null $rand                    fn(int $min, int $max): int, for tests
     * @return array<string,mixed>|null
     */
    public static function pick(array $ads, string $today, array $shownToday, string $mode = 'turn', ?callable $rand = null): ?array
    {
        $live = array_values(array_filter($ads, static fn(array $a) => self::isLive($a, $today)));
        if (!$live) {
            return null;
        }
        if ($mode === 'random') {
            $rand ??= 'random_int';

            return $live[$rand(0, count($live) - 1)];
        }
        // In turn: the ad shown least today goes next; a tie goes to the lowest sort order, then id.
        usort($live, static function (array $a, array $b) use ($shownToday) {
            return [$shownToday[$a['id']] ?? 0, (int)$a['sortOrder'], (int)$a['id']]
                <=> [$shownToday[$b['id']] ?? 0, (int)$b['sortOrder'], (int)$b['id']];
        });

        return $live[0];
    }

    /**
     * Picks as pick() does, then asks $render for the ad's HTML. An ad that renders to nothing (an image ad whose
     * file was deleted or has no public URL) is skipped and the next one is tried, so one broken ad cannot empty
     * the slot: in turn mode it would otherwise stay the least shown and be picked every time.
     *
     * @param callable $render fn(array $ad): string
     * @return array{0: array<string,mixed>, 1: string}|null the ad and its HTML
     */
    public static function pickRendered(array $ads, string $today, array $shownToday, string $mode, callable $render, ?callable $rand = null): ?array
    {
        while (($ad = self::pick($ads, $today, $shownToday, $mode, $rand)) !== null) {
            $html = (string)$render($ad);
            if ($html !== '') {
                return [$ad, $html];
            }
            $ads = array_values(array_filter($ads, static fn(array $a) => (int)$a['id'] !== (int)$ad['id']));
        }

        return null;
    }
}
