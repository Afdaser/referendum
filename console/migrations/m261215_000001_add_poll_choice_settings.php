<?php

use yii\db\Migration;

class m261215_000001_add_poll_choice_settings extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%poll}}', 'multiple_choice', $this->boolean()->notNull()->defaultValue(false));
        $this->addColumn('{{%poll}}', 'choice_limit', $this->integer()->null());

        // Перша відповідь залишається в poll_vote. Додаткові належать тому самому голосу.
        $this->createTable('{{%poll_vote_extra_option}}', [
            'vote_id' => $this->integer()->unsigned()->notNull(),
            'option_id' => $this->integer()->unsigned()->notNull(),
            'PRIMARY KEY (vote_id, option_id)',
        ]);
        $this->addForeignKey('fk_extra_vote', '{{%poll_vote_extra_option}}', 'vote_id', '{{%poll_vote}}', 'id', 'CASCADE');
        $this->addForeignKey('fk_extra_option', '{{%poll_vote_extra_option}}', 'option_id', '{{%poll_option}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('{{%poll_vote_extra_option}}');
        $this->dropColumn('{{%poll}}', 'choice_limit');
        $this->dropColumn('{{%poll}}', 'multiple_choice');
    }
}
