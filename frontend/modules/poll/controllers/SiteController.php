<?php

namespace frontend\modules\poll\controllers;

use Yii;
use yii\bootstrap\Html;
use yii\helpers\Url;
//use yii\web\Controller;
use frontend\modules\poll\controllers\AbstractController AS Controller;

use common\models\User;
use common\models\Poll;
use common\models\search\PollSearch;
use common\models\Tag;
use common\models\Language;
use common\models\MainPageSeoText;

class SiteController extends Controller
{

    public $layout='/main';
    public $menu = [];
    public $forcePollModal = false;
    protected $sorting;
    protected $period;
    protected $limit;
    protected $category;


    protected $data = [
        'category' => 'search',
//        'limit' => 10,
        'tag' => '',
        'searchModel' => null,
        'searchModel' => null,
    ];

    /*
     * Main page - category HotPolls
     */
// sorting:(desc|asc)>/<period:\w+>/<perPage
    // За замовчуванням показуємо всі опитування, щоб на головній не було обмежень по даті.
    public function actionIndex($language = null, $sorting = 'desc', $period = 'all', $limit = 10) {
        $this->sorting = $sorting;
        $this->period = $period;
        $this->limit = $limit;
        $this->category = 'hot';

        $langCode = substr(Yii::$app->language, 0, 2);
        if ($langCode === 'uk') {
            $langCode = 'ua';
        }

        $request = Yii::$app->request;

        // Підстраховуємо кодування з'єднання для коректного читання емодзі з БД.
        $db = Yii::$app->db;
        if (mb_strtolower((string) $db->charset) !== 'utf8mb4') {
            $db->charset = 'utf8mb4';
            $db->createCommand('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci')->execute();
        }

        // Канонічне посилання завжди повторює поточний домен і шлях (з урахуванням пагінації).
        // Це дозволяє головному домену referendum.social працювати без редіректів на en.referendum.social.
        $canonicalUrl = $request->hostInfo . $request->url;
        Yii::$app->view->registerLinkTag([
            'rel' => 'canonical',
            'href' => $canonicalUrl,
        ]);

        // Беремо мета-дані для головної сторінки з налаштувань домену/піддомену.
        $seoRecord = MainPageSeoText::findForHost($request->hostName);
        $metaTitle = $seoRecord ? trim((string) $seoRecord->meta_title) : '';
        $metaDescription = $seoRecord ? trim((string) $seoRecord->meta_description) : '';
        $currentPage = (int) $request->get('page', 1);
        $currentPage = $currentPage > 0 ? $currentPage : 1;

        // Скрипти належать лише цьому домену та першій сторінці головної.
        if ($currentPage === 1 && $seoRecord
            && mb_strtolower($seoRecord->domain) === mb_strtolower($request->hostName)) {
            $this->view->params['pageCustomScripts'] = $seoRecord->getAttribute('scripts');
        }

        // Для /page/N дозволяємо окремі шаблони meta з підстановкою номера сторінки (@page).
        if ($currentPage > 1 && $seoRecord) {
            $paginatedMetaTitle = trim((string) $seoRecord->paginated_meta_title);
            $paginatedMetaDescription = trim((string) $seoRecord->paginated_meta_description);

            if ($paginatedMetaTitle !== '') {
                $metaTitle = strtr($paginatedMetaTitle, ['@page' => (string) $currentPage]);
            }
            if ($paginatedMetaDescription !== '') {
                $metaDescription = strtr($paginatedMetaDescription, ['@page' => (string) $currentPage]);
            }
        }
        // Готуємо h1 і SEO-текст, щоб показати заголовок угорі, а текст залишити внизу.
        $mainPageHeading = $seoRecord ? trim((string) $seoRecord->heading) : '';
        // Дозволяємо окремий H1 для /page/N та підставляємо номер сторінки через @page.
        if ($currentPage > 1 && $seoRecord) {
            $paginatedHeading = trim((string) $seoRecord->paginated_heading);
            if ($paginatedHeading !== '') {
                $mainPageHeading = strtr($paginatedHeading, ['@page' => (string) $currentPage]);
            }
        }
        $mainPageText = $seoRecord ? trim((string) $seoRecord->content) : '';

        // Якщо значення не задані в адмінці, використовуємо безпечні дефолти.
        if ($langCode === 'ua') {
            $defaultTitle = 'Останні опитування громадської думки про все | Referendum';
            $defaultDescription = 'Опитування та думки про все — беріть участь в опитуваннях і обговореннях: голосуйте, пишіть коментарі, пропонуйте варіанти відповідей або створюйте власні опитування. 📊 Долучайтеся! 🌟';
        } else {
            $defaultTitle = 'Latest public opinion polls about everything | Referendum';
            $defaultDescription = 'Polls and opinions about everything — join discussions, vote, comment, suggest answers, or create your own polls. 📊 Join us! 🌟';
        }

        $title = $metaTitle !== '' ? $metaTitle : $defaultTitle;
        $description = $metaDescription !== '' ? $metaDescription : $defaultDescription;
        Yii::$app->page->setTitle($title);
        Yii::$app->page->setDescription($description);
        $this->view->title = $title;
        // Передаємо дані для h1 та SEO-тексту в представлення головної сторінки.
        $this->view->params['mainPageHeading'] = $mainPageHeading;
        $this->view->params['mainPageText'] = $mainPageText;
        $this->view->params['isMainPageFirst'] = $currentPage <= 1;
        // Кореневий домен показує загальний знімок, а мовний піддомен — власний.
        $statistics = Yii::$app->statisticsCache->get('main-page-statistics') ?: [];
        $statisticsKey = empty($request->languageId) ? 'all' : (int) $request->languageId;
        $this->view->params['mainPageStatistics'] = $statistics[$statisticsKey] ?? [
            'users' => 0, 'polls' => 0, 'votes' => 0, 'comments' => 0, 'updatedAt' => null,
        ];

        return self::renderIndex($this->category);
    }

