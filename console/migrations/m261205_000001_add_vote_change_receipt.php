<?php
use yii\db\Migration;

/** Хеш підтвердження власника гостьового голосу. Старим голосам ключі не призначаються. */
class m261205_000001_add_vote_change_receipt extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%poll_vote}}', 'change_token_hash', $this->string(64)->null());
    }

    public function safeDown()
    {
        $this->dropColumn('{{%poll_vote}}', 'change_token_hash');
    }
}
