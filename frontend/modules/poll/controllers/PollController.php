<?php

namespace frontend\modules\poll\controllers;

use Yii;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\web\Response;
use yii\helpers\Html;

use common\models\Poll;
use common\models\PollVote;
use common\models\MultipleChoiceVote;
use common\helpers\VoteChange;
use common\models\PollOption;
use common\models\PollComment;
use common\models\OptionGuestVote;
use common\models\User;
use common\models\Country;
use common\helpers\StringHelper;
use common\helpers\VoteLocations;

class PollController extends \yii\web\Controller
{
    const GUEST_SAMPLE_SESSION_PREFIX = VoteChange::SAMPLE_PREFIX;

    /**
     * @return array action filters
     */
    public function filters()
    {
        return array(
            'accessControl', // perform access control for CRUD operations
        );
    }

    /**
     * Specifies the access control rules.
     * This method is used by the 'accessControl' filter.
     * @return array access control rules
     */
    public function accessRules()
    {
        return array(
            array('allow',
                'actions'=>array('changeCommentRating','upAnswerRating','changePollRating','view','getChartData','getRegions','getCities', 'vote', 'vote-multiple', 'choice-test','change-vote','guest-sample','captcha','addComment'),
                'users'=>array('*'),
            ),
            array('allow',
                'actions'=>array('addAnswer','createPoll','editPoll'),
                'users'=>array('@'),
            ),
            array('deny',
                'users'=>array('*'),
            ),
        );
    }
/*
    public function actionChangeCommentRating()
    {
        return $this->render('change-comment-rating');
    }

    public function actionChangePollRating()
    {
        return $this->render('change-poll-rating');
    }

    public function actionGetChartData()
    {
        return $this->render('get-chart-data');
    }

    public function actionUpAnswerRating()
    {
        return $this->render('up-answer-rating');
    }
/* */
    /*
     * Action view poll
     */
    public function actionView($language = null){
        if (!$this->checkRedirect()) {
            $id = intval(Yii::$app->request->get('id',0));
//            return $this->render('view');
            return $this->renderView($id);
        }
    }


