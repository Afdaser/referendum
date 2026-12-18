<?php
use yii\helpers\Html;

/** @var common\models\Poll $poll */
$options = $poll->pollOptions;
$count = count($options);
$limit = min($count, (int) $poll->choice_limit ?: $count);
?>
<?php if ($count < 2): ?>
    <p><?= !empty($submit) ? Yii::t('poll', 'Недостатньо даних') : 'Для перегляду додайте щонайменше два опубліковані варіанти відповіді.' ?></p>
<?php else: ?>
<fieldset class="poll-choices" data-limit="<?= $limit ?>"
          data-limit-message="<?= Html::encode(Yii::t('poll', 'Ліміт вичерпано. Зніміть позначку, щоб вибрати іншу відповідь.')) ?>"
          <?php if (empty($submit)): ?>data-preview-message="Вибір перевірено. Голос не записано."<?php endif; ?>>
    <legend><?= $limit < $count
        ? Yii::t('poll', 'Виберіть до {limit} варіантів', ['limit' => $limit])
        : Yii::t('poll', 'Виберіть один або кілька варіантів') ?></legend>
    <?php foreach ($options as $option): ?>
        <div class="item_chose_poll"><label class="radio_link">
            <input class="radio_indicator" type="checkbox" name="options[]" value="<?= (int) $option->id ?>">
            <span class="link_text"><?= Html::encode(Html::decode($option->title)) ?></span>
        </label></div>
    <?php endforeach; ?>
    <div class="form-group">
        <button class="btn btn-success" type="<?= !empty($submit) ? 'submit' : 'button' ?>" disabled><?= Yii::t('poll', 'Проголосувати') ?></button>
        <span aria-live="polite"><?= Yii::t('poll', 'Вибрано') ?> <b data-choice-count>0</b> / <?= $limit ?></span>
    </div>
    <div class="help-block" data-choice-message role="status"></div>
</fieldset>
<?php endif; ?>
