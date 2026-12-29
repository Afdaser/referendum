<?php

namespace frontend\components;

use Yii;
use yii\web\UrlManager;
use common\models\Language;
use common\models\Poll;

/**
 * Description of LanguageUrlManager
 *
 * @author alex
 */
class LanguageUrlManager extends UrlManager {

    public function init() {
//        echo '<h2>'.\Yii::$app->language.'</h2>';
//        die(__METHOD__);
        parent::init();
    }

    public function createLangUrl($language, $ampersand = '&') {
        if (Language::isRightLanguage($language)) {
            return 'https://' . $language . '.' . SITE_DOMAIN;
        } else {
            $route = Yii::$app->createUrl('/');
            $params = $_GET;
            return parent::createUrl($route, $params, $ampersand);
        }
    }

    public function getCurrentLocale() {
        return Yii::$app->language;
    }

    public function createAbsoluteUrl($route, $params = array(), $schema = '', $ampersand = '&') {
        $url = $this->createUrl($route, $params, $ampersand);
        if (strpos($url, 'http') === 0) {
            return $url;
        } else {
            // return $this->getRequest()->getHostInfo($schema) . $url;
            return Yii::$app->request->getHostInfo($schema) . $url;
        }
    }

    private const POLL_ROUTES = ['poll/poll/view', 'poll/poll/guest-sample'];

    public function createUrl($params)
    {
        $route = is_array($params) ? trim($params[0] ?? '', '/') : $params;
        if (!in_array($route, self::POLL_ROUTES, true) || !isset($params['id'])) {
            return parent::createUrl($params);
        }

        $poll = $params['id'];
        if (!$poll instanceof Poll) {
            $columns = ['id', 'poll_language_id'];
            if (Poll::getTableSchema()->getColumn('public_number')) {
                $columns[] = 'public_number';
            }
            $poll = Poll::find()->select($columns)->where(['id' => (int) $poll])->asArray()->one();
        }
        if (!$poll) {
            return parent::createUrl(['/poll/site/index']);
        }
        $params['id'] = $poll['public_number'] ?? $poll['id'];
        $path = parent::createUrl($params);
        $domain = Yii::$app->params['langDomains'][$poll['poll_language_id']] ?? null;
        if ($domain && $domain !== Yii::$app->request->hostName) {
            return SITE_PROTOCOL . $domain . $path;
        }
        return $path;
    }

    public function parseRequest($request)
    {
        $result = parent::parseRequest($request);
        if (!$result || !in_array($result[0], self::POLL_ROUTES, true) || !isset($result[1]['id'])) {
            return $result;
        }
        $number = (int) $result[1]['id'];
        $host = strtolower($request->hostName);
        $language = array_search($host, Yii::$app->params['langDomains'], true);
        if ($language === false && $host === 'uk.' . SITE_DOMAIN) {
            $language = array_search('ua.' . SITE_DOMAIN, Yii::$app->params['langDomains'], true);
        }
        $table = Poll::getTableSchema();
        if (!$table->getColumn('public_number')) {
            return $result;
        }

        $id = false;
        if ($language !== false) {
            $id = Poll::find()->select('id')->where(['poll_language_id' => $language])
                ->andWhere(['or', ['public_number' => $number], ['public_number' => null, 'id' => $number]])
                ->scalar();
        }
        // Старі посилання з іншого піддомену ведуть на канонічну адресу.
        if (!$id) {
            $id = Poll::find()->select('id')->where(['id' => $number])
                ->andWhere(['or', ['public_number' => $number], ['public_number' => null]])->scalar();
        }
        if (!$id) {
            throw new \yii\web\NotFoundHttpException();
        }
        $result[1]['id'] = (int) $id;
        return $result;
    }
}
