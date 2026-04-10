<?php

use yii\db\Migration;

class m260410_120000_create_short_url_tables extends Migration
{
    public function safeUp()
    {
        $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        $this->createTable('{{%short_url}}', [
            'id' => $this->primaryKey(),
            'original_url' => $this->text()->notNull(),
            'url_hash' => $this->char(64)->notNull(),
            'short_code' => $this->string(8)->notNull(),
            'visit_count' => $this->integer()->notNull()->defaultValue(0),
            'last_visited_at' => $this->integer()->null(),
            'created_at' => $this->integer()->notNull(),
        ], $tableOptions);

        $this->createIndex('idx-short_url-url_hash', '{{%short_url}}', 'url_hash', true);
        $this->createIndex('idx-short_url-short_code', '{{%short_url}}', 'short_code', true);

        $this->createTable('{{%short_url_visit}}', [
            'id' => $this->primaryKey(),
            'short_url_id' => $this->integer()->notNull(),
            'ip_address' => $this->string(45)->notNull(),
            'user_agent' => $this->text()->null(),
            'created_at' => $this->integer()->notNull(),
        ], $tableOptions);

        $this->createIndex('idx-short_url_visit-short_url_id', '{{%short_url_visit}}', 'short_url_id');
        $this->addForeignKey(
            'fk-short_url_visit-short_url_id',
            '{{%short_url_visit}}',
            'short_url_id',
            '{{%short_url}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-short_url_visit-short_url_id', '{{%short_url_visit}}');
        $this->dropTable('{{%short_url_visit}}');
        $this->dropTable('{{%short_url}}');
    }
}