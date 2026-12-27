<?php

namespace backend\controllers;

use common\models\LoginForm;
use Yii;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\FileHelper;
use yii\validators\ImageValidator;
use yii\web\Controller;
use yii\web\UploadedFile;
use yii\web\Response;

/**
 * Site controller
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['login', 'error'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['upload-editor-image'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            return Yii::$app->user->identity->isAdmin;
                        },
                    ],
                    [
                        'actions' => ['logout', 'index'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'upload-editor-image' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => \yii\web\ErrorAction::class,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    public function actionUploadEditorImage()
    {
        $file = UploadedFile::getInstanceByName('file');
        $validator = new ImageValidator([
            'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'maxSize' => 5 * 1024 * 1024,
        ]);
        if (!$validator->validate($file, $error)) {
            Yii::$app->response->statusCode = 422;
            return $this->asJson(['error' => $error]);
        }

        $urlPath = '/uploads/editor/';
        $directory = Yii::getAlias('@frontend/web') . $urlPath;
        $name = Yii::$app->security->generateRandomString() . '.' . strtolower($file->extension);
        if (!FileHelper::createDirectory($directory) || !$file->saveAs($directory . $name)) {
            Yii::$app->response->statusCode = 500;
            return $this->asJson(['error' => 'Не вдалося зберегти зображення.']);
        }

        $publicBase = Yii::$app->params['editorImageBaseUrl'] ?? SITE_PROTOCOL . SITE_DOMAIN;
        return $this->asJson(['location' => rtrim($publicBase, '/') . $urlPath . $name]);
    }

    /**
     * Login action.
     *
     * @return string|Response
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $this->layout = 'blank';

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }
}
