<?php

namespace backend\modules\poll\models;

use common\models\PollVote;
use Yii;

/** Налаштування вибору доступні для редагування лише у формі адмінки. */
class Poll extends \common\models\Poll
{
    public function init()
    {
        parent::init();
        if ($this->hasAttribute('multiple_choice')) {
            $this->multiple_choice = 0;
        }
    }

    public function rules()
    {
        if (!$this->hasAttribute('multiple_choice')) {
            return parent::rules();
        }
        return array_merge(parent::rules(), [
            ['multiple_choice', 'boolean', 'skipOnEmpty' => false],
            ['choice_limit', 'default', 'value' => null],
            ['choice_limit', 'integer', 'min' => 2, 'max' => 2147483647],
        ]);
    }

    public function attributeLabels()
    {
        return array_merge(parent::attributeLabels(), [
            'multiple_choice' => Yii::t('poll', 'Тип голосування'),
            'choice_limit' => Yii::t('poll', 'Максимальна кількість відповідей'),
        ]);
    }

    public function hasVotes(): bool
    {
        return !$this->isNewRecord && PollVote::find()->where(['poll_id' => $this->id])->exists();
    }

    public function beforeValidate()
    {
        if (!$this->hasAttribute('multiple_choice')) {
            return parent::beforeValidate();
        }
        if ($this->multiple_choice) {
            $this->status = self::POLL_STATUS_UNPUBLISHED;
            $this->show_on_slider = 0;
        } else {
            $this->choice_limit = null;
        }

        return parent::beforeValidate();
    }

    public function beforeSave($insert)
    {
        if (!$insert && $this->hasAttribute('multiple_choice') && ($this->isAttributeChanged('multiple_choice', false)
            || $this->isAttributeChanged('choice_limit', false)) && $this->hasVotes()) {
            $this->addError('multiple_choice', Yii::t('poll', 'Після отримання голосів тип і ліміт змінити не можна.'));
            return false;
        }

        return parent::beforeSave($insert);
    }
}
