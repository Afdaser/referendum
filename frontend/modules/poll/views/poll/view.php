<?php

use yii\web\View;
use frontend\helpers\Url;
use common\helpers\StringHelper;
use common\models\User;
use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/* @var Poll $poll */
/* @var Poll[] $relatedPolls */
/* @var string|null $pageHeading */
/* @var bool $guestSamplePending */

$multiple = (bool) $poll->getAttribute('multiple_choice');
$choiceLocked = $choiceLocked ?? false;
$guestSamplePending = $guestSamplePending ?? false;
$changeableVote = $changeableVote ?? null;
$showChangeVote = $changeableVote !== null && ($multiple || $poll->isShowResult());
$locationCountryCode = \common\helpers\VoteLocations::countryForHost(Yii::$app->request->hostName);
$locationCountryLabel = ['US' => 'USA', 'NZ' => 'New Zealand', 'UA' => 'Україна'][$locationCountryCode] ?? null;

if (!empty($poll->pollLanguage)) {
    Yii::$app->params['canonical'] = Yii::$app->urlManager->createPollLangUrl($poll->pollLanguage->name, '//poll/view', array('id' => $poll->id));
}

// Підтримуємо формат hash-посилання #reply-{id} як при першому відкритті,
// так і при кліку по «Відповісти» без перезавантаження сторінки.
$this->registerJs(<<<JS
(function () {
    function applyReplyHash() {
        var match = window.location.hash.match(/^#reply-(\d+)$/);
        if (!match) {
            return;
        }

        var replyId = match[1];
        var parentInput = document.querySelector('input[name="Profile[comment][parent_id]"]');
        if (parentInput) {
            parentInput.value = replyId;
        }

        var commentsTabTrigger = document.querySelector('a[href="#middle_text_input__comment_b"][data-toggle="tab"]');
        if (commentsTabTrigger && window.jQuery) {
            window.jQuery(commentsTabTrigger).tab('show');
        }

        var commentTextarea = document.querySelector('#middle_text_input__comment_b textarea[name="Profile[comment][content]"]');
        if (commentTextarea) {
            commentTextarea.focus();
        }
    }

    // Запускаємо логіку одразу при завантаженні сторінки.
    applyReplyHash();

    // Повторно запускаємо логіку, коли hash змінюється без reload.
    window.addEventListener('hashchange', applyReplyHash);
})();
JS
, View::POS_END);

?>
<div class="col-md-8">
    <div class="row right_cut_row">
        <div class="chart_b" style="margin-bottom: 5px;">
            <div class="top_b_chart">
                <a class="btn_prev_var" href="<?= Yii::$app->request->referrer; ?>"><?= Yii::t('poll', 'Назад'); ?></a>
            </div>
            <div class="inner_b_chart">
                <div class="poll_block poll_view_page" itemscope itemtype="https://schema.org/DiscussionForumPosting">
<?php $regionImage = $choiceLocked ? null : \common\helpers\PollRegionImage::info((int) $poll->id); ?>
<?php if ($regionImage): ?>
                    <?= Html::tag('link', '', ['itemprop' => 'image', 'href' => Yii::$app->request->hostInfo . $regionImage['url']]); ?>
<?php endif; ?>
                    <meta itemprop="mainEntityOfPage" content="<?= Yii::$app->request->absoluteUrl;?>" />
                    <meta itemprop="url" content="<?= Yii::$app->request->absoluteUrl;?>" />
                    <div class="poll_heading_b clearfix">
                        <div class="left_rating_b" itemprop="interactionStatistic" itemscope itemtype="https://schema.org/InteractionCounter">
                            <button type="button" class="arrow_rating_top" data-id="<?= $poll->id; ?>" aria-label="<?= Yii::t('poll', 'Підняти рейтинг опитування'); ?>"></button><br>
                            <span class="poll_rating" itemprop="userInteractionCount" data-id="<?= $poll->id; ?>"><?= $poll->rating; ?></span><br>
                            <span itemprop="interactionType" content="https://schema.org/LikeAction"></span>
                            <button type="button" class="arrow_rating_down" data-id="<?= $poll->id; ?>" aria-label="<?= Yii::t('poll', 'Знизити рейтинг опитування'); ?>"></button>
                        </div>
                        <div class="middle_title_b">
                            <div class="title_poll poll_view_title_row">
<?php if (!empty($pageHeading)): ?>
                                <h1 itemprop="headline"><?= $pageHeading; ?></h1>
<?php else: ?>
                                <h1 itemprop="headline"><?= Yii::t('poll', 'Опитування: {title}', ['title' => $poll->title]); ?></h1>
<?php endif; ?>
                                <span class="right_block_share_icon poll_view_share">
                                    <?= $this->render('//site/polls/_shareSocial', ['poll' => $poll]); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="middle_name_poll_b clearfix page">
<?php
                        $pollDescription = $poll->getClearedDescribe();
                        // Згортання вмикаємо лише для описів, у яких справді є більше двох абзаців.
                        $isLongDescription = preg_match_all('/<p(?:\s[^>]*)?>/i', $pollDescription) > 2;
                        $descriptionToggleId = 'poll-description-toggle-' . $poll->id;
                        ?>
<?php if ($isLongDescription): ?>
                        <input type="checkbox" id="<?= $descriptionToggleId; ?>" class="poll_description_toggle">
<?php endif; ?>
                        <div class="desc_my_chart" itemprop="text">
                            <?= $pollDescription ?>
                        </div>
<?php if ($isLongDescription): ?>
                        <label for="<?= $descriptionToggleId; ?>" class="poll_description_more"><?= Yii::t('poll', 'Читати далі'); ?></label>
<?php endif; ?>
<?php if ($guestSamplePending): ?>
                        <div id="poll-options" class="poll_options_block">
                            <?= $this->render('guest-sample', ['poll' => $poll, 'step' => $guestSampleStep ?? 1, 'totalSteps' => $guestSampleTotalSteps ?? 2, 'sampleVoteId' => $sampleVoteId ?? null]); ?>
                        </div>
<?php elseif ($multiple): ?>
                        <div id="poll-options">
                            <?= $this->render('choice-public', [
                                'poll' => $poll, 'report' => $choiceReport, 'locked' => $choiceLocked,
                                'showResults' => $choiceShowResults,
                            ]) ?>
                        </div>
<?php else: ?>
<?php $chartData = $poll->getChartData();?>
<?php $bar = StringHelper::formatForBar($chartData); ?>
<?php $pie = StringHelper::formatForPie($chartData); ?>
<?php if(!$poll->isShowResult()):?>
                        <div id="poll-options" class="poll_options_block">
                            <?= $this->render('/poll/options', ['poll' => $poll,'chartData'=>$chartData,'bar'=>$bar,'pie'=>$pie]); ?>
                        </div>
                        <div class="clearfix"></div>
                        <div class="container_graph poll_chart_on_demand" style="display: none;">
                            <?= $this->render('/poll/options', ['poll' => $poll,'chartData'=>$chartData,'bar'=>$bar,'pie'=>$pie,'showChart'=>true,'lazyChart'=>true]); ?>
                        </div>
<?php endif;?>
<?php if($poll->isShowResult()):?>
                        <div class="clearfix"></div>
                        <div id="poll-options" class="container_graph">
                            <?= $this->render('/poll/options', ['poll' => $poll,'chartData'=>$chartData,'bar'=>$bar,'pie'=>$pie]); ?>
                        </div>
<?php endif;?>
<?php endif; ?>
                    </div>
                    <div class="top_poll_b clearfix bottom_space_for_chart poll_view_footer">
                        <div class="poll_view_tags">
<?php foreach ($poll->tags as $pollTag): ?>
                            <a href="<?= $pollTag->url ?>" class="link_poll">#<?= $pollTag->name ?></a>
<?php endforeach; ?>
                        </div>
<?php if (!$guestSamplePending && !$multiple): ?>
<?php
                        $chartTypes = [
                        ['pie_chart', 'pie', 3, Yii::t('poll', 'Показати кругову діаграму')],
                        ['horizontal_b_chart', 'bar', 1, Yii::t('poll', 'Показати горизонтальний графік')],
                        ['vertical_b_chart', 'column', 2, Yii::t('poll', 'Показати вертикальний графік')],
                        ['line_chart', 'line', 4, Yii::t('poll', 'Показати лінійний графік')],
                        ];
                        $chartIcons = ['pie_chart_img', 'vertical_chart_img', 'horizontal_chart_img', 'line_chart_img'];
                        ?>
                        <div class="poll_view_chart_toggle">
                            <span class="chosen_graph_b animated_b">
                                <span class="inner_chosen_graph" role="group" aria-label="<?= Yii::t('poll', 'Тип діаграми результатів') ?>">
<?php foreach ($chartTypes as $chartType): ?>
<?php $active = (int) $poll->result_type === $chartType[2] || (!$poll->result_type && $chartType[2] === 1); ?>
                                    <button type="button" class="<?= $chartType[0] . ($active ? ' active' : '') ?>" data-id="<?= $chartType[1] ?>" aria-label="<?= $chartType[3] ?>" title="<?= $chartType[3] ?>" aria-pressed="<?= $active ? 'true' : 'false' ?>">
<?php if ($active): ?>
<?php foreach ($chartIcons as $chartIcon): ?>
                                        <span class="<?= $chartIcon ?>"></span>
<?php endforeach; ?>
<?php endif; ?>
                                    </button>
<?php endforeach; ?>
                                </span>
                            </span>
                        </div>
<?php endif; ?>
                    </div>
<?php if (!$guestSamplePending): ?>
                    <?php if ($message = Yii::$app->session->getFlash('voteChangeMessage')): ?>
                        <div class="alert alert-info" role="status"><?= Html::encode($message) ?></div>
                    <?php endif; ?>
<?php if ($multiple && $showChangeVote): ?>
                    <div class="show_voices_b">
                        <div class="title_show_voice clearfix title_show_voice--revote">
                            <?= $this->render('change-vote', ['poll' => $poll, 'changeableVote' => $changeableVote]) ?>
                        </div>
                    </div>
<?php if (!empty($choiceReport)): ?>
                    <?= $this->render('choice-filters', $choiceReport) ?>
<?php endif; ?>
<?php elseif ($multiple && !empty($choiceReport)): ?>
                    <?= $this->render('choice-filters', $choiceReport) ?>
<?php elseif (!$multiple): ?>
                    <div class="show_voices_b">
                        <div class="title_show_voice clearfix<?= $showChangeVote ? ' title_show_voice--revote' : '' ?>">
                            <span class="toggle_b collapsed" data-toggle="collapse" data-target=".for_collapsing"><?= Yii::t('poll', 'Показати голоси') ?> <i class="fa fa-angle-up"></i></span>
                            <?php if ($showChangeVote): ?>
                                <?= $this->render('change-vote', ['poll' => $poll, 'changeableVote' => $changeableVote]) ?>
                            <?php endif; ?>
                            <span class="right_clear_btn">
                                <button type="button" class="clear_btn" aria-label="<?= Yii::t('poll', 'Очистити фільтри голосів') ?>" title="<?= Yii::t('poll', 'Очистити фільтри голосів') ?>">
                                    <i class="clear_btn_ico" aria-hidden="true"></i>
                                    <span><?= Yii::t('poll', 'Очистити') ?></span>
                                </button>
                            </span>
                        </div>
                        <div class="for_collapsing collapse">
                            <div class="select_blocks select_blocks--with-region">
                                <label class="item_show">
                                    <span><?= Yii::t('poll', 'Стать') ?></span>
                                    <select class="gender" aria-label="<?= Yii::t('poll', 'Фільтр голосів за статтю') ?>">
                                        <option value="0"><?= Yii::t('poll', 'Всі') ?></option>
<?php $sexes = User::getUserSexList(); ?>
<?php foreach ($sexes as $index => $sex): ?>
                                        <option value="<?= $index ?>"><?= $sex ?></option>
<?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="item_show">
                                    <span><?= Yii::t('poll', 'Вік') ?></span>
                                    <select class="age" aria-label="<?= Yii::t('poll', 'Фільтр голосів за віком') ?>">
                                        <option value="0"><?= Yii::t('poll', 'Всі') ?></option>
<?php $ages = User::getUserAgeIntervalList(); ?>
<?php foreach ($ages as $index => $age): ?>
                                        <option value="<?= $index ?>"><?= $age ?></option>
<?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="item_show">
                                    <span><?= Yii::t('poll', 'Регіон') ?></span>
                                    <select class="vote-region" aria-label="<?= Yii::t('poll', 'Регіон') ?>">
                                        <option value="0"><?= Yii::t('poll', 'Всі') ?></option>
<?php foreach ($poll->getVoteRegions($locationCountryCode) as $voteRegion): ?>
                                        <option value="<?= (int) $voteRegion['id'] ?>"><?= Html::encode($voteRegion['name'] . ($locationCountryLabel !== null ? ', ' . $locationCountryLabel : ' — ' . $voteRegion['country_name'])) ?></option>
<?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="item_show">
                                    <span><?= Yii::t('poll', 'Реєстрація') ?></span>
                                    <select class="registration" aria-label="<?= Yii::t('poll', 'Фільтр голосів за реєстрацією') ?>">
                                        <option value="0"><?= Yii::t('poll', 'Всі') ?></option>
                                        <option value="1"><?= Yii::t('poll', 'Зареєстровані') ?></option>
                                        <option value="2"><?= Yii::t('poll', 'Незареєстровані') ?></option>
                                    </select>
                                </label>
                            </div>
                        </div>
                    </div>
<?php endif; ?>
<?php endif; ?>
                    <div class="bottom_poll_b clearfix">
                        <span class="item_bottom_poll author-block" itemprop="author" itemscope itemtype="https://schema.org/Person">
                            <?= Yii::t('poll', 'Користувач'); ?>:
                            <a href="<?= Url::toRoute(['/poll/site/user-profile','id'=>$poll->user_id ]);?>" itemprop="url">
                                <span itemprop="name"><?= $poll->author->getFullUserName();?></span>
                            </a>
                        </span>
<?php if ($poll->getAttribute('multiple_choice')): ?>
                        <span class="item_bottom_poll" itemprop="interactionStatistic" itemscope itemtype="https://schema.org/InteractionCounter">
                            <link itemprop="interactionType" href="https://schema.org/VoteAction">
                            <?= Yii::t('poll', 'голосів') ?>: <span itemprop="userInteractionCount"><?= (int) $poll->countPollOptionsVoters ?></span>
                        </span>
<?php else: ?>
                        <span class="item_bottom_poll"><?= Yii::t('poll', 'голосів'); ?>: <?= $poll->countPollOptionsVoters; ?></span>
<?php endif; ?>
<?php
                        $date = new DateTime($poll->date_add, new DateTimeZone('UTC')); // якщо дата в БД у UTC
                        $date->setTimezone(new DateTimeZone('America/New_York'));
                        ?>
                        <span class="item_bottom_poll" itemprop="datePublished" content="<?= $date->format('c'); ?>">
                            <?= $date->format('Y-m-d'); ?>
                        </span>
<?php if (!$poll->isOpen()): ?>
                        <div class="right_poll_status closed" title="<?= $poll->countPollOptionsVoters; ?>/<?= $poll->votes_count_close;?>">
                            <?= Yii::t('poll', 'Закрите голосування'); ?>
                            <span><i class="fa fa-lock"></i></span>
                        </div>
<?php endif; ?>
                    </div>
<?php if (!empty($relatedPolls)): ?>
                    <div class="related-polls-block">
                        <div class="related-polls-title"><?= Yii::t('poll', 'Схожі опитування'); ?></div>
                        <div class="related-polls-list">
<?php foreach ($relatedPolls as $relatedPoll): ?>
                            <div class="related-polls-item">
                                <span class="related-polls-score"><?= (int) $relatedPoll->countPollOptionsVoters; ?></span>
                                <a class="related-polls-link" href="<?= Url::toRoute(['/poll/poll/view', 'id' => $relatedPoll->id]); ?>">
                                    <span class="related-polls-link-text"><?= Html::encode(Html::decode($relatedPoll->title)); ?></span>
                                </a>
                            </div>
<?php endforeach; ?>
                        </div>
                    </div>
<?php endif; ?>
                    <div class="comments_add-answer_b">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="active" role="presentation">
                                <a href="#middle_comments_list_b" role="tab" aria-controls="middle_comments_list_b" data-toggle="tab">
                                    <?= Yii::t('poll', 'Коментарі'); ?>
                                    <span class="count_poll" itemprop="commentCount"><?= count($poll->pollComments); ?></span>
                                </a>
                            </li>
                            <li role="presentation">
                                <a href="#inner_add-answer_b" role="tab" aria-controls="inner_add-answer_b" data-toggle="tab">
                                    <?= Yii::t('poll', 'Запропоновані відповіді'); ?>
                                    <span class="count_poll"><?= count($poll->pollAnswers); ?></span>
                                </a>
                            </li>
                        </ul>
                        <div class="tab-content">
                            <div id="inner_add-answer_b" class="inner_add-answer_b tab-pane">
                                <?= $this->render('/poll/answersBlock', ['answers' => $poll->pollAnswers]); ?>
                            </div>
                            <div id="middle_comments_list_b" class="middle_comments_list_b tab-pane active">
                                <?= $this->render('/poll/commentsBlock', ['comments' => $poll->pollCommentsRoot]); ?>
                            </div>
                        </div>
                        <div class="comments_block_bottom">
                            <ul class="nav nav-tabs" role="tablist">
                                <li class="active" role="presentation"><a href="#middle_text_input__comment_b" role="tab" aria-controls="middle_text_input__comment_b" data-toggle="tab"><?= Yii::t('poll', 'Додати коментар'); ?></a></li>
                                <li role="presentation"><a href="#middle_text_input_b" role="tab" aria-controls="middle_text_input_b" data-toggle="tab"><?= Yii::t('poll', 'Додати варіант відповіді'); ?></a></li>
                            </ul>
                            <div class="tab-content">
                                <div id="middle_text_input_b" class="middle_text_input_b tab-pane">
                                    <form method="post" action="<?= Url::toRoute(['/poll/poll/add-answer']); ?>">
                                        <?= yii\helpers\Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken); ?>
                                        <input name="Profile[answer][poll_id]" type="text" class="autocomplete" value="<?= $poll->id;?>" hidden>
                                        <label class="sr-only" for="answer_text"><?= Yii::t('poll', 'Текст варіанта відповіді'); ?></label>
                                        <textarea id="answer_text" maxlength="60" name="Profile[answer][title]"><?= $answerModel->title;?></textarea>
                                        <div class="count_symbols">
                                            <?= Yii::t('poll', 'Залишилось'); ?>: <span id="textareaFeedback">60</span> <?= Yii::t('poll', 'символів'); ?>
                                        </div>
                                        <div class="bottom_btn_b">
                                            <button type="submit" class="send_btn"><?= Yii::t('poll', 'Надіслати'); ?><i class="send_icon"></i></button>
                                        </div>
                                    </form>
                                </div>
                                <div id="middle_text_input__comment_b" class="middle_text_input_b comments tab-pane active">
                                    <form method="post" action="<?= Url::toRoute(['/poll/poll/add-comment']); ?>">
                                        <?= yii\helpers\Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken); ?>
                                        <input name="Profile[comment][poll_id]" type="text" class="autocomplete" value="<?= $poll->id;?>" hidden>
                                        <input name="Profile[comment][parent_id]" type="text" class="autocomplete" value="<?= isset($commentModel->parent_id)?$commentModel->parent_id:'';?>" hidden>
