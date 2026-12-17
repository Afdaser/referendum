<?php
use yii\helpers\Html;
Yii::$app->language = 'uk-UA';

/** @var common\models\Poll $poll */
$title = Html::encode(Html::decode($poll->title));
?>
<!doctype html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?></title>
    <?= Html::style(file_get_contents(Yii::getAlias('@frontend/web/css/bootstrap.min.css'))) ?>
    <?= Html::style(file_get_contents(Yii::getAlias('@frontend/web/css/main.css'))) ?>
    <?php if (isset($pending)): ?>
        <?= Html::cssFile('@web/css/custom.css') ?>
    <?php elseif (isset($changeableVote)): ?>
        <?= Html::cssFile('@web/css/font-awesome.css') ?>
    <?php endif; ?>
    <?php // На окремому домені адмінки немає публічних URL фронтенду. ?>
    <?= Html::style(file_get_contents(Yii::getAlias('@frontend/web/css/poll-choices.css'))) ?>
</head>
<body class="choice-preview">
<main>
    <p class="choice-preview-note"><?= $test
        ? 'Тестове голосування. Голоси зберігаються.'
        : 'Попередній перегляд. Голоси не зберігаються.' ?></p>
    <article class="poll_block poll_view_page">
        <div class="poll_view_title_row"><h1><?= $title ?></h1></div>
        <?php if (isset($pending)): ?>
            <?= $this->render('guest-sample', [
                'poll' => $poll, 'step' => $step, 'totalSteps' => $pending->sampleStepCount,
                'sampleVoteId' => $pending->id, 'sampleHere' => true,
            ]) ?>
        <?php elseif (!empty($report)): ?>
            <?php if (isset($changeableVote)): ?>
                <?= $this->render('change-vote', [
                    'poll' => $poll, 'changeableVote' => $changeableVote, 'resetHere' => true,
                ]) ?>
            <?php endif; ?>
            <div class="container_graph poll-choice-results"><?= $this->render('choice-results', $report) ?></div>
        <?php else: ?>
            <?= $test ? Html::beginForm('', 'post') : '' ?>
            <?= $this->renderFile('@frontend/modules/poll/views/poll/multiple-choices.php', ['poll' => $poll, 'submit' => $test]) ?>
            <?= $test ? Html::endForm() : '' ?>
        <?php endif; ?>
    </article>
</main>
<?php if (!empty($report) && isset($changeableVote)): ?>
    <?= Html::jsFile('@web/js/vote-reset.js') ?>
<?php elseif (!isset($pending) && empty($report)): ?>
    <?= Html::script(file_get_contents(Yii::getAlias('@frontend/web/js/poll-choices.js'))) ?>
<?php endif; ?>
</body>
</html>