    /*
    * Render poll`s view
    */
    private function renderView($id,$comment=null,$answer=null){
//        $poll = Poll::model()->findByPk($id,'status<>'.Poll::POLL_STATUS_UNPUBLISHED);
        $poll = Poll::find()->with('tags')->where(['id' => $id])->published()->one();
        if(empty($poll)){
            throw new NotFoundHttpException(Yii::t('poll', 'Сторінку не знайдено'));
//            throw new CHttpException(404, Yii::t('poll', 'Сторінку не знайдено'));
        }

        if (Yii::$app->request->post('result')) {
            $poll->showResultOnMainPage = true;
        }

        $langDomains = Yii::$app->params['langDomains'] ?? [];
        $canonicalDomain = $langDomains[$poll->poll_language_id] ?? 'en.referendum.social';
        $canonicalUrl = 'https://' . $canonicalDomain . '/poll/' . $poll->id;
        $pendingGuestVote = $this->getPendingGuestVote($poll->id);
        $guestSamplePending = $pendingGuestVote !== null;
        // Keep the optional step on the voting host: session cookies may be host-only.
        if (!$guestSamplePending && Yii::$app->request->hostName !== $canonicalDomain) {
            return $this->redirect($canonicalUrl, 301);
        }
        Yii::$app->view->registerLinkTag([
            'rel' => 'canonical',
            'href' => $canonicalUrl,
        ]);
                $tags = [];
                foreach ($poll->tags as $pollTag){
                        $tags[] = $pollTag->name;
                }

                // Отримуємо статичні мета-налаштування для сторінки опитування.
                $staticMeta = $poll->getStaticMeta();
                $defaultTitle = $poll->title . ' ' . Yii::t('main', 'опрос');
                $pageTitle = $staticMeta['title'] ?? $defaultTitle;
                Yii::$app->page->setTitle($pageTitle);

//		$this->pageKeywords = implode(',', $tags);
                Yii::$app->page->setKeywords(implode(',', $tags));

		//$this->pageDescription = $poll->describe;

                $locale = Yii::$app->urlManager->getCurrentLocale();

                $suffix = empty( Yii::$app->params['descriptionSuffix'][$locale] ) ? (' #' . Yii::t('main', 'опрос')) : Yii::$app->params['descriptionSuffix'][$locale];
                $prefix = empty( Yii::$app->params['descriptionPrefix'][$locale] ) ? '' : Yii::$app->params['descriptionPrefix'][$locale];
                $suffixLimit = !empty(Yii::$app->params['descriptionMaxLenth']) ? Yii::$app->params['descriptionMaxLenth'] : 156;
		$pageDescription = $prefix . $poll->title . $suffix;
                if (!empty($staticMeta['description'])) {
                    // Статичний опис має пріоритет над автоматичним.
                    Yii::$app->page->setDescription($staticMeta['description']);
                } elseif(mb_strlen($pageDescription) > $suffixLimit){
//                    $this->pageDescription = mb_substr($pageDescription, 0 , ($suffixLimit-3)).'...';
                    Yii::$app->page->setDescription(mb_substr($pageDescription, 0 , ($suffixLimit-3)).'...');
                }else{
//                    $this->pageDescription = $pageDescription;
                    Yii::$app->page->setDescription($pageDescription);
                }

        $error = null;
        if(!$comment){
            $comment = new PollComment;
            $comment->poll_id = $id;
            $reply = intval(Yii::$app->request->get('reply'));

            if($reply && PollComment::find()->where(['id' => $reply])->exists()){
                $comment->parent_id = $reply;
            }
        } else {
            $summary = Html::errorSummary($comment);
            $error = $summary ? json_encode($summary) : null;
        }

        if(!$answer){
            $answer = new PollOption;
            $answer->poll_id = $id;
        } else {
            $summary = Html::errorSummary($answer);
            $error = $summary ? json_encode($summary) : null;
        }

        // Підбираємо схожі опитування за найбільшою кількістю спільних тегів.
        $relatedPolls = [];
        $tagIds = array_filter(array_map(static function ($tag) {
            return (int) $tag->id;
        }, $poll->tags));

        if (!empty($tagIds)) {
            // Не змішуємо пов'язані опитування між піддоменами:
            // беремо лише ті, що належать тій самій мові та країні, що й поточне опитування.
            $relatedPolls = Poll::find()
                ->alias('p')
                ->with(['tags', 'language'])
                ->select([
                    'p.*',
                    // Рахуємо, скільки тегів у кандидата збігається з поточним опитуванням.
                    'related_matches' => 'COUNT(DISTINCT pt.tag_id)',
                ])
                ->innerJoin('{{%poll_tag}} pt', 'pt.poll_id = p.id')
                ->where(['pt.tag_id' => $tagIds])
                ->andWhere(['<>', 'p.id', $poll->id])
                ->andWhere([
                    'p.poll_language_id' => (int) $poll->poll_language_id,
                    'p.poll_country_id' => (int) $poll->poll_country_id,
                ])
                ->published()
                ->groupBy('p.id')
                ->orderBy([
                    // Найбільше співпадінь — вище в списку.
                    'related_matches' => SORT_DESC,
                    // Далі показуємо новіші опитування.
                    'p.date_add' => SORT_DESC,
                ])
                ->limit(3)
                ->all();
        }

//		var_dump($poll->describe);
        $report = [];
        $locked = false;
        $showResults = false;
        $owned = !$guestSamplePending ? VoteChange::ownedVote($poll) : null;
        $eligible = Yii::$app->user->isGuest || $poll->isActual();
        if ($poll->getAttribute('multiple_choice') && !$guestSamplePending) {
            $voted = $owned !== null || MultipleChoiceVote::hasVoted($poll);
            $showResults = $voted || !$eligible;
            $locked = $poll->choiceResultsLocked($voted);
            if (!$locked && ($showResults || Yii::$app->request->get('results') === '1')) {
                $report = $this->choiceResults($poll, ['view', 'id' => $poll->id, 'results' => 1]);
            }
        }
        return $this->render('view', [
            'poll'=>$poll,
            'choiceReport' => $report,
            'choiceLocked' => $locked,
            'sampleVoteId' => $pendingGuestVote && $poll->getAttribute('multiple_choice') ? $pendingGuestVote->id : null,
            'choiceShowResults' => $showResults,
            'changeableVote' => $eligible ? $owned : null,
            'guestSamplePending' => $guestSamplePending,
            'guestSampleStep' => $this->getGuestSampleStep($poll->id),
            'guestSampleTotalSteps' => $pendingGuestVote ? $pendingGuestVote->sampleStepCount : 2,
            'commentModel'=>$comment,
            'answerModel'=>$answer,
            'relatedPolls' => $relatedPolls,
            // Передаємо кастомний H1, якщо його налаштовано в адмінці.
            'pageHeading' => $staticMeta['heading'] ?? null,
            'error'=>$error,
        ]);
    }

