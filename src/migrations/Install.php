<?php

namespace urgesta\adslots\migrations;

use craft\db\Migration;
use urgesta\adslots\services\Ads;

class Install extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->tableExists(Ads::TABLE)) {
            $this->createTable(Ads::TABLE, [
                'id' => $this->primaryKey(),
                'title' => $this->string(255)->notNull(),
                'slot' => $this->string(64)->notNull(),
                'type' => $this->string(10)->notNull()->defaultValue('image'),
                'assetId' => $this->integer(),
                'altText' => $this->string(255)->notNull()->defaultValue(''),
                'html' => $this->text(),
                'url' => $this->string(2000)->notNull(),
                'startDate' => $this->date(),
                'endDate' => $this->date(),
                'enabled' => $this->boolean()->notNull()->defaultValue(true),
                'sortOrder' => $this->integer()->notNull()->defaultValue(0),
                'dateCreated' => $this->dateTime()->notNull(),
                'dateUpdated' => $this->dateTime()->notNull(),
                'uid' => $this->uid(),
            ]);
            $this->createIndex(null, Ads::TABLE, ['slot']);
        }
        if (!$this->db->tableExists(Ads::STATS)) {
            $this->createTable(Ads::STATS, [
                'adId' => $this->integer()->notNull(),
                'day' => $this->date()->notNull(),
                'impressions' => $this->integer()->notNull()->defaultValue(0),
                'clicks' => $this->integer()->notNull()->defaultValue(0),
                'PRIMARY KEY([[adId]], [[day]])',
            ]);
            $this->addForeignKey(null, Ads::STATS, ['adId'], Ads::TABLE, ['id'], 'CASCADE');
        }

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Ads::STATS);
        $this->dropTableIfExists(Ads::TABLE);

        return true;
    }
}