    /*
     * Main page - category HotPolls
     */
// sorting:(desc|asc)>/<period:\w+>/<perPage
    public function actionHotPolls($language = null, $sorting = 'desc', $period = '', $limit = 10) {
		
		
        $this->sorting = $sorting;
        $this->period = $period;
        $this->limit = $limit;
        //var_dump($language);die();
//        $this->pageTitle = Yii::t("main", "Online-statistic.com найкращі опитування за день");
//        $this->pageKeywords = Yii::t("main", "соцопрос, соцопросы, соцопитування");
//        $this->pageDescription = Yii::t("main", "Сайт зроблений як унікальна платформа для опитувань. Кожен може створити опитування на любу тему яку він забажає, та відповісти на опитування інших.");

        $this->category = 'hot';
        return self::renderIndex($this->category);
    }

    /*
     * Main page - category Own
     */

    public function actionMyPolls($language = null, $sorting = 'desc', $period = '', $limit = 10)
    {
        if (Yii::$app->request->isPost) {
            $createdPoll = $this->processCreatePoll();
            if ($createdPoll) {
                Yii::$app->session->setFlash('success', 'Poll saved successfully');
                // Після створення одразу показуємо користувачу його нове опитування.
                return $this->redirect(['/poll/poll/view', 'id' => $createdPoll->id]);
            } else {
                $this->forcePollModal = true;
            }
        }

//        $this->pageTitle = Yii::t("main", "Ваші опитування");
//        $this->pageKeywords = Yii::t("main", "слова моїх опитувань");
//        $this->pageDescription = Yii::t("main", "Сайт зроблений як унікальна платформа для опитувань. Кожен може створити опитування на любу тему яку він забажає, та відповісти на опитування інших.");
        Yii::$app->page->setTitle(Yii::t("main", "Ваші опитування"));
        Yii::$app->page->setKeywords(Yii::t("main", "слова моїх опитувань"));
        Yii::$app->page->setDescription(Yii::t("main", "Сайт зроблений як унікальна платформа для опитувань. Кожен може створити опитування на любу тему яку він забажає, та відповісти на опитування інших."));

        if(!Yii::$app->user->isGuest){
            $this->menu['MyPolls']['label'] .= Html::tag('span', User::getPollsCount(Yii::$app->user->id), ['class' => 'count_poll']);
        }
        $this->category = 'own';
        return self::renderIndex($this->category);
    }

    /*
     * Main page - category Actual
     */

