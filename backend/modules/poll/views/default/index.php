<?php

use dosamigos\chartjs\ChartJs;
use yii\helpers\Html;
use yii\web\JsExpression;

// Українські написи задаємо безпосередньо, бо українська є вихідною мовою застосунку.
$this->title = Yii::t('app', 'Панель керування');

/* @var $this yii\web\View */
?>
<section class="content">
    <?php if (!empty($data['monthly_diagram']['labels'])): ?>
        <!-- Окремий рядок з великими числами, щоб адміністратор одразу бачив динаміку місяця. -->
        <div class="row">
            <div class="col-md-6">
                <div class="box box-primary">
                    <div class="box-body text-center" style="padding: 28px 16px;">
                        <div style="font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #3c8dbc;">
                            <?= Yii::t('app', 'ЦЬОГО МІСЯЦЯ') ?>
                        </div>
                        <div style="font-size: 56px; line-height: 1.1; font-weight: 800; color: #1f2d3d; margin-top: 8px;">
                            <?= number_format((int)($data['monthly_totals']['current'] ?? 0), 0, '.', ' ') ?>
                        </div>
                        <div style="font-size: 14px; color: #6c757d; margin-top: 6px;">
                            <?= Yii::t('app', 'голосів в опитуваннях') ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="box box-info">
                    <div class="box-body text-center" style="padding: 28px 16px;">
                        <div style="font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #00acd6;">
                            <?= Yii::t('app', 'МИНУЛОГО МІСЯЦЯ') ?>
                        </div>
                        <div style="font-size: 56px; line-height: 1.1; font-weight: 800; color: #1f2d3d; margin-top: 8px;">
                            <?= number_format((int)($data['monthly_totals']['previous'] ?? 0), 0, '.', ' ') ?>
                        </div>
                        <div style="font-size: 14px; color: #6c757d; margin-top: 6px;">
                            <?= Yii::t('app', 'голосів в опитуваннях') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Другий рядок показує динаміку коментарів з клікабельними числами для швидкого переходу до модерації. -->
        <div class="row">
            <div class="col-md-6">
                <div class="box box-warning">
                    <div class="box-body text-center" style="padding: 22px 16px;">
                        <div style="font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #f39c12;">
                            <?= Yii::t('app', 'КОМЕНТАРІ ЦЬОГО МІСЯЦЯ') ?>
                        </div>
                        <div style="font-size: 48px; line-height: 1.1; font-weight: 800; margin-top: 8px;">
                            <?= Html::a(number_format((int)($data['comments_monthly_totals']['current'] ?? 0), 0, '.', ' '), ['/poll/poll-comment/index'], ['style' => 'color: #1f2d3d; text-decoration: underline;']) ?>
                        </div>
                        <div style="font-size: 14px; color: #6c757d; margin-top: 6px;">
                            <?= Yii::t('app', 'коментарів в опитуваннях') ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="box box-warning">
                    <div class="box-body text-center" style="padding: 22px 16px;">
                        <div style="font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #f39c12;">
                            <?= Yii::t('app', 'КОМЕНТАРІ МИНУЛОГО МІСЯЦЯ') ?>
                        </div>
                        <div style="font-size: 48px; line-height: 1.1; font-weight: 800; margin-top: 8px;">
                            <?= Html::a(number_format((int)($data['comments_monthly_totals']['previous'] ?? 0), 0, '.', ' '), ['/poll/poll-comment/index'], ['style' => 'color: #1f2d3d; text-decoration: underline;']) ?>
                        </div>
                        <div style="font-size: 14px; color: #6c757d; margin-top: 6px;">
                            <?= Yii::t('app', 'коментарів в опитуваннях') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <?php if (!empty($data['monthly_diagram']['labels'])): ?>
            <div class="col-md-12">
                <!-- AREA CHART -->
                <div class="box box-success">
                    <div class="box-header with-border">
                        <h3 class="box-title"><?= Yii::t('app', 'Останні голоси'); ?></h3>
                    </div>
                    <div class="box-body">
                        <!-- Повертаємо розмір графіка до історичного вигляду, як до PR #294. -->
                        <div class="chart">
                            <?=
                            ChartJs::widget([
                                'type' => 'bar',
                                'options' => [
                                    'id' => 'monthly_votes_chart',
                                    'height' => 80,
                                    'width' => 400
                                ],
                                'clientOptions' => [
                                    // Клік по стовпчику прибирає відповідний місяць з усіх серій.
                                    'onClick' => new JsExpression("function(e, a) {
                                        if (!a || !a.length) return;
                                        var i = (a[0].index !== undefined) ? a[0].index : a[0]._index, d = this.data;
                                        if (i === undefined || i < 0 || i >= d.labels.length) return;
                                        d.labels.splice(i, 1); d.datasets.forEach(function(s) { s.data.splice(i, 1); });
                                        this.update();
                                    }"),
                                    // Не змінюємо поведінку ресайзу, щоб зберегти історичну висоту графіка.
                                ],
                                'data' => [
                                    'labels' => $data['monthly_diagram']['labels'],
                                    'datasets' => [
                                        [
                                            'label' => Yii::t('app', 'Голоси зареєстрованих користувачів'),
                                            'backgroundColor' => "rgba(78,115,223,0.8)",
                                            'borderColor' => "rgba(68,114,196,1)",
                                            'pointBackgroundColor' => "rgba(179,181,198,1)",
                                            'pointBorderColor' => "#fff",
                                            'pointHoverBackgroundColor' => "#fff",
                                            'pointHoverBorderColor' => "rgba(179,181,198,1)",
                                            'data' => $data['monthly_diagram']['active'],
                                        ],
                                        [
                                            'label' => Yii::t('app', 'Голоси гостей'),
                                            'backgroundColor' => "rgba(28, 200, 138, 0.9)",
                                            'borderColor' => "rgba(255,99,132,1)",
                                            'pointBackgroundColor' => "rgba(255,99,132,1)",
                                            'pointBorderColor' => "#fff",
                                            'pointHoverBackgroundColor' => "#fff",
                                            'pointHoverBorderColor' => "rgba(255,99,132,1)",
                                            'data' => $data['monthly_diagram']['inactive'],
                                        ]
                                    ]
                                ]
                            ]);
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php foreach ([1 => 'Голоси за останні 24 години', 7 => 'Голоси за останні 7 днів'] as $days => $heading): ?>
        <div class="box box-success">
            <div class="box-header with-border">
                <h3 class="box-title"><?= $heading ?></h3>
            </div>
            <?php if ($data['recentPolls'][$days]): ?>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-striped">
                        <thead>
                            <tr><th scope="col">Опитування</th><th scope="col" class="text-right">Голоси</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['recentPolls'][$days] as $poll): ?>
                                <tr>
                                    <td><?= Html::a(Html::encode(Html::decode($poll['title'])), ['/poll/poll/update', 'id' => $poll['id']]) ?></td>
                                    <td class="text-right">+<?= (int)$poll['votes'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="box-body">За цей період нових голосів немає.</div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
