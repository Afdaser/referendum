<?php

namespace common\models\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\data\ArrayDataProvider;
use common\models\Poll;
use common\models\PollVoteCount;

/**
 * PollSearch represents the model behind the search form of `common\models\Poll`.
 */
class PollSearch extends Poll
{
    public $fx = [];
    public $voteCount;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'user_id', 'rating', 'status', 'views', 'result_type', 'poll_language_id', 'show_for_all_languages', 'poll_sex', 'poll_country_id', 'poll_region_id', 'poll_city_id', 'poll_min_age', 'poll_max_age', 'votes_count_close', 'show_on_slider', 'created_by', 'updated_by', 'created_at', 'updated_at'], 'integer'],
            [['title', 'describe', 'date_add', 'date_update'], 'safe'],
            [['voteCount'], 'integer'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with query for getPublishedPolls() analog
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function publishedPolls($params)
    {
        if(empty($params['limit'])){
            $params['limit'] = Yii::$app->params['POLLS_LIMIT_MAIN_PAGE'];
        }
        if (empty($params['sort'])) {
            $sortOrder = [
                'rating' => SORT_DESC,
            ];
        } else {
            if ($params['sort'] == 'desc') {
                $sortOrder = [
                    'rating' => SORT_DESC,
                ];
            } elseif ($params['sort'] == 'asc') {
                $sortOrder = [
                    'rating' => SORT_ASC,
                ];
            }
        }
        if (!empty($params['category']) && $params['category'] === 'hot' && ($params['period'] ?? null) === 'all') {
            // Для головної з періодом "весь час" показуємо новіші опитування першими.
            $sortOrder = [
                'date_add' => SORT_DESC,
            ];
        }

        $query = Poll::find()->andWhere(['<>', 'poll.status', Poll::POLL_STATUS_UNPUBLISHED]);
        // Для "Мої опитування" і "Актуальні для вас теми" контент доступний
        // лише авторизованим користувачам: гостям примусово повертаємо порожній набір.
        $isRestrictedGuestCategory = Yii::$app->user->isGuest
            && !empty($params['category'])
            && in_array($params['category'], ['own', 'actual'], true);
        if ($isRestrictedGuestCategory) {
            $query->andWhere('0=1');
        }
        if(!empty($params['category'])){
            switch ($params['category']){
                case 'own' :
                    $query->categoryOwn();
                    break;
                case 'user' :
                    if(!empty($params['user'])) {
                        $query->categoryOwn($params['user']->id);
                    }
                    break;
            }
            // Yii 1
            //filter by date_add
			
            if($params['category'] == 'actual' || $params['category'] == 'hot'){
                // Для "весь час" не підставляємо межу по даті, щоб не обрізати результати.
                $applyDateFilter = !empty($params['period']) && $params['period'] !== 'all';
                // $criteria->addCondition('date_add >= :dateFrom');
                if ($applyDateFilter && $params['period'] == 'day') {
                    $dateFrom = date('Y-m-d H:i:s',strtotime('today 00:00'));
                } elseif ($applyDateFilter && $params['period'] == 'week') {
                    $dateFrom = date('Y-m-d H:i:s',strtotime('today -7 day 00:00'));
                } elseif ($applyDateFilter && $params['period'] == 'month') {
                    $dateFrom = date('Y-m-d H:i:s',strtotime('today -1 month 00:00'));
                } elseif ($applyDateFilter && $params['period'] == 'halfyear') {
                    $dateFrom = date('Y-m-d H:i:s',strtotime('today -6 month 00:00'));
                } elseif ($applyDateFilter && $params['period'] == 'year') {
                    $dateFrom = date('Y-m-d H:i:s',strtotime('today -1 year 00:00'));
                }
                if (empty($dateFrom) && $params['category'] == 'actual' && $applyDateFilter) {
                    $dateFrom = date('Y-m-d H:i:s',strtotime('today 00:00'));
                }
            }
        }

        if(!empty($dateFrom)){
            $query->andFilterWhere(['>', 'date_add',  $dateFrom]);
        }

//        $query->andFilterWhere(['<>', 'poll.id', Poll::HOLDER_PAGE_POLL_ID]);

        if (!empty($params['language'])) {
            $query->andFilterWhere([
                'poll_language_id' => $params['language'],
            ]);
        }

//         add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $params['limit'],
                'pageSizeParam' => false, // Запрещает `per-page` в URL
                'forcePageParam' => false, // Не додаємо ?page=1 для першої сторінки
            ],
            'sort' => [
                'defaultOrder' => $sortOrder,
            ],
        ]);