    /*
     * Save poll`s comment
     */
    public function actionAddComment()
    {
        $postData = Yii::$app->request->post('Profile');
        $comment = new PollComment;
        if(!empty($postData['comment'])) {
            $comment->setCommentAttributes($postData['comment']);
        }

        // Валідація моделі перевіряє базові правила (обов'язкові поля, формат тощо).
        if (!$comment->validate()) {
            return $this->renderView($comment->poll_id, $comment);
        }

        // Зберігаємо без повторної валідації, бо validate() виконали вище.
        // Дозволяємо кілька гостьових коментарів з одного IP у межах одного опитування.
        if (!$comment->save(false)) {
            return $this->renderView($comment->poll_id, $comment);
        }

        if ($comment->parent_id) {
            $tmp = $comment;
            do {
                $tmp = $tmp->parent;
                $tmp->has_new = 1;
                $tmp->save();
            } while ($tmp->parent_id);
        }

        $this->redirect(array('view', 'id' => $comment->poll_id));
    }

    /*
     * Save poll`s variant of answer
     */
    public function actionAddAnswer()
    {
        $postData = Yii::$app->request->post('Profile');

        $answer = new PollOption();
        $answer->setUnpublishedOptionAttributes($postData['answer']);

        if (!$answer->save()) {
//            echo '<h2>Error~</h2><pre>';
//            var_dump($answer->getErrors());
//            echo '</pre>';
//            die(__METHOD__);
            return $this->renderView($answer->poll_id, null, $answer);
        }

        $this->redirect(array('view', 'id' => $answer->poll_id));
    }

