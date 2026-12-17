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
