<?php
use yii\helpers\Html;
?>
<?= Html::beginForm($route, 'get', ['class' => 'choice-filters']) ?>
    <?php foreach ($filters as $name => [$label, $items]): ?>
        <?php if ($items): ?>
            <label><?= Html::encode($label) ?>
                <?= Html::dropDownList($name, $selected[$name], [0 => Yii::t('poll', 'Всі')] + $items) ?>
            </label>
        <?php endif; ?>
    <?php endforeach; ?>
    <div class="poll-choices-actions">
        <?= Html::submitButton(Yii::t('poll', 'Показати голоси')) ?>
        <?= Html::a(Yii::t('poll', 'Очистити'), $route) ?>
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
        <div class="choice-result" style="--share: <?= round(100 * $count / $results['participants'], 2) ?>%">
            <span><?= Html::encode(Html::decode($option->title)) ?></span>
            <strong><?= $count ?> (<?= round(100 * $count / $results['participants'], 1) ?>%)</strong>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
