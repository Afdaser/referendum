<?php
use yii\helpers\Html;

/** @var common\models\Poll $poll */
$title = Html::encode(Html::decode($poll->title));
?>
<!doctype html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?></title>
    <?php if (isset($pending)): ?>
        <?= Html::cssFile('@web/css/custom.css') ?>
    <?php elseif (isset($changeableVote)): ?>
        <?= Html::cssFile('@web/css/main.css') ?>
        <?= Html::cssFile('@web/css/font-awesome.css') ?>
    <?php endif; ?>
    <?php // На окремому домені адмінки немає публічних URL фронтенду. ?>
    <?= Html::style(file_get_contents(Yii::getAlias('@frontend/web/css/poll-choices.css'))) ?>
</head>
<body class="choice-preview">
<main>
    <p class="choice-preview-note"><?= $test
        ? Yii::t('poll', 'Тестове голосування. Голоси зберігаються.')
        : Yii::t('poll', 'Попередній перегляд. Голоси не зберігаються.') ?></p>
    <article class="poll_block poll_view_page">
        <div class="poll_view_title_row"><h1><?= $title ?></h1></div>
        <?php if (isset($pending)): ?>
            <?= $this->render('guest-sample', [
                'poll' => $poll, 'step' => $step, 'totalSteps' => $pending->sampleStepCount,
                'sampleVoteId' => $pending->id,
            ]) ?>
        <?php elseif (isset($results)): ?>
            <?php if (isset($changeableVote)): ?>
                <?= $this->render('change-vote', [
                    'poll' => $poll, 'changeableVote' => $changeableVote, 'resetHere' => true,
                ]) ?>
            <?php endif; ?>
            <?= Html::beginForm($testRoute, 'get', ['class' => 'choice-filters']) ?>
                <?php foreach ($filters as $name => [$label, $items]): ?>
                    <?php if ($items): ?>
                        <label><?= Html::encode($label) ?>
                            <?= Html::dropDownList($name, $selected[$name], [0 => Yii::t('poll', 'Всі')] + $items) ?>
                        </label>
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class="poll-choices-actions">
                    <?= Html::submitButton(Yii::t('poll', 'Показати голоси')) ?>
                    <?= Html::a(Yii::t('poll', 'Очистити'), $testRoute) ?>
                </div>
            <?= Html::endForm() ?>
            <?php if (!$results['participants']): ?>
                <p role="status"><?= Yii::t('poll', 'Недостатньо даних') ?></p>
            <?php else: ?>
                <p><strong><?= Yii::t('poll', 'Учасників: {people}. Вибрано відповідей: {choices}.', [
                    'people' => $results['participants'], 'choices' => $results['selections'],
                ]) ?></strong></p>
                <p><?= Yii::t('poll', 'Відсотки показують частку учасників, які вибрали кожну відповідь. Сума може перевищувати 100%.') ?></p>
                <?php foreach ($poll->pollOptions as $option): ?>
                    <?php $count = (int) ($results['counts'][$option->id] ?? 0); ?>
                    <div class="choice-result">
                        <span><?= Html::encode(Html::decode($option->title)) ?></span>
                        <strong><?= $count ?> (<?= round(100 * $count / $results['participants'], 1) ?>%)</strong>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php else: ?>
            <?= $test ? Html::beginForm('', 'post') : '' ?>
            <?= $this->renderFile('@frontend/modules/poll/views/poll/multiple-choices.php', ['poll' => $poll, 'test' => $test]) ?>
            <?= $test ? Html::endForm() : '' ?>
        <?php endif; ?>
    </article>
</main>
<?php if (isset($results, $changeableVote)): ?>
    <?= Html::jsFile('@web/js/vote-reset.js') ?>
<?php elseif (!isset($pending) && !isset($results)): ?>
    <?= Html::script(file_get_contents(Yii::getAlias('@frontend/web/js/poll-choices.js'))) ?>
<?php endif; ?>
</body>
</html>