<?php if (Yii::$app->user->isGuest): ?>
                                        <div class="guest-comment-author-field">
                                            <label for="guest-comment-nickname"><?= Yii::t('poll', 'Нікнейм'); ?></label>
                                            <input
                                            id="guest-comment-nickname"
                                            name="Profile[comment][guest_nickname]"
                                            class="guest-comment-author-input"
                                            type="text"
                                            maxlength="60"
                                            placeholder="<?= Yii::t('poll', 'Ваш нік'); ?>"
                                            value="<?= $commentModel->guest_nickname ?? ''; ?>"
                                            >
                                            <p class="guest-comment-author-hint"><?= Yii::t('poll', 'Вкажіть нікнейм, під яким буде опубліковано коментар.'); ?></p>
                                        </div>
<?php endif; ?>
                                        <label class="sr-only" for="comment_text"><?= Yii::t('poll', 'Текст коментаря'); ?></label>
                                        <textarea id="comment_text" name="Profile[comment][content]"><?= $commentModel->content;?></textarea>
                                        <div class="bottom_btn_b">
                                            <button type="submit" class="send_btn"><?= Yii::t('poll', 'Надіслати'); ?><i class="send_icon"></i></button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
<?php if (!$guestSamplePending && !$choiceLocked): ?>
                        <div class="info_block">
