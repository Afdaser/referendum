<?php
use yii\helpers\Html;
use common\helpers\PollRegionImage;

/** @var common\models\Poll $model */
if (Yii::$app->user->isGuest) { return; }
$user = Yii::$app->user->identity;
if (!$user->isAdmin): ?>
    <div class="alert alert-warning" role="status">
        Щоб створити або оновити PNG опитування, увійдіть як адміністратор.
        Поточний акаунт «<?= Html::encode($user->username) ?>» не має цих прав.
    </div>
    <?php return; ?>
<?php endif;
\yii\web\YiiAsset::register($this);
$image = PollRegionImage::info((int) $model->id);
$domain = Yii::$app->params['langDomains'][$model->poll_language_id] ?? SITE_DOMAIN;
?>
<div class="panel panel-default">
    <div class="panel-heading">Зображення результатів за регіонами, статтю та віком</div>
    <div class="panel-body">
        <p>PNG містить збережений знімок результатів. Щоб оновити цифри, створіть його повторно.</p>
        <?= Html::beginForm(['generate-region-image', 'id' => $model->id], 'post') ?>
        <?= Html::submitButton($image ? 'Оновити PNG' : 'Створити PNG', ['class' => 'btn btn-success']) ?>
        <?= Html::endForm() ?>
        <?php if ($image): ?>
            <p><?= Html::a('Відкрити PNG', 'https://' . $domain . $image['url'], ['target' => '_blank', 'rel' => 'noopener']) ?></p>
            <?= Html::beginForm(['delete-region-image', 'id' => $model->id], 'post') ?>
            <?= Html::submitButton('Видалити файл PNG', ['class' => 'btn btn-danger', 'data-confirm' => 'Повністю видалити файл зображення з сервера?']) ?>
            <?= Html::endForm() ?>
        <?php endif; ?>
    </div>
</div>
