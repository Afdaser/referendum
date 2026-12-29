<?php

use yii\db\Migration;

class m261229_000001_poll_public_number extends Migration
{
    public function up()
    {
        if (!$this->db->getTableSchema('{{%poll}}', true)->getColumn('public_number')) {
            $this->execute('ALTER TABLE {{%poll}}
                ADD COLUMN public_number INT UNSIGNED NULL,
                ADD UNIQUE INDEX uq_poll_language_number (poll_language_id, public_number)');
        }
        $this->execute('UPDATE {{%poll}} SET public_number = id WHERE public_number IS NULL AND id > 0');
        $this->db->schema->refreshTableSchema('{{%poll}}');
    }

    public function down()
    {
        if ($this->db->createCommand('SELECT 1 FROM {{%poll}} WHERE public_number <> id LIMIT 1')->queryScalar()) {
            echo "Вже є окремі публічні номери. Відкат змінив би адреси опитувань.\n";
            return false;
        }
        $this->execute('ALTER TABLE {{%poll}} DROP INDEX uq_poll_language_number, DROP COLUMN public_number');
    }
}
