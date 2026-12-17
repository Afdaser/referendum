<?php

namespace backend\modules\poll\controllers;

use common\models\PollFaq;
use backend\modules\poll\models\Poll;
use common\models\User;
use common\models\search\PollSearch;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\filters\VerbFilter;

/**
 * PollController implements the CRUD actions for Poll model.
 */
class PollController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                        'choice-test' => ['POST'],
                        'generate-region-image' => ['POST'],
                        'delete-region-image' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionChoiceTest($id)
    {
        $poll = $this->choiceDraft($id);
        $token = Yii::$app->security->generateRandomString();
        if (!Yii::$app->choiceTestCache->set(hash('sha256', $token), (int) $poll->id, 3600)) {
            throw new \yii\web\ServerErrorHttpException();
        }
        $domain = Yii::$app->params['langDomains'][$poll->poll_language_id] ?? SITE_DOMAIN;
        return $this->redirect(SITE_PROTOCOL . $domain . '/poll/poll/choice-test?token=' . $token, 303);
    }

    public function actionChoicePreview($id)
    {
        $poll = $this->choiceDraft($id);
        Yii::$app->language = $poll->language->locale ?? Yii::$app->language;
        return $this->renderPartial('@frontend/modules/poll/views/poll/choice-preview.php', ['poll' => $poll, 'test' => false]);
    }

    private function choiceDraft($id): Poll
    {
        if (Yii::$app->user->isGuest || !Yii::$app->user->identity->isAdmin) {
            throw new \yii\web\ForbiddenHttpException();
        }
        $poll = $this->findModel($id);
        if (!$poll->getAttribute('multiple_choice') || (int) $poll->status !== Poll::POLL_STATUS_UNPUBLISHED) {
            throw new NotFoundHttpException();
        }

        $headers = Yii::$app->response->headers;
        $headers->set('X-Robots-Tag', 'noindex, nofollow');
        $headers->set('Cache-Control', 'private, no-store');
        return $poll;
    }

    public function actionGenerateRegionImage($id)
    {
        return $this->regionImageAction($id, false);
    }

    public function actionDeleteRegionImage($id)
    {
        return $this->regionImageAction($id, true);
    }

    private function regionImageAction($id, bool $delete)
    {
        if (Yii::$app->user->isGuest || !Yii::$app->user->identity->isAdmin) {
            throw new \yii\web\ForbiddenHttpException();
        }
        $poll = $this->findModel($id);
        try {
            if ($delete) {
                \common\helpers\PollRegionImage::delete((int) $poll->id);
            } else {
                \common\helpers\PollRegionImage::generate($poll);
            }
            Yii::$app->session->setFlash('success', $delete ? 'Файл зображення повністю видалено.' : 'PNG створено та розміщено на сторінці опитування.');
        } catch (\Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash('error', $exception instanceof \RuntimeException
                ? $exception->getMessage() : 'Не вдалося створити зображення. Подробиці записано в журнал помилок.');
        }
        return $this->redirect(['update', 'id' => $poll->id]);
    }

    public function actionUserSearch(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        // Увесь список завантажується лише після відкриття поля, а не разом зі сторінкою форми.
        $query = User::find()->select(['id', 'username'])->orderBy('username');
        if ($term = trim((string)$this->request->get('q', ''))) {
            $query->andWhere(['like', 'username', $term]);
        }
        return [
            'results' => array_map(static function (array $user): array {
                return ['id' => (string)$user['id'], 'text' => $user['username']];
            }, $query->asArray()->all()),
        ];
    }

    /**
     * Lists all Poll models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new PollSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        // Гарантуємо, що в адмінці нові опитування показуються першими за замовчуванням.
        $dataProvider->getSort()->defaultOrder = ['date_add' => SORT_DESC];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Poll model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Poll model.
     * Після створення відкриває варіанти відповіді нового опитування.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Poll();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                // Після збереження синхронізуємо теги, щоб одразу створити зв'язки.
                $model->syncTags($model->tagNames);
                $this->savePollFaq($model);
                return $this->redirect(['/poll/poll-option/index', 'PollOptionSearch' => ['poll_id' => $model->id]]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Poll model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost) {
            $post = $this->request->post();
            // Порожній Select2 надсилає рядок, а при зміні мови старі теги не можна переносити.
            $languageChanged = (int)($post['Poll']['poll_language_id'] ?? 0) !== (int)$model->poll_language_id;
            $post['Poll']['tagNames'] = $languageChanged ? [] : (array)($post['Poll']['tagNames'] ?? []);

            if ($model->load($post) && $model->save()) {
                // Оновлюємо теги після збереження, щоб відобразити всі зміни зі сторінки редагування.
                $model->syncTags($model->tagNames);
                $this->savePollFaq($model);
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Poll model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Poll model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Poll the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Poll::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }

    /**
     * Зберігає індивідуальні FAQ для конкретного опитування.
     */
    private function savePollFaq(Poll $poll): void
    {
        $rows = $this->request->post('PollFaq', []);
        $position = 0;
        $savedIds = [];

        foreach ($rows as $row) {
            $question = trim((string)($row['question'] ?? ''));
            $answer = trim((string)($row['answer'] ?? ''));
            $id = isset($row['id']) ? (int)$row['id'] : null;

            if ($question === '' && $answer === '') {
                continue;
            }

            // Не зберігаємо неповні FAQ-рядки, щоб не створювати «невидимі» записи.
            if ($question === '' || $answer === '') {
                continue;
            }

            $faq = $id ? PollFaq::findOne(['id' => $id, 'poll_id' => $poll->id]) : null;
            if (!$faq) {
                $faq = new PollFaq(['poll_id' => $poll->id]);
            }

            $faq->poll_id = $poll->id;
            $faq->question = $question;
            $faq->answer = $answer;
            $faq->position = $position++;
            // Додатково валідуємо модель перед збереженням навіть для повних рядків.
            if (!$faq->validate()) {
                continue;
            }

            $faq->save(false);
            $savedIds[] = $faq->id;
        }

        if (!empty($savedIds)) {
            PollFaq::deleteAll(['and', ['poll_id' => $poll->id], ['not in', 'id', $savedIds]]);
        } else {
            PollFaq::deleteAll(['poll_id' => $poll->id]);
        }
    }
}
