<?php
use yii\helpers\Html;

/** @var common\models\Poll $poll */
$options = $poll->pollOptions;
$count = count($options);
$limit = min($count, (int) $poll->choice_limit ?: $count);
?>
<?php if ($count < 2): ?>
    <p><?= Yii::t('poll', !empty($submit) ? 'Недостатньо даних' : 'Для перегляду додайте щонайменше два опубліковані варіанти відповіді.') ?></p>
<?php else: ?>
<fieldset class="poll-choices" data-limit="<?= $limit ?>"
          data-limit-message="<?= Html::encode(Yii::t('poll', 'Ліміт вичерпано. Зніміть позначку, щоб вибрати іншу відповідь.')) ?>"
          data-preview-message="<?= Html::encode(Yii::t('poll', 'Вибір перевірено. Голос не записано.')) ?>">
    <legend><?= $limit < $count
        ? Yii::t('poll', 'Виберіть до {limit} варіантів', ['limit' => $limit])
        : Yii::t('poll', 'Виберіть один або кілька варіантів') ?></legend>
    <?php foreach ($options as $option): ?>
        <label class="poll-choice">
            <input type="checkbox" name="options[]" value="<?= (int) $option->id ?>">
            <span><?= Html::encode(Html::decode($option->title)) ?></span>
        </label>
    <?php endforeach; ?>
    <div class="poll-choices-actions">
        <button type="<?= !empty($submit) ? 'submit' : 'button' ?>" disabled><?= Yii::t('poll', 'Проголосувати') ?></button>
        <span aria-live="polite"><?= Yii::t('poll', 'Вибрано') ?> <b>0</b> / <?= $limit ?></span>
    </div>
    <div class="poll-choices-message" role="status"></div>
</fieldset>
<?php endif; ?>
