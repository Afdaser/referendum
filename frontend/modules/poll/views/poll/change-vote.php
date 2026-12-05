<?php
use yii\helpers\Html;
use frontend\helpers\Url;
/** @var common\models\Poll $poll */
/** @var common\models\PollVote $changeableVote */
?>
<div id="change-vote-<?= (int) $poll->id ?>" class="collapse poll-change-vote">
    <form method="post" action="<?= Url::toRoute(['/poll/poll/change-vote', 'id' => $poll->id]) ?>">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
        <?= Html::hiddenInput('previous_option', (int) $changeableVote->option_id) ?>
        <fieldset>
            <legend><?= Html::encode(Yii::t('poll', 'Змінити відповідь')) ?></legend>
            <p><?= Html::encode(Yii::t('poll', 'Попередній голос залишається чинним, доки ви не збережете нову відповідь.')) ?></p>
            <?php foreach ($poll->pollOptions as $option): ?>
                <label class="poll-change-vote-option">
                    <?= Html::radio('option', (int) $option->id === (int) $changeableVote->option_id,
                        ['value' => (int) $option->id, 'required' => true]) ?>
                    <span><?= Html::encode($option->title) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <div class="poll-change-vote-actions">
            <button type="submit" class="btn btn-success"><?= Html::encode(Yii::t('poll', 'Зберегти відповідь')) ?></button>
            <button type="button" class="btn btn-default" data-toggle="collapse" data-target="#change-vote-<?= (int) $poll->id ?>"><?= Html::encode(Yii::t('poll', 'Скасувати зміну')) ?></button>
        </div>
    </form>
</div>