<?php
                            // Дозволяємо перевизначити стандартний блок статистики через адмінку.
                            $infoBlockData = $poll->getStaticInfoBlockData();
                            $customInfoBlock = $poll->getStaticInfoBlock($infoBlockData);
                            $faqList = $poll->getFaqList();
                            ?>
<?php if ($multiple && empty($choiceReport)): ?>
                            <p><?= Yii::t('poll', 'Відсотки показують частку учасників, які вибрали кожну відповідь. Сума може перевищувати 100%.') ?></p>
<?php endif; ?>
<?php if ($customInfoBlock !== null): ?>
                            <?= $customInfoBlock; ?>
<?php else: ?>
                            <h2 itemprop="alternativeHeadline">
                                <?= Yii::t('poll', 'Коротка статистика та результати опитування "{title}"', ['title' => $poll->title]); ?>
                            </h2>
<?php
                            $stats = $infoBlockData['stats'];
                            $registeredVotes = $infoBlockData['registeredVotes'];
                            $guestVotes = $infoBlockData['guestVotes'];
                            $mostPopular = $infoBlockData['mostPopular'];
                            $commentsCount = $infoBlockData['commentsCount'];
                            ?>
                            <p itemprop="text">
<?php if ($poll->getAttribute('multiple_choice')): ?>
                                <strong><?= Yii::t('poll', 'Кілька варіантів') ?>.</strong>
                                <?= Yii::t('poll', 'Учасників: {people}. Вибрано відповідей: {choices}.', [
                                    'people' => $infoBlockData['votesTotal'], 'choices' => $infoBlockData['selections'],
                                ]) ?>
