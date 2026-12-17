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
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/main.css">
    <link rel="stylesheet" href="/css/poll-choices.css">
    <script src="/js/poll-choices.js" defer></script>
</head>
<body class="choice-preview">
<main>
    <p class="choice-preview-note"><?= Yii::t('poll', 'Попередній перегляд. Голоси не зберігаються.') ?></p>
    <article class="poll_block poll_view_page">
        <div class="poll_view_title_row"><h1><?= $title ?></h1></div>
        <?= $this->renderFile('@frontend/modules/poll/views/poll/multiple-choices.php', ['poll' => $poll]) ?>
    </article>
</main>
</body>
</html>
