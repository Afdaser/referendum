<?php
use yii\helpers\Html;

/** @var backend\modules\poll\models\Poll $model */
/** @var yii\widgets\ActiveForm $form */
if (!$model->hasAttribute('multiple_choice')) {
    echo Html::tag('p', Yii::t('poll', 'Для налаштування типу голосування застосуйте міграцію бази даних.'), ['class' => 'alert alert-warning']);
    return;
}
$locked = $model->hasVotes();
$types = [0 => Yii::t('poll', 'Один варіант'), 1 => Yii::t('poll', 'Кілька варіантів')];
?>
<div class="panel panel-default">
    <div class="panel-heading"><strong><?= Html::encode($model->getAttributeLabel('multiple_choice')) ?></strong></div>
    <div class="panel-body">
        <?php if ($locked): ?>
            <strong><?= Html::encode($types[(int) $model->multiple_choice]) ?></strong>
            <p class="help-block"><?= Yii::t('poll', 'Після отримання голосів тип і ліміт змінити не можна.') ?></p>
            <?= Html::error($model, 'multiple_choice') ?>
        <?php else: ?>
            <?= $form->field($model, 'multiple_choice')->radioList($types, [
                'itemOptions' => ['labelOptions' => ['class' => 'radio-inline']],
            ])->label(false) ?>
            <div id="poll-choice-settings" <?= $model->multiple_choice ? '' : 'hidden' ?>>
                <div class="row">
                    <div class="col-sm-6">
                        <?= $form->field($model, 'choice_limit', ['enableClientValidation' => false])
                            ->input('number', ['min' => 2, 'step' => 1])
                            ->hint(Yii::t('poll', 'Вкажіть число від 2 або залиште поле порожнім, щоб дозволити вибрати всі варіанти.')) ?>
                    </div>
                </div>
                <p class="text-info"><?= Yii::t('poll', 'Опитування з кількома відповідями поки зберігається лише як чернетка.') ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
if (!$locked) {
    $this->registerJs(<<<'JS'
var choiceMode = $('#poll-multiple_choice input[type=radio]');
var draftFields = $('#poll-status, #poll-show_on_slider');
function updateChoiceSettings() {
    var multiple = choiceMode.filter(':checked').val() === '1';
    $('#poll-choice-settings').prop('hidden', !multiple);
    $('#poll-choice_limit').prop('disabled', !multiple);
    draftFields.each(function () {
        if (multiple) {
            if (this.dataset.originalValue === undefined) this.dataset.originalValue = this.value;
            this.value = this.id === 'poll-status' ? '2' : '0';
        } else if (this.dataset.originalValue !== undefined) {
            this.value = this.dataset.originalValue;
            delete this.dataset.originalValue;
        }
        this.readOnly = multiple;
    });
}
choiceMode.on('change', updateChoiceSettings);
updateChoiceSettings();
JS
    );
}
?>