<?php else: ?>
                                <?= Yii::t('poll',
                                'Це онлайн-опитування було створено {date}. Наразі воно зібрало {votes} голосів, серед яких {reg} зареєстрованих користувачів і {guest} незареєстрованих, та {comments} коментарів, відображаючи поточну громадську думку та результати голосування.',
                                [
                                'title' => $poll->title,
                                'date' => $infoBlockData['date'],
                                'votes' => $infoBlockData['votesTotal'],
                                'reg' => $registeredVotes,
                                'guest' => $guestVotes,
                                'comments' => $commentsCount,
                                ]
                                ); ?>
<?php endif; ?>
<?php if (!empty($poll->tags)): ?>
                                <?= Yii::t('poll', 'Це опитування стосується таких тем: {tags}', [
                                'tags' => $infoBlockData['tagsHtml'],
                                ]); ?>.
<?php endif; ?>
                            </p>
<?php if (!empty($stats)): ?>
                            <p><?= Yii::t('poll', 'В цьому публічному опитуванні та опитуванні громадської думки представлені такі варіанти відповідей:') ?></p>
                            <?= $infoBlockData['optionsListHtml']; ?>
<?php if ($mostPopular && !$poll->getAttribute('multiple_choice')): ?>
                            <p>
                                <?= Yii::t('poll',
                                'Як видно з опитування «{title}» найбільше вибрали варіант «{answer}». За нього проголосували {votes} голосів і це {percent}% від всього голосування.',
                                [
                                'title' => $poll->title,
                                'answer' => Html::encode($mostPopular['title']),
                                'votes' => $mostPopular['votes'],
                                'percent' => number_format($mostPopular['percent'], 1),
                                ]
                                ); ?>
                            </p>
