<?php
use yii\helpers\Html;

/** @var common\models\Poll $poll */
$this->registerCssFile('@web/css/poll-choices.css', ['appendTimestamp' => true]);
$card = !empty($card);
$locked = $locked ?? $poll->choiceResultsLocked();
$showResults = $showResults ?? $poll->isShowResult();
if ($card && $showResults && !$locked) {
    $report = ['poll' => $poll, 'results' => \common\models\MultipleChoiceVote::results($poll)];
}
$view = ['/poll/poll/view', 'id' => $poll->id, '#' => 'poll-options'];
?>
<div class="<?= !empty($report) ? 'container_graph poll-choice-results' : 'inner_block_chosen' ?>">
    <?php if (!$card && ($error = Yii::$app->session->getFlash('choiceError'))): ?>
        <p role="alert"><?= Html::encode($error) ?></p>
    <?php endif; ?>
    <?php if (!$showResults && empty($report)): ?>
        <?php $this->registerJsFile('@web/js/poll-choices.js', ['appendTimestamp' => true]); ?>
        <?= Html::beginForm(['/poll/poll/vote-multiple', 'id' => $poll->id], 'post', ['class' => 'poll-option-form']) ?>
            <?= $this->renderFile('@frontend/modules/poll/views/poll/multiple-choices.php', ['poll' => $poll, 'submit' => true]) ?>
        <?= Html::endForm() ?>
    <?php endif; ?>
    <?php if ($locked): ?>
        <p><?= $poll->votes_count_close > 0
            ? Yii::t('poll', 'Результати стануть доступними після {count} голосів.', ['count' => (int) $poll->votes_count_close])
            : Yii::t('poll', 'Закрите голосування - результати доступні після голосування') ?></p>
    <?php elseif (!empty($report)): ?>
        <?php if (!$showResults): ?>
            <?= Html::a(Yii::t('poll', 'Проголосувати'), $view, ['class' => 'btn btn-success']) ?>
        <?php endif; ?>
        <?= $this->renderFile('@frontend/modules/poll/views/poll/choice-results.php', $report) ?>
    <?php elseif ($card || !$showResults): ?>
        <?= Html::a(Yii::t('poll', 'Побачити результати'), $view + ['results' => 1], ['class' => 'radio_link']) ?>
    <?php endif; ?>
</div>