    public function actionActualPolls() {
        Yii::$app->page->setTitle(Yii::t("main", "Актуальні для вас теми"));
        Yii::$app->page->setKeywords(Yii::t("main", "Опис"));
        Yii::$app->page->setDescription(Yii::t("main", "Актуальні для вас теми"));
//        $this->pageTitle = Yii::t("main", "Актуальні для вас теми");
//        $this->pageKeywords = Yii::t("main", "Опис");
//        $this->pageDescription = Yii::t("main", "Актуальні для вас теми");

        $this->category = 'actual';
        return self::renderIndex($this->category);
    }

    /*
     * Test:
     * Userprofile
     */
//    public function actionUserprofilex() {
//        die(__METHOD__);
//    }

    /*
     * User profile - category Actual
     */
    public function actionUserProfile($id) {
        if($user = User::findByPk($id)){
            $this->menu = [];
            // Не індексуємо профіль і будь-які його URL з пагінацією/параметрами,
            // але дозволяємо пошуковим роботам переходити за посиланнями зі сторінки.
            Yii::$app->page->setRobots('noindex, follow');

            // Формуємо правильні SEO-метадані для публічного профілю користувача.
            $langDomains = Yii::$app->params['langDomains'] ?? [];
            $langCode = substr(Yii::$app->language, 0, 2);
            if ($langCode === 'uk') {
                $langCode = 'ua';
            }
            $languageId = Language::getLanguageByName($langCode);
            $canonicalDomain = $langDomains[$languageId] ?? Yii::$app->request->hostName;
            $canonicalUrl = 'https://' . $canonicalDomain . '/';
            // Канонічну адресу тимчасово залишаємо на головній сторінці мовного піддомену,
            // щоб уникнути дублювання профілю з альтернативними ідентифікаторами.
            // Нормалізуємо адресу через yii\helpers\Url::to(), щоб уникнути проблем із
            // можливими додатковими параметрами у майбутніх змінах конфігурації URL.
            $absoluteCanonical = Url::to($canonicalUrl);
            Yii::$app->view->registerLinkTag([
                'rel' => 'canonical',
                'href' => $absoluteCanonical,
            ]);

            $profileTitle = sprintf('%s - Referendum', $user->getFullUserName());
            Yii::$app->page->setTitle($profileTitle);
            Yii::$app->page->setDescription('Polls and opinion about everything - take part in polls and discussion: vote, write comments, suggest vote options or create your own polls. 📊 Dive in! 🌟');
            $this->view->title = $profileTitle;

            return self::renderIndex('user', $user);
        } else {
            $this->redirect('/');
        }
    }

    /*
     * Render the main page
     */

    private function renderIndex($category = null, $user = null, $searchModel = null) {

        if(empty($this->limit)){
        //limit for page: 2,5,10
            if (!$this->limit = intval(Yii::$app->request->get('limit', false))) {
                $this->limit = Yii::$app->params['POLLS_LIMIT_MAIN_PAGE'];
            }
        }

        if(!empty($category)){
            $this->category = $category;
        }else{
            if(empty($this->category)){
                $this->category = 'hot';
            }
        }

        if(empty($this->sorting)){
            if (!$this->sorting = Html::encode(Yii::$app->request->get('sort', false))) {
                if ($this->data['category'] == 'own') {
                    $this->sorting = 'default';
                } else {
                    $this->sorting = 'desc';
                }
            }
        }

        $this->data['searchModel'] = new PollSearch();

        $params = [
            'requestQueryParams' => $this->request->queryParams,
            'limit' => $this->limit,
            'tag' => $tag ?? '',
            'sort' => $this->sorting,
            'category' => $this->category,
            'user' => !empty($user) ? $user : null,
            //$searchModel,
            'period' => $this->period,
            'language' => $this->request->languageId ?? '',
//            'limit' => $limit,
//            'tag' => $tag,
//            'sort' => $sort,
//            'category' => $category,
//            'user' => $user ? $user->id : 0,
//            //$searchModel,
//            'period' => $period,
//            'language' => $language
        ];
//        getPublishedPolls($limit, $tag, $sort, $category, $user ? $user->id : 0, $searchModel, $period, $language);

//        echo '<h2>'.__METHOD__.'</h2><pre>';
//        var_dump($params);
//        echo '</pre>';
//        die(__FILE__.'#'.__LINE__);
        $dataProvider = $this->data['searchModel']->publishedPolls($params);
//        $dataProvider = null;

        return $this->render('index2', [
                    'searchModel' => $this->data['searchModel'],
                    'dataProvider' => $dataProvider,
//                    'category' => $this->data['category'],
                    'params' => $params,
                    'forcePollModal' => $this->forcePollModal,
        ]);
    }

