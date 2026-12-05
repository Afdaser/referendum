<?php
use yii\helpers\Html;
use frontend\helpers\Url;
/** @var common\models\Poll $poll */
/** @var common\models\PollVote $changeableVote */
?>
<div id="change-vote-<?= (int) $poll->id ?>" class="collapse poll-change-vote">
    <form method="post" action="<?= Url::toRoute(['/poll/poll/change-vote', 'id' => $poll->id]) ?>">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
        <?= Html::hiddenInput('vote_id', (int) $changeableVote->id) ?>
        <div class="poll-reset-description">
            <strong><?= Html::encode(Yii::t('poll', 'Скинути ваш голос?')) ?></strong>
            <p><?= Html::encode(Yii::t('poll', 'Попередню відповідь і дані її вибірки буде видалено. Ви зможете проголосувати знову.')) ?></p>
        </div>
        <div class="poll-reset-actions">
            <button type="submit" name="confirm" value="1" class="poll-reset-confirm"><?= Html::encode(Yii::t('poll', 'Підтвердити')) ?></button>
            <button type="button" class="poll-reset-cancel" data-toggle="collapse" data-target="#change-vote-<?= (int) $poll->id ?>"><?= Html::encode(Yii::t('poll', 'Скасувати зміну')) ?></button>
        </div>
    </form>
</div>