    /*
     * Change poll`s comment rating
     */
    public function actionChangeCommentRating()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isAjax || Yii::$app->user->isGuest) {
            throw new BadRequestHttpException(Yii::t('poll', 'Голосувати можуть лише авторизовані користувачі.'));
        }

        $id = (int) Yii::$app->request->post('id');
        $rating = (int) Yii::$app->request->post('rating');
        if ($id <= 0 || !in_array($rating, [-1, 1], true)) {
            throw new BadRequestHttpException(Yii::t('poll', 'Некоректні дані голосу.'));
        }

        $comment = PollComment::findOne($id);
        if ($comment === null) {
            throw new NotFoundHttpException(Yii::t('poll', 'Коментар не знайдено.'));
        }

        // Модель і унікальний індекс гарантують лише один голос навіть за паралельних запитів.
        $newRating = $comment->changeRating($rating, (int) Yii::$app->user->id);

        return [
            'success' => true,
            'rating' => $newRating,
        ];
    }


    /*
     * Change poll rating
     */
    public function actionChangePollRating(){
        if (Yii::$app->request->isAjax && !Yii::$app->user->isGuest) {
            $id = intval(Yii::$app->request->post('id'));
            $rating = intval(Yii::$app->request->post('rating'));
            $poll = Poll::find()->where(['id' => $id])->one();
            if($poll && $rating && !User::isVotedForPoll($id)){
                $newRating = $poll->changeRating($rating);
                echo json_encode($newRating);
            }
        }
    }

    public function actionChoiceTest($token)
    {
        $headers = Yii::$app->response->headers;
        $headers->set('Cache-Control', 'private, no-store');
        $headers->set('Referrer-Policy', 'no-referrer');
        $headers->set('X-Robots-Tag', 'noindex, nofollow');
        $id = is_string($token) ? Yii::$app->choiceTestCache->get(hash('sha256', $token)) : false;
        $poll = $id ? Poll::findOne(['id' => $id, 'status' => Poll::POLL_STATUS_UNPUBLISHED]) : null;
        if (!$poll || !$poll->getAttribute('multiple_choice')) {
            throw new NotFoundHttpException();
        }

        Yii::$app->language = $poll->language->locale ?? Yii::$app->language;
        $request = Yii::$app->request;
        $owned = VoteChange::ownedVote($poll);
        $voted = $owned !== null || MultipleChoiceVote::hasVoted($poll);
        $pending = $owned && $owned->is_guest ? $this->getPendingGuestVote($id) : null;
        if ($request->isPost) {
            if ($request->post('confirm') !== null) {
                $this->resetVote($poll, $owned);
            } elseif ($request->post('step') !== null) {
                if ($pending && $request->post('vote_id') === (string) $pending->id) {
                    $this->saveGuestSample($pending);
                }
            } elseif (!$voted && !MultipleChoiceVote::cast($poll, $request->post('options'))
                && !MultipleChoiceVote::hasVoted($poll)) {
                throw new BadRequestHttpException(Yii::t('poll', 'Перевірте вибрані відповіді та спробуйте ще раз.'));
            }
            return $this->redirect(['choice-test', 'token' => $token], 303);
        }
        $report = $voted && !$pending ? $this->choiceResults($poll, ['choice-test', 'token' => $token]) : [];
        return $this->renderPartial('choice-preview', [
            'poll' => $poll,
            'test' => true,
            'pending' => $pending,
            'step' => $pending ? $this->getGuestSampleStep($id) : null,
            'changeableVote' => $owned,
            'report' => $report,
        ]);
    }

    private function choiceResults(Poll $poll, array $route): array
    {
        $request = Yii::$app->request;
        $selected = [];
        $country = Yii::$app->params['domainCountryCodes'][$request->hostName] ?? null;
        $regions = [];
        foreach ($poll->getVoteRegions($country) as $row) {
            $regions[$row['id']] = $country ? $row['name'] : $row['name'] . ', ' . $row['country_name'];
        }
        $filters = [
            'sex' => [Yii::t('poll', 'За статтю'), [
                User::SEX_MAN => Yii::t('poll', 'Чоловіки'), User::SEX_WOMAN => Yii::t('poll', 'Жінки'),
            ]],
            'age' => [Yii::t('poll', 'Вік'), User::getUserAgeIntervalList()],
            'region' => [Yii::t('poll', 'Регіон'), $regions],
            'registration' => [Yii::t('poll', 'Реєстрація'), [
                1 => Yii::t('poll', 'Зареєстровані'), 2 => Yii::t('poll', 'Незареєстровані'),
            ]],
        ];
        foreach ($filters as $name => [$label, $items]) {
            $value = $request->get($name, '0');
            $selected[$name] = is_scalar($value) && isset($items[$value]) ? (int) $value : 0;
        }
        $results = MultipleChoiceVote::results($poll, $selected['sex'], $selected['age'], 0,
            $selected['registration'], $selected['region']);
        return compact('poll', 'results', 'filters', 'selected', 'route');
    }

    public function actionVoteMultiple($id)
    {
        $request = Yii::$app->request;
        if (!$request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException();
        }
        $poll = Poll::find()->where(['id' => (int) $id])->published()->one();
        if (!$poll || !$poll->getAttribute('multiple_choice')) {
            throw new NotFoundHttpException();
        }
        if (!Yii::$app->user->isGuest && !$poll->isActual()) {
            throw new \yii\web\ForbiddenHttpException();
        }
        if (!MultipleChoiceVote::hasVoted($poll) && !MultipleChoiceVote::cast($poll, $request->post('options'))
            && !MultipleChoiceVote::hasVoted($poll)) {
            Yii::$app->session->setFlash('choiceError', Yii::t('poll', 'Перевірте вибрані відповіді та спробуйте ще раз.'));
        }
        return $this->redirect(['view', 'id' => $poll->id, '#' => 'poll-options'], 303);
    }

    public function actionVote()
    {
        $request = Yii::$app->request;
        // Використовуємо POST, щоб не передавати ідентифікатор опції в URL.
        $id = (int) $request->post('option');
        if(!$id){
            // Залишаємо читання GET лише для зворотної сумісності зі старими посиланнями.
            $id = (int) $request->get('option');
        }

//        echo '<h1>'.__METHOD__.'</h1>';
//        echo "<h2>{$id}</h2>";
//        die(__FILE__);

        if (!$id) throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.').'#dev01');

        $option = PollOption::findOne(['id' => $id]);

        if (!$option || !$option->poll || $option->poll->getAttribute('multiple_choice')) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.').'#dev02');
        }

        if(!$request->isPost){
            // Якщо прийшов GET-запит зі старого посилання, просто повертаємо користувача до опитування.
            return $this->redirect(['view','id'=>$option->poll_id]);
        }

