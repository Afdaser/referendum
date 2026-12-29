<?php

use common\helpers\NoCounties;
use yii\db\Migration;
use yii\db\Query;

class m261230_000001_add_no_vote_counties extends Migration
{
    public function safeUp()
    {
        $countries = (new Query())->from('{{%country}}')->where(['or',
            ['iso_code' => 'NO'], ['name' => ['Norge', 'Noreg', 'Norway', 'Норвегія', 'Норвегия']],
        ])->all($this->db);
        if (count($countries) > 1 || ($countries && !in_array($countries[0]['iso_code'], [null, '', 'NO'], true))) {
            throw new RuntimeException('Перевірте запис Норвегії в довіднику країн.');
        }
        if ($countries) {
            $country = $countries[0]['id'];
            $this->update('{{%country}}', ['iso_code' => 'NO'], ['id' => $country]);
        } else {
            $this->insert('{{%country}}', ['iso_code' => 'NO', 'name' => 'Norge']);
            $country = $this->db->lastInsertID;
        }
        foreach (NoCounties::all() as $code => $name) {
            $code = (string) $code;
            $rows = (new Query())->from('{{%country_region}}')->where(['country_id' => $country])
                ->andWhere(['or', ['code' => [$code, 'NO-' . $code]], ['name' => $name]])->all($this->db);
            if (count($rows) > 1 || ($rows && !in_array($rows[0]['code'], [null, '', $code, 'NO-' . $code], true))) {
                throw new RuntimeException('Перевірте запис регіону ' . $name . ' у довіднику Норвегії.');
            }
            $values = ['country_id' => $country, 'code' => $code, 'name' => $name];
            if ($rows) {
                $this->update('{{%country_region}}', $values, ['id' => $rows[0]['id']]);
            } else {
                $this->insert('{{%country_region}}', $values);
            }
        }
    }

    public function safeDown()
    {
        return false; // Голоси й профілі можуть посилатися на ці регіони.
    }
}