<?php endif; ?>
<?php else: ?>
                            <p class="muted"><?= Yii::t('poll', 'У цьому опитуванні ще немає варіантів відповіді.'); ?></p>
<?php endif; ?>
<?php endif; ?>
<?php if ($regionImage && strpos((string) $customInfoBlock, 'data-poll-image="1"') === false): ?>
                            <?= Html::img($regionImage['url'], ['alt' => Yii::t('poll', 'Результати за регіонами, статтю та віком') . ': ' . Html::decode($poll->title), 'width' => $regionImage['width'], 'height' => $regionImage['height'], 'loading' => 'lazy', 'decoding' => 'async', 'style' => 'display:block;width:100%;height:auto;margin:20px 0;']); ?>
<?php endif; ?>
<?php if (!empty($faqList)): ?>
                            <div class="tag-faq" itemscope itemtype="https://schema.org/FAQPage">
                                <h2><?= Yii::t('poll', 'FAQ'); ?></h2>
<?php foreach ($faqList as $faqIndex => $faqItem): ?>
                                <div class="faq_entry" itemprop="mainEntity" itemscope itemtype="https://schema.org/Question">
                                    <button class="faq_question" type="button" aria-expanded="false" aria-controls="poll-faq-answer-<?= $faqIndex; ?>">
                                        <span class="faq_question-text" itemprop="name"><?= Html::encode($faqItem['question']); ?></span>
                                    </button>
                                    <div class="faq_answer" id="poll-faq-answer-<?= $faqIndex; ?>" hidden itemprop="acceptedAnswer" itemscope itemtype="https://schema.org/Answer">
                                        <div itemprop="text"><?= nl2br(Html::encode($faqItem['answer'])); ?></div>
                                    </div>
                                </div>