    /*
     * Render the main page in YiiOne
     */

    private function renderIndexYiiOne($category, $user = null, $searchModel = null) {

        //limit for page: 2,5,10
        if (!$limit = intval(Yii::$app->request->get('limit', false))) {
            $limit = Yii::$app->params['POLLS_LIMIT_MAIN_PAGE'];
        }

        //sort polls at page: asc,desc
        if (!$sort = Html::encode(Yii::$app->request->get('sort', false))) {
            if ($category == 'own') {
                $sort = 'default';
            } else {
                $sort = 'desc';
            }
        }

        //filter by poll`s tag
        $tag = Html::encode(Yii::$app->request->get('tag', false));

        //sort period
        if (!$period = Html::encode(Yii::$app->request->get('period', false))) {
//                $period = 'day';
//                $period = 'week';
            $period = 'month';
//                $period = 'year';
        }

//        $language = Yii::$app->request->get('language');
        $language = Yii::$app->language;

        //main page polls and pagination
        $items = Poll::getPublishedPolls($limit, $tag, $sort, $category, $user ? $user->id : 0, $searchModel, $period, $language);

        if (count($items["polls"]) == 0 && !Yii::$app->request->getQuery('click', false)) {
            $period = 'week';
            $items = Poll::getPublishedPolls($limit, $tag, $sort, $category, $user ? $user->id : 0, $searchModel, $period);
        }

        if ($items && $category == 'own') {
            foreach ($items['polls'] as $item) {
                $item->checkEditable();
            }
        }

        $pollModel = new Poll;
        $pollModel->unsetAttributes();

        $this->render('index', array(
            'polls' => $items['polls'],
            'pages' => $items['pages'],
//            'totalItems' => $items['pages']->itemCount,
            'totalItems' => $items['pollsCount'],
            'sort' => $sort,
            'limit' => $limit,
            'category' => $category,
            'tag' => $tag,
            'pollModel' => $pollModel,
            'user' => $user,
            'search' => $searchModel,
            'period' => $period,
            'language' => $language,
            'pollsCount' => $items['pollsCount'],
        ));
        return $this->render('index');
    }

    /*
//    public function actionHot()
//    {
//        return $this->render('hot');
//    }

    public function actionHotPolls()
    {
        return $this->render('hot-polls');
    }

    public function actionActualPolls()
    {
        return $this->render('actual-polls');
    }

    public function actionMyPolls()
    {
        return $this->render('my-polls');
    }

/* */
    public function actionSearch()
    {
        return $this->render('search');
    }

    protected function processCreatePoll()
    {
        $postData = Yii::$app->request->post('Poll');
        if (!is_array($postData) || Yii::$app->user->isGuest) {
            return null;
        }
        $poll = new Poll();
        $poll->setPollAttributes($postData);
        $options = $postData['options'] ?? [];
        if (($postData['multiple_choice'] ?? '0') === '1') {
            $limit = $postData['choice_limit'] ?? '';
            if (!is_array($options) || !$poll->hasAttribute('multiple_choice')) {
                throw new \yii\web\BadRequestHttpException();
            }
            $options = array_filter(array_map(static function ($title) {
                return is_string($title) ? trim($title) : '';
            }, $options), 'strlen');
            $options = array_values(array_unique($options));
            if (count($options) < 2 || ($limit !== '' && filter_var($limit, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 2, 'max_range' => count($options)]]) === false)) {
                Yii::$app->session->setFlash('error', Yii::t('poll', 'Додайте щонайменше дві різні відповіді. Ліміт не може перевищувати кількість відповідей.'));
                return null;
            }
            $poll->multiple_choice = 1;
            $poll->choice_limit = $limit === '' ? null : (int) $limit;
            $poll->result_type = 1;
        }

        try {
            return Poll::getDb()->transaction(static function () use ($poll, $options, $postData) {
                if (!$poll->save()) {
                    return null;
                }
                $poll->createNewPollOptions($options);
                if (!empty($postData['tags'])) {
                    $poll->createNewPollTags($postData['tags']);
                }
                return $poll;
            });
        } catch (\yii\base\InvalidArgumentException $e) {
            Yii::$app->session->setFlash('error', Html::encode($e->getMessage()));
            return null;
        }
    }
}
