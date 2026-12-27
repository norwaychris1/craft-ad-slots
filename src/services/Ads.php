<?php

namespace urgesta\adslots\services;

use Craft;
use craft\db\Query;
use yii\base\Component;

/** Reads and writes ads and their daily counts. */
class Ads extends Component
{
    public const TABLE = '{{%urgestaadslots_ads}}';
    public const STATS = '{{%urgestaadslots_stats}}';

    public function today(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone(Craft::$app->getTimeZone())))->format('Y-m-d');
    }

    /** @return array<int,array<string,mixed>> */
    public function all(?string $slot = null): array
    {
        $q = (new Query())->from(self::TABLE)->orderBy(['slot' => SORT_ASC, 'sortOrder' => SORT_ASC, 'id' => SORT_ASC]);
        if ($slot !== null) {
            $q->where(['slot' => $slot]);
        }

        return $q->all();
    }

    public function find(int $id): ?array
    {
        return (new Query())->from(self::TABLE)->where(['id' => $id])->one() ?: null;
    }

    /** @param array<string,mixed> $row */
    public function save(array $row): int
    {
        $db = Craft::$app->getDb();
        $now = \craft\helpers\Db::prepareDateForDb(new \DateTime());
        if (!empty($row['id'])) {
            $id = (int)$row['id'];
            unset($row['id']);
            $db->createCommand()->update(self::TABLE, $row + ['dateUpdated' => $now], ['id' => $id])->execute();

            return $id;
        }
        unset($row['id']);
        $uid = \craft\helpers\StringHelper::UUID();
        $db->createCommand()->insert(self::TABLE, $row + [
            'dateCreated' => $now,
            'dateUpdated' => $now,
            'uid' => $uid,
        ])->execute();

        return (int)(new Query())->select('id')->from(self::TABLE)->where(['uid' => $uid])->scalar();
    }

    public function delete(int $id): void
    {
        Craft::$app->getDb()->createCommand()->delete(self::TABLE, ['id' => $id])->execute();
    }

    /** Adds one to today's impressions or clicks for an ad. Only a count is kept. */
    public function count(int $adId, string $field): void
    {
        if (!in_array($field, ['impressions', 'clicks'], true)) {
            return;
        }
        $db = Craft::$app->getDb();
        $table = $db->getSchema()->getRawTableName(self::STATS);
        $q = $db->getIsPgsql()
            ? "INSERT INTO \"$table\" (\"adId\", \"day\", \"$field\") VALUES (:id, :day, 1) ON CONFLICT (\"adId\", \"day\") DO UPDATE SET \"$field\" = \"$table\".\"$field\" + 1"
            : "INSERT INTO `$table` (`adId`, `day`, `$field`) VALUES (:id, :day, 1) ON DUPLICATE KEY UPDATE `$field` = `$field` + 1";
        $db->createCommand($q, [':id' => $adId, ':day' => $this->today()])->execute();
    }

    /** @return array<int,int> impressions today by ad id */
    public function shownToday(): array
    {
        $rows = (new Query())->select(['adId', 'impressions'])->from(self::STATS)->where(['day' => $this->today()])->all();

        return array_column($rows, 'impressions', 'adId');
    }

    /** @return array<int,array{impressions:int,clicks:int}> totals for the last $days days, by ad id */
    public function totals(int $days = 30): array
    {
        $from = (new \DateTimeImmutable($this->today()))->modify('-' . max(1, $days - 1) . ' days')->format('Y-m-d');
        $rows = (new Query())->select(['adId', 'i' => 'SUM([[impressions]])', 'c' => 'SUM([[clicks]])'])
            ->from(self::STATS)->where(['>=', 'day', $from])->groupBy('adId')->all();
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['adId']] = ['impressions' => (int)$r['i'], 'clicks' => (int)$r['c']];
        }

        return $out;
    }

    /** @return array<int,array<string,mixed>> daily rows of one ad, newest first */
    public function daily(int $adId, int $days = 30): array
    {
        return (new Query())->from(self::STATS)->where(['adId' => $adId])->orderBy(['day' => SORT_DESC])->limit($days)->all();
    }
}