//        if(isset($params['requestQueryParams'])){
//            $requestQueryParams = $params['requestQueryParams'];
//            $this->load($requestQueryParams);
//        }



        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }


        $query->andFilterWhere(['like', 'title', $this->title])
            ->andFilterWhere(['like', 'describe', $this->describe]);
        if(!empty($params['tag'])){
            $query->innerJoinWith('tags')->andFilterWhere(['tag.name' => $params['tag']]);

        }

        return $dataProvider;
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = Poll::find()
                ->leftJoinPollVoteCount();
        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => [
                    'id',
                    'title',
                    'poll_language_id',
                    'describe',
                    'user_id',
                    'rating',
                    'status',
                    'show_on_slider',
                    'date_add',
                    // Сортуємо за тим самим полем, яке використовує sitemap для lastmod опитування.
                    'updated_at',
                    'voteCount' => [
                        'asc' => ['pvc.vote_count' => SORT_ASC],
                        'desc' => ['pvc.vote_count' => SORT_DESC],
                        'default' => SORT_DESC
                    ],
                ]
            ],

        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $this->applyDescriptionLengthSort($dataProvider);
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'user_id' => $this->user_id,
            'rating' => $this->rating,
            'status' => $this->status,
            'views' => $this->views,
            'result_type' => $this->result_type,
            'poll_language_id' => $this->poll_language_id,
            'show_for_all_languages' => $this->show_for_all_languages,
            'poll_sex' => $this->poll_sex,
            'poll_country_id' => $this->poll_country_id,
            'poll_region_id' => $this->poll_region_id,
            'poll_city_id' => $this->poll_city_id,
            'poll_min_age' => $this->poll_min_age,
            'poll_max_age' => $this->poll_max_age,
            'votes_count_close' => $this->votes_count_close,
            'date_add' => $this->date_add,
            'date_update' => $this->date_update,
            'show_on_slider' => $this->show_on_slider,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['like', 'title', $this->title])
            ->andFilterWhere(['like', 'describe', $this->describe]);

        if(!empty($params['tag'])){
            $query->innerJoinWith('tags')->andFilterWhere(['tag.name' => $params['tag']]);
        }

        if (!empty($this->voteCount)) {
            $query->andFilterWhere(['pvc.vote_count' => $this->voteCount]);
        }

        return $this->applyDescriptionLengthSort($dataProvider);
    }

    /** Сортує за тією самою довжиною без HTML, яку показує адмінська таблиця. */
    private function applyDescriptionLengthSort(ActiveDataProvider $provider)
    {
        $sort = $provider->getSort();
        if (!isset($sort->getAttributeOrders()['describe'])) {
            return $provider;
        }

        // strip_tags у PHP дає точний збіг із показаним числом, незалежно від версії SQL.
        // Сортуємо всю відфільтровану вибірку перед пагінацією, а однакові довжини впорядковуємо за ID.
        $sort = clone $sort;
        $sort->attributes['describe'] = [
            'asc' => ['describeLength' => SORT_ASC, 'id' => SORT_ASC],
            'desc' => ['describeLength' => SORT_DESC, 'id' => SORT_ASC],
        ];
        return new ArrayDataProvider([
            'allModels' => $provider->query->all(),
            'key' => 'id',
            'sort' => $sort,
            'pagination' => $provider->getPagination(),
        ]);
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function searchTag($params, $searchForm, $tag)
    {
        if(!isset($params['limit'])){
            $params['limit'] = Yii::$app->params['POLLS_LIMIT_MAIN_PAGE'];
        }
		
        $query = Poll::find()->andWhere(['<>', 'poll.status', Poll::POLL_STATUS_UNPUBLISHED]);
        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $params['limit'],
                'pageSizeParam' => false, // Запрещает `per-page` в URL
                'forcePageParam' => false,
            ],
            'sort' => [
                'defaultOrder' => [
                    // Показуємо найсвіжіші опитування першими на сторінці тегу
                    'date_add' => SORT_DESC,
                ],
            ],
        ]);
        $this->load($params);
        if (!$this->validate()) {
            return $dataProvider;
        }
        // Працюємо з конкретним тегом, якщо передано tagId, щоб не змішувати мови.
        if (!empty($params['tagId'])) {
            $query->innerJoinWith('tags')->andFilterWhere(['tag.id' => (int) $params['tagId']]);
        } else {
            $query->innerJoinWith('tags')->andFilterWhere(['tag.name' => $tag]);
        }

        // Для піддомену nz обмежуємо опитування лише його мовою.
        $restrictLanguage = $params['restrictLanguage'] ?? false;
        $languageId = $params['languageId'] ?? (Yii::$app->request->languageId ?? null);
        if ($restrictLanguage && $languageId) {
            $query->andWhere(['poll_language_id' => $languageId]);
        }

        // Запасне сортування на рівні запиту, якщо `sort` у провайдері буде перевизначено ззовні
        $query->orderBy(['date_add' => SORT_DESC]);

        return $dataProvider;
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function searchForm($params, $searchForm)
    {
        $dataProvider = $this->search($params);
        $query = $dataProvider->query;

        if(!isset($params['limit'])){
            $params['limit'] = Yii::$app->params['POLLS_LIMIT_MAIN_PAGE'];
        }

        $query = Poll::find()->andWhere(['<>', 'poll.status', Poll::POLL_STATUS_UNPUBLISHED]);
        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $params['limit'],
            ],
        ]);
        $this->load($params);

        if (!$this->validate()) {
        return $dataProvider;
    }
        $searchText = $searchForm->text;

        if ($searchText !== null && trim($searchText) !== '') {
            $conditions = ['or'];
            if ($searchForm->search_in_title || !$searchForm->search_in_tags) {
                $conditions[] = ['like', 'title', $searchText];
            }
            if ($searchForm->search_in_tags) {
                // A subquery keeps each poll unique when matching tags repeat.
                $tagPolls = (new \yii\db\Query())
                    ->select('pt.poll_id')
                    ->from(['pt' => '{{%poll_tag}}'])
                    ->innerJoin(['t' => '{{%tag}}'], 't.id = pt.tag_id')
                    ->where(['t.name' => $searchText]);
                $conditions[] = ['in', 'poll.id', $tagPolls];
            }
            if (!$searchForm->search_in_title && !$searchForm->search_in_tags) {
                $conditions[] = ['like', 'describe', $searchText];
            }
            $query->andWhere($conditions);
        }
        if(!empty($searchForm->country)){
            $query->andFilterWhere(['poll_country_id' => $searchForm->country]);
            if(!empty($searchForm->region)){
                $query->andFilterWhere(['poll_region_id' => $searchForm->region ]);
            }
        }

        return $dataProvider;
    }
}
