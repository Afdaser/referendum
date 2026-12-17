<?php
use yii\helpers\Html;
$expanded = (bool) array_filter($selected);
?>
<div class="show_voices_b">
    <div class="title_show_voice clearfix">
        <a class="toggle_b<?= $expanded ? '' : ' collapsed' ?>" href="#choice-filter-<?= (int) $poll->id ?>" data-toggle="collapse" aria-expanded="<?= $expanded ? 'true' : 'false' ?>" aria-controls="choice-filter-<?= (int) $poll->id ?>"><?= Yii::t('poll', 'Показати голоси') ?> <i class="fa fa-angle-up"></i></a>
        <span class="right_clear_btn">
            <?= Html::a('<i class="clear_btn_ico" aria-hidden="true"></i> <span>' . Html::encode(Yii::t('poll', 'Очистити')) . '</span>', $route, ['class' => 'clear_btn']) ?>
        </span>
    </div>
    <div id="choice-filter-<?= (int) $poll->id ?>" class="for_collapsing collapse<?= $expanded ? ' in' : '' ?>">
        <?= Html::beginForm($route, 'get') ?>
            <div class="select_blocks select_blocks--with-region">
                <?php foreach ($filters as $name => [$label, $items]): ?>
                    <?php if ($items): ?>
                        <label class="item_show">
                            <span><?= Html::encode($label) ?></span>
                            <?= Html::dropDownList($name, $selected[$name], [0 => Yii::t('poll', 'Всі')] + $items, ['onchange' => 'this.form.submit()']) ?>
                        </label>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?= Html::endForm() ?>
    </div>
</div>
