<?php
use yii\helpers\Html;

if (!$model->getAttribute('multiple_choice') || (int) $model->status !== $model::POLL_STATUS_UNPUBLISHED
    || Yii::$app->user->isGuest || !Yii::$app->user->identity->isAdmin) {
    return;
}
?>
<p><?= Html::a(Yii::t('poll', 'Переглянути голосування'), ['/poll/poll/choice-preview', 'id' => $model->id], [
    'class' => 'btn btn-primary', 'target' => '_blank', 'rel' => 'noopener',
]) ?></p>
<?= Html::beginForm(['/poll/poll/choice-test', 'id' => $model->id], 'post', ['target' => '_blank', 'rel' => 'noopener']) ?>
    <?= Html::submitButton(Yii::t('poll', 'Відкрити тестове голосування'), ['class' => 'btn btn-success']) ?>
    <p class="help-block"><?= Yii::t('poll', 'Посилання діє годину. Голоси зберігаються в цій чернетці. Для тесту створіть окреме опитування.') ?></p>
<?= Html::endForm() ?>