<?php endforeach; ?>
                            </div>
<?php endif; ?>
                        </div>
<?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$pollId = $poll->id;
$pollTitle = Json::encode($poll->title);

$js = <<<JS
(function(){var faqButtons=document.querySelectorAll('.tag-faq .faq_question');faqButtons.forEach(function(button){button.addEventListener('click',function(){var entry=button.closest('.faq_entry');if(!entry){return;}var isOpen=entry.classList.toggle('is-open');button.setAttribute('aria-expanded',isOpen?'true':'false');var answerId=button.getAttribute('aria-controls');var answer=answerId?document.getElementById(answerId):null;if(answer){answer.hidden=!isOpen;}});});})();
var maxLength = jQuery('#answer_text').attr('maxlength');
jQuery('#answer_text').on('keyup', function () {
    var curLength = jQuery('#answer_text').val().length;
    jQuery(this).val(jQuery(this).val().substr(0, maxLength));
    var remaning = maxLength - curLength;
    if (remaning < 0) remaning = 0;
    jQuery('#textareaFeedback').html(remaning);
    if (remaning < 10) {
        jQuery('#textareaFeedback').addClass('warning');
    } else {
        jQuery('#textareaFeedback').removeClass('warning');
    }
});

 jQuery(document).on('change', '.gender, .age, .registration, .vote-region', function () {
     filterDataChart($pollId, $pollTitle);
 });

jQuery(document).on('click', '.clear_btn', function () {
    clearChartFilters($pollId, $pollTitle);
});


jQuery(document).on('click', '.pie_chart,.horizontal_b_chart,.vertical_b_chart,.line_chart', function () {
    jQuery('#container$pollId').removeClass('pie').removeClass('bar').removeClass('column').removeClass('line');
    jQuery('#container$pollId').addClass(jQuery(this).attr('data-id'));
    filterDataChart($pollId, $pollTitle);
});
JS;

$this->registerJs($js, View::POS_READY);

if (isset($error) && $error) {
    $this->registerJs('alert(' . Json::encode(strip_tags($error)) . ');', View::POS_READY);
}
?>
