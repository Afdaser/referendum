<?php

use yii\db\Migration;

/**
 * Зберігає скрипти головної окремо для кожного домену.
 */
class m261208_000001_add_main_page_scripts extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%main_page_seo_text}}', 'scripts', $this->text());
    }

    public function safeDown()
    {
        $this->dropColumn('{{%main_page_seo_text}}', 'scripts');
    }
}
