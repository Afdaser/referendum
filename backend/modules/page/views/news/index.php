<?php

use common\models\News;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var common\models\search\NewsSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Новини';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="news-index">
    <p>
        <?= Html::a('Додати новину', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php Pjax::begin(); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            [
                'attribute' => 'title',
                'label' => 'Заголовок',
            ],
            [
                'attribute' => 'language_id',
                'label' => 'Піддомен',
                'filter' => News::getSubdomainItems(),
                // Показуємо у гріді той самий підпис, що і в формі редагування.
                'value' => static fn(News $model): string => News::getSubdomainItems()[$model->language_id] ?? '—',
            ],
            [
                'attribute' => 'is_published',
                'label' => 'Статус',
                'filter' => News::getPublishedItems(),
                'value' => static fn(News $model): string => News::getPublishedItems()[$model->is_published] ?? '—',
            ],
            [
                'attribute' => 'published_at',
                'label' => 'Дата',
                'format' => 'datetime',
            ],
            [
                'class' => ActionColumn::class,
                'template' => '{publication} {update} {delete}',
                'buttons' => [
                    'publication' => static function ($url, News $model) {
                        $domain = Yii::$app->params['langDomains'][$model->language_id] ?? null;
                        if (!$model->is_published || !$domain) {
                            return '';
                        }
                        $path = preg_match('/^[\w-]+$/uD', $model->slug)
                            ? '/news/' . rawurlencode($model->slug)
                            : '/news/view?slug=' . rawurlencode($model->slug);
                        $icon = Html::tag('span', '', ['class' => 'glyphicon glyphicon-eye-open', 'aria-hidden' => 'true']);
                        return Html::a($icon, 'https://' . $domain . $path, [
                            'title' => 'Перейти на новину', 'aria-label' => 'Перейти на новину',
                            'target' => '_blank', 'rel' => 'noopener', 'data-pjax' => 0,
                        ]);
                    },
                ],
                'urlCreator' => static fn($action, News $model): string => Url::toRoute([$action, 'id' => $model->id]),
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>
</div>
