<?php
use yii\helpers\Html;
?>
<div id="choice-results-<?= (int) $poll->id ?>">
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

</div>