/* / #TASK:3.1 Gues can vote old code
        if($option->poll->id == Poll::HOLDER_PAGE_POLL_ID || !Yii::$app->user->isGuest){
            if(!$option->poll->isVoted() && $option->poll->isActual()){
                if(!$option->vote()){
                    $error = Html::errorSummary($option);
                }
            }
         }
/* */
        if(Yii::$app->user->isGuest){
            // Для гостей ключ ідентифікації обов'язковий і формується лише з IP.
            if (OptionGuestVote::resolveGuestVoteKey() === null) {
                Yii::$app->session->setFlash('error', Yii::t('poll', 'Не вдалося ідентифікувати ваш голос. Спробуйте оновити сторінку.'));
                return $this->redirect(['view', 'id' => $option->poll_id]);
            }

            if(!$option->poll->isVotedByGuest()){
                if(!$option->vote()){
                    $error = Html::errorSummary($option);
                }
                if ($option->createdGuestVoteId !== null) {
                    VoteChange::startGuestSample((int) $option->poll_id, $option->createdGuestVoteId);
                }
            }
            if ($request->isAjax) {
                $pendingGuestVote = $this->getPendingGuestVote($option->poll_id);
                return $this->asJson([
                    'html' => $pendingGuestVote !== null
                        ? $this->renderPartial('guest-sample', [
                            'poll' => $option->poll,
                            'step' => $this->getGuestSampleStep($option->poll_id),
                            'totalSteps' => $pendingGuestVote->sampleStepCount,
                        ])
                        : null,
                ]);
            }
        }else{
            if (YII_ENV == 'dev') {
                echo '<h1>$option->poll->isVoted():</h1>';
                var_dump($option->poll->isVoted());
                echo '<hr>';
                echo '<h2>$option->poll:</h2>';
                echo '<pre>';
                var_dump($option->poll);
                echo '</pre>';
            }
            if(!$option->poll->isVoted() && $option->poll->isActual()){
                if(!$option->vote()){
                    $error = Html::errorSummary($option);
                }
            }
        }
//        if (YII_ENV == 'dev') {
//            die(__METHOD__);
//        }
        $this->redirect(['view','id'=>$option->poll_id]);
