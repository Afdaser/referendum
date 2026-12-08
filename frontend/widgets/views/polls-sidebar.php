<?php

use yii\helpers\Html;

/* @var $this PollsSidebar */
?>
<div class="list_poll_b">
    <ul class="nav nav-tabs" role="tablist">
        <li class="active" role="presentation"><a id="list_polls_new_tab" href="#list_polls_new" role="tab" aria-controls="list_polls_new" data-toggle="tab"><?= Yii::t('poll', 'Найновіше') ?></a></li>
        <li role="presentation"><a id="list_polls_popular_tab" href="#list_polls_popular" role="tab" aria-controls="list_polls_popular" data-toggle="tab"><?= Yii::t('poll', 'Популярне') ?></a></li>
    </ul>
    <div class="tab-content">
        <div id="list_polls_new" class="list_polls tab-pane active" role="tabpanel" aria-labelledby="list_polls_new_tab">
<?php foreach ($pollsLast as $poll): ?>
<?php $tags = $poll->tags; $isOpen = $poll->isOpen(); ?>
            <div class="item_list_poll">
                <a href="<?= $poll->url ?>" class="item_list_poll__title"><?= $poll->title ?></a>
<?php if (!empty($tags)): ?>
                <div class="item_list_poll__tags">
                    <span class="item_list_poll__tags-label" aria-hidden="true"><i class="fa fa-tags"></i></span>
<?php foreach ($tags as $tag): ?>
                    <a href="<?= $tag->url ?>" class="item_list_poll__tag"><?= Html::encode($tag->name) ?></a>
<?php endforeach; ?>
                </div>
<?php endif; ?>
                <div class="bottom_item_list_poll">
                    <div class="bottom_item_list_poll__meta"><span class="icon_lock<?= $isOpen ? '' : ' closed' ?>"><i class="fa <?= $isOpen ? 'fa-unlock' : 'fa-lock' ?>"></i></span><?= Yii::t('poll', 'голосів') ?>: <?= $poll->countPollOptionsVoters ?></div>
                    <div class="bottom_item_list_poll__meta bottom_item_list_poll__comments"><i class="fa fa-comments"></i> <?= Yii::t('poll', 'коментарів') ?>: <?= $poll->commentsCount ?></div>
                </div>
            </div>
<?php endforeach; ?>
        </div>
        <div id="list_polls_popular" class="list_polls tab-pane" role="tabpanel" aria-labelledby="list_polls_popular_tab">
<?php foreach ($pollsPopular as $poll): ?>
<?php $tags = $poll->tags; $isOpen = $poll->isOpen(); ?>
            <div class="item_list_poll">
                <a href="<?= $poll->url ?>" class="item_list_poll__title"><?= $poll->title ?></a>
<?php if (!empty($tags)): ?>
                <div class="item_list_poll__tags">
                    <span class="item_list_poll__tags-label" aria-hidden="true"><i class="fa fa-tags"></i></span>
<?php foreach ($tags as $tag): ?>
                    <a href="<?= $tag->url ?>" class="item_list_poll__tag"><?= Html::encode($tag->name) ?></a>
<?php endforeach; ?>
                </div>
<?php endif; ?>
                <div class="bottom_item_list_poll">
                    <div class="bottom_item_list_poll__meta"><span class="icon_lock<?= $isOpen ? '' : ' closed' ?>"><i class="fa <?= $isOpen ? 'fa-unlock' : 'fa-lock' ?>"></i></span><?= Yii::t('poll', 'голосів') ?>: <?= $poll->countPollOptionsVoters ?></div>
                    <div class="bottom_item_list_poll__meta bottom_item_list_poll__comments"><i class="fa fa-comments"></i> <?= Yii::t('poll', 'коментарів') ?>: <?= $poll->commentsCount ?></div>
                </div>
            </div>
<?php endforeach; ?>
        </div>
    </div>
</div>
