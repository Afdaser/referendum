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
    <?php // На окремому домені адмінки немає публічних URL фронтенду. ?>
    <?= Html::style(file_get_contents(Yii::getAlias('@frontend/web/css/poll-choices.css'))) ?>
</head>
<body class="choice-preview">
<main>
    <p class="choice-preview-note"><?= Yii::t('poll', 'Попередній перегляд. Голоси не зберігаються.') ?></p>
    <article class="poll_block poll_view_page">
        <div class="poll_view_title_row"><h1><?= $title ?></h1></div>
        <?= $this->renderFile('@frontend/modules/poll/views/poll/multiple-choices.php', ['poll' => $poll]) ?>
    </article>
</main>
<?= Html::script(file_get_contents(Yii::getAlias('@frontend/web/js/poll-choices.js'))) ?>
</body>
</html>