//        return $this->render('vote');
    }
    /** Після явного підтвердження видаляє голос разом із даними гостьової вибірки. */
    public function actionChangeVote($id)
    {
        $request = Yii::$app->request;
        if (!$request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException();
        }
        $poll = Poll::find()->where(['id' => (int) $id])->published()->one();
        if (!$poll) {
            throw new NotFoundHttpException();
        }
        $vote = VoteChange::ownedVote($poll);
        if (!Yii::$app->user->isGuest && !$poll->isActual()) {
            throw new \yii\web\ForbiddenHttpException(Yii::t('poll', 'Не вдалося підтвердити, що це ваш голос.'));
        }
        $this->resetVote($poll, $vote);
        Yii::$app->session->setFlash('voteChangeMessage', Yii::t('poll', 'Попередній голос видалено. Проголосуйте ще раз.'));
        return $this->redirect(['view', 'id' => $poll->id, '#' => 'poll-options']);
    }

    private function resetVote(Poll $poll, ?PollVote $vote): void
    {
        if (!$vote) {
            throw new \yii\web\ForbiddenHttpException(Yii::t('poll', 'Не вдалося підтвердити, що це ваш голос.'));
        }
        $request = Yii::$app->request;
        $expected = $request->post('vote_id');
        if ($request->post('confirm') !== '1' || !is_scalar($expected)
            || !ctype_digit((string) $expected) || (int) $expected !== (int) $vote->id) {
            throw new BadRequestHttpException(Yii::t('poll', 'Голос уже змінено. Оновіть сторінку та перевірте відповідь.'));
        }
        $condition = ['poll_id' => (int) $poll->id, 'is_guest' => (int) $vote->is_guest];
        if ($vote->is_guest || $poll->getAttribute('multiple_choice')) {
            $condition['id'] = (int) $vote->id;
        } else {
            $condition['user_id'] = Yii::$app->user->id;
            // Забираємо також історичні дублікати цього акаунта, але не майбутній новий голос.
            $condition['id'] = PollVote::find()->select('id')->where($condition)->column();
            if (!in_array((int) $expected, array_map('intval', $condition['id']), true)) {
                return;
            }
        }
        // Зовнішній ключ ON DELETE CASCADE видаляє всі додаткові відповіді цього голосу.
        PollVote::deleteAll($condition);
        if (Yii::$app->user->isGuest) {
            VoteChange::forgetGuestVote((int) $poll->id);
            $sessionKey = self::GUEST_SAMPLE_SESSION_PREFIX . $poll->id;
            Yii::$app->session->remove($sessionKey);
            Yii::$app->session->remove($sessionKey . ':step');
            Yii::$app->session->remove('guest-vote-sample:' . $poll->id);
            Yii::$app->session->remove('guest-vote-sample:' . $poll->id . ':step');
            Yii::$app->session->removeFlash('guestSampleError');
        }
    }

    /** Complete the optional sample without creating or changing the selected vote. */
    public function actionGuestSample($id)
    {
        $request = Yii::$app->request;
        $vote = $this->getPendingGuestVote((int) $id);
        $poll = $vote ? Poll::find()->where(['id' => (int) $id])->published()->one() : null;
        if ($request->isPost && $poll && (!$poll->getAttribute('multiple_choice')
            || $request->post('vote_id') === (string) $vote->id)) {
            $this->saveGuestSample($vote);
        }
        return $this->redirect(['view', 'id' => (int) $id, '#' => 'poll-options']);
    }

    private function saveGuestSample(OptionGuestVote $vote): void
    {
        $request = Yii::$app->request;
        $id = (int) $vote->poll_id;
        VoteChange::rememberGuestVote((int) $id, (int) $vote->id);
        $sessionKey = self::GUEST_SAMPLE_SESSION_PREFIX . (int) $id;
        // Skipping ends the entire optional sample, even from a previous step.
        if ($request->post('skip') === '1') {
            Yii::$app->session->remove($sessionKey);
            Yii::$app->session->remove($sessionKey . ':step');
            Yii::$app->session->removeFlash('guestSampleError');
            return;
        }

        $step = $this->getGuestSampleStep($id);
        // Ignore stale submissions from a previous step (including browser Back).
        if ($request->post('step') !== (string) $step) {
            return;
        }
        $attributes = [1 => 'sex_at_birth', 2 => 'age_interval', 3 => 'state_code'];
        if (!isset($attributes[$step]) || $step > $vote->sampleStepCount) {
            return;
        }
        $attribute = $attributes[$step];
        $value = $request->post($attribute);
        $countryCode = VoteLocations::countryForHost($request->hostName);
        $choices = [
            1 => [User::SEX_MAN, User::SEX_WOMAN],
            2 => array_keys(User::getUserAgeIntervalList()),
            3 => array_keys(VoteLocations::regions($countryCode)),
        ];
        $allowed = $choices[$step];
        if (!in_array($value, array_map('strval', $allowed), true)) {
            $messages = [
                1 => 'Оберіть стать при народженні або пропустіть цей крок.',
                2 => 'Оберіть вікову групу або пропустіть цей крок.',
                3 => $countryCode === 'UA' ? 'Оберіть область або місто чи пропустіть цей крок.' : ($countryCode === 'NZ' ? 'Оберіть регіон або пропустіть цей крок.' : 'Оберіть штат або пропустіть цей крок.'),
            ];
            Yii::$app->session->setFlash('guestSampleError', Yii::t('poll', $messages[$step]));
            return;
        }
        // Update only this session's vote, tied to its original IP.
        $updates = [$attribute => (int) $value];
        if ($step === 3) {
            $region = \common\models\CountryRegion::find()->alias('r')
                ->innerJoin(['c' => Country::tableName()], 'c.id = r.country_id')
                ->where(['c.iso_code' => $countryCode, 'r.code' => $value])->one();
            if ($region === null) {
                throw new \yii\web\ServerErrorHttpException('Region dictionary is not configured for ' . $countryCode . '.');
            }
            $updates = ['state_code' => $value, 'country_code' => $countryCode,
                'country_id' => $region->country_id, 'region_id' => $region->id];
        }
        OptionGuestVote::updateAll($updates, [
            'id' => $vote->id,
            'poll_id' => (int) $id,
            'guest_ip_key' => OptionGuestVote::resolveGuestVoteKey(),
            $attribute => null,
        ]);

        Yii::$app->session->removeFlash('guestSampleError');
        if ($step < $vote->sampleStepCount) {
            Yii::$app->session->set($sessionKey . ':step', $step + 1);
        } else {
            Yii::$app->session->remove($sessionKey);
            Yii::$app->session->remove($sessionKey . ':step');
        }
    }

    private function getGuestSampleStep($pollId)
    {
        return (int) Yii::$app->session->get(self::GUEST_SAMPLE_SESSION_PREFIX . (int) $pollId . ':step', 1);
    }

    private function getPendingGuestVote($pollId)
    {
        if (!Yii::$app->user->isGuest) {
            return null;
        }
        $sessionKey = self::GUEST_SAMPLE_SESSION_PREFIX . (int) $pollId;
        $voteId = Yii::$app->session->get($sessionKey);
        $legacyKey = 'guest-vote-sample:' . (int) $pollId;
        if (!$voteId && Yii::$app->session->has($legacyKey)) {
            $mapped = OptionGuestVote::find()->where([
                'legacy_guest_id' => Yii::$app->session->get($legacyKey),
                'poll_id' => (int) $pollId,
                'guest_ip_key' => OptionGuestVote::resolveGuestVoteKey(),
            ])->one();
            if ($mapped !== null) {
                $voteId = $mapped->id;
                Yii::$app->session->set($sessionKey, $voteId);
                Yii::$app->session->set($sessionKey . ':step', Yii::$app->session->get($legacyKey . ':step', 1));
            }
            Yii::$app->session->remove($legacyKey);
            Yii::$app->session->remove($legacyKey . ':step');
        }
        if (!$voteId) {
            return null;
        }
        $ipKey = OptionGuestVote::resolveGuestVoteKey();
        $vote = $ipKey === null ? null : OptionGuestVote::findOne([
            'id' => $voteId,
            'poll_id' => (int) $pollId,
            'guest_ip_key' => $ipKey,
        ]);
        // Discard a pending location step carried over from another host.
        if ($vote === null || $this->getGuestSampleStep($pollId) > $vote->sampleStepCount) {
            Yii::$app->session->remove($sessionKey);
            Yii::$app->session->remove($sessionKey . ':step');
            return null;
        }
        return $vote;
    }

    /*
     * Create new poll
     */
    public function actionCreatePoll(){
        $postData = Yii::$app->request->post();
        if($postData){
            $poll = new Poll;
            $poll->load($postData);
            

            if(isset($postData['Poll']['options'])){
                $options = $postData['Poll']['options'];
            }else{
                $options = [];
            }

            if($poll->save()){
                $poll->createNewPollOptions($options);
                if(isset($postData['Poll']['tags'])){
                    $poll->createNewPollTags($postData['Poll']['tags']);
                }
            }
        }
        $this->redirect('poll/site/my-polls');
//        $this->redirect(array('/site/myPolls'));

        /*
        $postData = Yii::$app->request->post('Poll');
        if($postData){
            $poll = new Poll;
            $poll->setPollAttributes($postData);
            $options = array();

            if(isset($postData['options'])){
                $options = $postData['options'];
            }

            if($poll->validate() && $poll->save()){
                $poll->createNewPollOptions($options);
                $poll->createNewPollTags($postData['tags']);
            }
        }

        $this->redirect(array('/site/myPolls'));
        /* */
    }

    /*
     * Return filtered data for chart building
     */
    public function actionGetChartData(){
        if (Yii::$app->request->isAjax){
            $id = intval(Yii::$app->request->post('id'));
            if($id){
                $poll = Poll::find()->where(['id' => $id])->singleChoice()->one();
                if($poll){
                    $gender = intval(Yii::$app->request->post('gender'));
                    $ageInterval = intval(Yii::$app->request->post('age'));
                    $country = intval(Yii::$app->request->post('country'));
                    $region = intval(Yii::$app->request->post('region'));
                    $registration = intval(Yii::$app->request->post('registration'));
                    $chartData = $poll->getChartData($gender,$ageInterval,$country,$registration,$region);
                    $result['bar'] = StringHelper::formatForBarAjax($chartData);
                    $result['pie'] = StringHelper::formatForPieAjax($chartData);
                    // Лінійний графік використовує ті самі фільтри, але повертає історію часток за датами.
                    $result['line'] = $poll->getLineChartData($gender,$ageInterval,$country,$registration,$region);

                    echo json_encode($result);
                }
            }
        }
    }

    /*
     * Return region list for country
     */
    public static function actionGetRegions(){
        if (Yii::$app->request->isAjax){
            $id = intval(Yii::$app->request->post('country'));
            $regions = Country::getRegions($id);

            echo json_encode($regions);
        }
    }

    /*
     * Return city list for region
     */
    public static function actionGetCities(){
        if (Yii::$app->request->isAjax){
            $country = intval(Yii::$app->request->post('country'));
            $region = intval(Yii::$app->request->post('region'));
            $cities = Country::getCities($country,$region);

            echo json_encode($cities);
        }
    }

    public function actionEditPoll(){
        $postData = Yii::$app->request->get('Poll');
        if($postData){
            if(isset($postData['id'])){
                $id = intval($postData['id']);
                if($poll = Poll::find()->where(['id' => $id])->singleChoice()->one()){
                    if($poll->user_id == Yii::$app->user->identity->id && $poll->isEditable()){
                        $poll->setPollAttributes($postData);
                        if(isset($postData['options'])){
                            if($poll->save()){
                                $poll->editPollOptions($postData['options']);
                                $poll->editPollTags($postData['tags']);
                            }
                        }
                    }
                }
            }
        }

        $this->redirect(array('/site/myPolls'));
    }

    /*
    * Captcha
    */
    public function actions(){
        return array(
            'captcha'=>array(
                'class'=>'CCaptchaAction',
                'height'=>80,
                'width'=>160,
                'offset' => 5,
            ),
        );
    }

    protected function checkRedirect() {
        $uri = Yii::$app->request->pathInfo;
        $segements = explode('/', Yii::$app->request->pathInfo);
        if ($segements[0] == 'poll') {
            if (isset($segements[1]) && $segements[1] == 'view') {
                if (isset($segements[2])) {
                    $pollId = $segements[2];
                    if ($poll = Poll::model()->findByPk($pollId)) {
                        $newUri = "/poll/{$pollId}";
                        $this->redirect($newUri);
                    }
                }
            }
        }
        return false;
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
}
