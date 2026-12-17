<?php
use yii\helpers\Html;
use frontend\helpers\Url;
/** @var common\models\Poll $poll */
/** @var common\models\PollVote $changeableVote */
if (empty($resetHere)) {
    $this->registerJsFile('@web/js/vote-reset.js', [
        'depends' => [\frontend\assets\AppAsset::class], 'appendTimestamp' => true,
    ]);
}
?>
<form class="vote-reset-form" method="post" action="<?= !empty($resetHere) ? '' : Url::toRoute(['/poll/poll/change-vote', 'id' => $poll->id]) ?>">
    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
    <?= Html::hiddenInput('vote_id', (int) $changeableVote->id) ?>
    <?= Html::hiddenInput('confirm', '0') ?>
    <button type="submit" class="change-vote-button" disabled>
        <i class="fa fa-undo" aria-hidden="true"></i>
        <span class="vote-reset-labels">
            <span class="vote-reset-initial"><?= Html::encode(Yii::t('poll', 'Змінити відповідь')) ?></span>
            <span class="vote-reset-confirm"><?= Html::encode(Yii::t('poll', 'Підтвердити')) ?></span>
        </span>
    </button>
</form>
