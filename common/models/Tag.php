<?php

namespace common\models;

use Yii;
use common\components\ActiveRecord;
use yii\bootstrap\Html;
use common\models\Poll;
use common\models\TagStaticText;
use common\models\TagStaticFaq;
use yii\db\Query;
use yii\db\Expression;

/**
 * This is the model class for table "{{%tag}}".
 *
 * @property int $id ID
 * @property string $name Name
 * @property int|null $language_id Language
 * @property string|null $description Description
 * @property int|null $created_by Created by:
 * @property int|null $updated_by Updated by:
 * @property int|null $created_at Created at:
 * @property int|null $updated_at Updated at:
 * @property int $polls_count Polls Count
 *
 * @property Language $language
 * @property PollTag[] $pollTags
 * @property Poll[] $polls
 */
class Tag extends ActiveRecord
{
    public static $subdomen = null;

    /**
     * Кеш для вже порахованих статистичних даних тегу.
     * Використовуємо як для статичного тексту, так і для FAQ.
     *
     * @var array|null
     */
    private $_staticContentData;
    private $voteTokens = [];
    private ?string $relatedTagsText = null;

    /**
     * Кеш сформованих елементів FAQ, щоб не перевантажувати базу.
     *
     * @var array|null
     */
    private $_faqList;

    /**
     * Кешує повʼязаний запис зі статичними налаштуваннями для тегу.
     * Використовуємо прапорець, щоб відрізняти «ще не завантажено» від «немає запису».
     */
    private ?TagStaticText $_staticTextRecord = null;

    private bool $_staticTextRecordLoaded = false;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%tag}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name'], 'required'],
            [['language_id', 'created_by', 'updated_by', 'created_at', 'updated_at', 'polls_count'], 'integer'],
            [['description'], 'string'],
            [['name'], 'string', 'max' => 255],
            [['language_id'], 'exist', 'skipOnError' => true, 'targetClass' => Language::class, 'targetAttribute' => ['language_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'name' => Yii::t('app', 'Name'),
            'language_id' => Yii::t('app', 'Language'),
            'description' => Yii::t('app', 'Description'),
            'created_by' => Yii::t('app', 'Created by:'),
            'updated_by' => Yii::t('app', 'Updated by:'),
            'created_at' => Yii::t('app', 'Created at:'),
            'updated_at' => Yii::t('app', 'Updated at:'),
            'polls_count' => Yii::t('app', 'Polls Count'),
        ];
    }

    /**
     * Gets query for [[Language]].
     *
     * @return \yii\db\ActiveQuery|\common\models\query\LanguageQuery
     */
    public function getLanguage()
    {
        return $this->hasOne(Language::class, ['id' => 'language_id']);
    }

    /**
     * Gets query for [[PollTags]].
     *
     * @return \yii\db\ActiveQuery|\common\models\query\PollTagQuery
     */
    public function getPollTags()
    {
        return $this->hasMany(PollTag::class, ['tag_id' => 'id']);
    }

    /**
     * Gets query for [[Polls]].
     *
     * @return \yii\db\ActiveQuery|\common\models\query\PollQuery
     */
    public function getPolls()
    {
        return $this->hasMany(Poll::class, ['id' => 'poll_id'])->viaTable('{{%poll_tag}}', ['tag_id' => 'id']);
    }

    /**
     * {@inheritdoc}
     * @return \common\models\query\TagQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new \common\models\query\TagQuery(get_called_class());
    }

    /*
     * return tag`s id by name
     * @tag - tag`s name
     */
    public static function getTagId(string $tag, ?int $languageId = null)
    {
        $result = 0;
        $tag = trim(Html::encode($tag));

        if ($tag === "") {
            return $result;
        }

        if ($languageId !== null) {
            $item = Tag::find()->where(['name' => $tag, 'language_id' => $languageId])->one();
        } else {
            $item = Tag::find()->where(['name' => $tag])->one();
        }

        if ($item) {
            $result = $item->id;
        }
        return $result;
    }

    /*
     * Create new tag and return it`s ID
     */
    public static function createNewTag($name, $languageId)
    {
        $tagId = 0;
        $name = trim($name);
        if ($name != '') {
            $tagId = self::getTagId($name, (int)$languageId);
            if (!$tagId) {
                $tag = new Tag;
                $tag->name = $name;
                $tag->language_id = $languageId;
                $tag->save();
                $tagId = $tag->id;
            }
        }
        return $tagId;
    }

    /**
     * Нормалізує тег для використання в URL:
     * - нижній регістр;
     * - пробіли та підкреслення перетворюємо на дефіси.
     */
    public static function normalizeTagSlug(string $tag): string
    {
        $normalizedTag = trim($tag);
        $normalizedTag = mb_strtolower($normalizedTag, 'UTF-8');
        // Працюємо і з пробілами, і з підкресленнями, щоб старі URL теж стали канонічними.
        $normalizedTag = str_replace([' ', '_'], '-', $normalizedTag);

        return trim($normalizedTag, '-');
    }

    /**
     * Формує slug саме з назви тегу для консистентного формування URL.
     */
    public function getSlug(): string
    {
        return self::normalizeTagSlug((string) $this->name);
    }

    public function getUrl()
    {
        if (is_null(self::$subdomen)) {
            $host = explode('.', $_SERVER['SERVER_NAME']);
            // Додаємо nz до переліку підтримуваних піддоменів тегів.
            if (in_array($host[0], ['en', 'uk', 'ua', 'ru', 'no', 'nz'])) {
                self::$subdomen = $host[0];
            } else {
                self::$subdomen = '';
            }
        }

        // Використовуємо канонічний slug для стабільних, SEO-дружніх URL тегів.
        $tag = rawurlencode($this->getSlug());
        if (self::$subdomen === '') {
            return SITE_PROTOCOL . "{$this->language->name}." . SITE_DOMAIN . "/tag/{$tag}";
        }
        return "/tag/{$tag}";
    }

    /**
     * Перелік змінних, які можна використати у статичному тексті тегу.
     *
     * @return array
     */
    public static function getInfoTextTokens()
    {
        return self::voteTokenDescriptions() + [
            '@tag' => 'Назва тегу.',
            '@related_tags' => 'До 5 суміжних тегів як посилання на їхні сторінки, за кількістю спільних активних опитувань.',
            '@countpoll' => 'Кількість активних опитувань з цим тегом.',
            '@firstdate' => 'Дата появи першого опитування за тегом.',
            '@lastdate' => 'Дата додавання найновішого опитування.',
            '@averagecomments' => 'Середня кількість коментарів в одному активному опитуванні.',
            '@totalcomments' => 'Сумарна кількість коментарів до активних опитувань.',
            '@popularlink' => 'Посилання на найпопулярніше опитування.',
            '@popularname' => 'Назва найпопулярнішого опитування без посилання.',
            '@popularvotes' => 'Кількість голосів у найпопулярнішому опитуванні.',
            '@averagevotes' => 'Середня кількість голосів в опитуваннях за тегом.',
            '@ratinglink' => 'Посилання на опитування з найвищим рейтингом.',
            '@ratingname' => 'Назва опитування з найвищим рейтингом без посилання.',
            '@rating' => 'Рейтинг найкращого опитування.',
            '@latestlink' => 'Посилання на останнє за часом опитування.',
            '@latestname' => 'Назва останнього опитування без посилання.',
            '@latestdate' => 'Дата публікації останнього опитування.',
            '@mostcomments' => 'Кількість коментарів у найактивнішому обговоренні.',
            '@totalvotes' => 'Сумарна кількість голосів в усіх активних опитуваннях.',
            '@median_votes' => 'Медіана голосів на активне опитування, включно з опитуваннями без голосів.',
            '@mostcommentedlink' => 'Посилання на опитування з найбільшою кількістю коментарів.',
            '@votes90d' => 'Кількість нових голосів за останні 90 днів у межах тегу.',
            '@polls90d' => 'Кількість нових опитувань за останні 90 днів у межах тегу.',
            '@activepoll90d' => 'Найактивніше опитування за останні 90 днів (з посиланням).',
            '@page' => 'Номер поточної сторінки пагінації (для SEO шаблонів).',
        ];
    }

    /**
     * Збирає статистику за тегом, щоб підставляти змінні у шаблони.
     * Робимо це один раз за запит, а потім перевикористовуємо і для FAQ.
     *
     * @return array
     */
    private function getStaticContentData(): array
    {
        if ($this->_staticContentData !== null) {
            return $this->_staticContentData;
        }

        $pollQuery = $this->getPolls()->where(['status' => Poll::POLL_STATUS_ACTIVE]);
        $polls = $pollQuery->all();
        $pollCount = count($polls);

        $formatter = Yii::$app->formatter;
        $formatter->locale = Yii::$app->language;
        $created = $this->created_at
            ? $formatter->asDate($this->created_at, 'long')
            : Yii::t('tag', 'невідомо');

        $latestPoll = null;
        $popularPoll = null;
        $topRatedPoll = null;

        $totalVotes = 0;
        $totalComments = 0;
        $mostCommentedPoll = null;
        $mostComments = 0;

        $voteCounts = [];
        foreach ($polls as $poll) {
            if ($latestPoll === null || strtotime($poll->date_add) > strtotime($latestPoll->date_add)) {
                $latestPoll = $poll;
            }
            if ($popularPoll === null || $poll->countPollOptionsVoters > $popularPoll->countPollOptionsVoters) {
                $popularPoll = $poll;
            }
            if ($topRatedPoll === null || $poll->rating > $topRatedPoll->rating) {
                $topRatedPoll = $poll;
            }

            $pollVotes = $poll->countPollOptionsVoters;
            $totalVotes += $pollVotes;
            $voteCounts[] = (int) $pollVotes;

            $commentCount = $poll->getCommentsCount();
            $totalComments += $commentCount;

            if ($mostCommentedPoll === null || $commentCount > $mostComments) {
                $mostCommentedPoll = $poll;
                $mostComments = $commentCount;
            }
        }

        $averageVotes = $pollCount > 0 ? $totalVotes / $pollCount : 0;
        sort($voteCounts, SORT_NUMERIC);
        $median = $pollCount ? ($voteCounts[intdiv($pollCount - 1, 2)] + $voteCounts[intdiv($pollCount, 2)]) / 2 : 0;
        $averageComments = $pollCount > 0 ? $totalComments / $pollCount : 0;
        $latestDate = $latestPoll ? $formatter->asDate(strtotime($latestPoll->date_add), 'long') : '';

        // На прохання бізнесу виводимо динаміку голосів саме за 90 днів.
        $votesFromDate = date('Y-m-d H:i:s', strtotime('-90 days'));
        // Усі метрики цього блоку рахуємо в одному періоді — 90 днів.
        $activityFromDate = $votesFromDate;

        $votes90dRegistered = (new Query())
            ->from('{{%option_vote}} ov')
            ->innerJoin('{{%poll_option}} po', 'po.id = ov.option_id')
            ->innerJoin('{{%poll_tag}} pt', 'pt.poll_id = po.poll_id')
            ->innerJoin('{{%poll}} p', 'p.id = po.poll_id')
            ->where(['pt.tag_id' => $this->id, 'p.status' => Poll::POLL_STATUS_ACTIVE])
            ->andWhere(['>=', 'ov.date_add', $votesFromDate])
            ->count();

        $votes90dGuests = (new Query())
            ->from('{{%option_guest_vote}} ogv')
            ->innerJoin('{{%poll_option}} po', 'po.id = ogv.option_id')
            ->innerJoin('{{%poll_tag}} pt', 'pt.poll_id = po.poll_id')
            ->innerJoin('{{%poll}} p', 'p.id = po.poll_id')
            ->where(['pt.tag_id' => $this->id, 'p.status' => Poll::POLL_STATUS_ACTIVE])
            ->andWhere(['>=', 'ogv.date_add', $votesFromDate])
            ->count();

        $polls90d = (new Query())
            ->from('{{%poll}} p')
            ->innerJoin('{{%poll_tag}} pt', 'pt.poll_id = p.id')
            ->where(['pt.tag_id' => $this->id, 'p.status' => Poll::POLL_STATUS_ACTIVE])
            ->andWhere(['>=', 'p.date_add', $activityFromDate])
            ->count('DISTINCT p.id');

        $activePollRowsRegistered = (new Query())
            ->select(['po.poll_id', 'votes' => 'COUNT(ov.id)'])
            ->from('{{%option_vote}} ov')
            ->innerJoin('{{%poll_option}} po', 'po.id = ov.option_id')
            ->innerJoin('{{%poll_tag}} pt', 'pt.poll_id = po.poll_id')
            ->innerJoin('{{%poll}} p', 'p.id = po.poll_id')
            ->where(['pt.tag_id' => $this->id, 'p.status' => Poll::POLL_STATUS_ACTIVE])
            ->andWhere(['>=', 'ov.date_add', $activityFromDate])
            ->groupBy(['po.poll_id'])
            ->all();

        $activePollRowsGuests = (new Query())
            ->select(['po.poll_id', 'votes' => 'COUNT(ogv.id)'])
            ->from('{{%option_guest_vote}} ogv')
            ->innerJoin('{{%poll_option}} po', 'po.id = ogv.option_id')
            ->innerJoin('{{%poll_tag}} pt', 'pt.poll_id = po.poll_id')
            ->innerJoin('{{%poll}} p', 'p.id = po.poll_id')
            ->where(['pt.tag_id' => $this->id, 'p.status' => Poll::POLL_STATUS_ACTIVE])
            ->andWhere(['>=', 'ogv.date_add', $activityFromDate])
            ->groupBy(['po.poll_id'])
            ->all();

        // Склеюємо голоси авторизованих і гостьових користувачів в один рейтинг за 90 днів.
        $activeVotesByPoll90d = [];
        foreach ($activePollRowsRegistered as $row) {
            $pollId = (int) $row['poll_id'];
            $activeVotesByPoll90d[$pollId] = (int) ($activeVotesByPoll90d[$pollId] ?? 0) + (int) $row['votes'];
        }
        foreach ($activePollRowsGuests as $row) {
            $pollId = (int) $row['poll_id'];
            $activeVotesByPoll90d[$pollId] = (int) ($activeVotesByPoll90d[$pollId] ?? 0) + (int) $row['votes'];
        }

        $activePoll90d = null;
        if (!empty($activeVotesByPoll90d)) {
            arsort($activeVotesByPoll90d);
            $activePoll90dId = (int) array_key_first($activeVotesByPoll90d);
            $activePoll90d = Poll::findOne($activePoll90dId);
        }

        $replacements = [
            '@tag' => Html::encode($this->name),
            '@countpoll' => $pollCount,
            '@firstdate' => $created,
            '@lastdate' => $latestDate,
            '@averagecomments' => $formatter->asDecimal($averageComments, 1),
            '@totalcomments' => $totalComments,
            '@popularlink' => $popularPoll ? Html::a(Html::encode($popularPoll->title), $popularPoll->getUrl()) : '',
            '@popularname' => $popularPoll ? Html::encode($popularPoll->title) : '',
            '@popularvotes' => $popularPoll ? $popularPoll->countPollOptionsVoters : '',
            '@averagevotes' => $formatter->asDecimal($averageVotes, 1),
            '@ratinglink' => $topRatedPoll ? Html::a(Html::encode($topRatedPoll->title), $topRatedPoll->getUrl()) : '',
            '@ratingname' => $topRatedPoll ? Html::encode($topRatedPoll->title) : '',
            '@rating' => $topRatedPoll ? $topRatedPoll->rating : '',
            '@latestlink' => $latestPoll ? Html::a(Html::encode($latestPoll->title), $latestPoll->getUrl()) : '',
            '@latestname' => $latestPoll ? Html::encode($latestPoll->title) : '',
            '@latestdate' => $latestDate,
            '@mostcomments' => $mostComments,
            '@totalvotes' => $totalVotes,
            '@median_votes' => $median,
            '@mostcommentedlink' => $mostCommentedPoll ? Html::a(
                Html::encode($mostCommentedPoll->title),
                $mostCommentedPoll->getUrl()
            ) : '',
            '@votes90d' => (int) $votes90dRegistered + (int) $votes90dGuests,
            '@polls90d' => (int) $polls90d,
            '@activepoll90d' => $activePoll90d
                ? Html::a(Html::encode($activePoll90d->title), $activePoll90d->getUrl())
                : Yii::t('tag', 'Немає даних'),
        ];

        return $this->_staticContentData = [
            'polls' => $polls,
            'pollCount' => $pollCount,
            'created' => $created,
            'latestPoll' => $latestPoll,
            'popularPoll' => $popularPoll,
            'topRatedPoll' => $topRatedPoll,
            'mostCommentedPoll' => $mostCommentedPoll,
            'mostComments' => $mostComments,
            'totalVotes' => $totalVotes,
            'totalComments' => $totalComments,
            'latestDate' => $latestDate,
            'votes90d' => (int) $votes90dRegistered + (int) $votes90dGuests,
            'polls90d' => (int) $polls90d,
            'activePoll90d' => $activePoll90d,
            'replacements' => $replacements,
        ];
    }

    /**
     * Формує короткий текстовий опис тегу.
     * Показуємо лише явно налаштований шаблон: порожнє поле не має прихованого fallback-тексту.
     *
     * @return string
     */
    public function getInfoText()
    {
        $staticText = $this->getStaticTextRecord();
        if (!$staticText || trim((string) $staticText->content) === '') {
            return '';
        }

        $data = $this->getStaticContentData();

        return $this->replaceTokens($staticText->content, $data['replacements']);
    }

    /**
     * Повертає користувацькі мета-налаштування (title, description, H1) для сторінки тегу.
     * Значення одразу проходять через підстановку змінних.
     */
    public function getStaticMeta(int $page = 1): array
    {
        $staticText = $this->getStaticTextRecord();
        if (!$staticText) {
            return [
                'heading' => null,
                'title' => null,
                'description' => null,
            ];
        }

        $data = $this->getStaticContentData();
        $replacements = $data['replacements'];
        // Додаємо номер сторінки, щоб його можна було підставляти в SEO-шаблонах пагінації.
        $replacements['@page'] = (string) max(1, $page);

        $headingTemplate = $page > 1 ? $staticText->paginated_heading : $staticText->heading;
        $titleTemplate = $page > 1 ? $staticText->paginated_meta_title : $staticText->meta_title;
        $descriptionTemplate = $page > 1 ? $staticText->paginated_meta_description : $staticText->meta_description;

        // Якщо окремі поля пагінації порожні — м'яко повертаємось до звичайних meta полів.
        if (trim((string) $headingTemplate) === '') {
            $headingTemplate = $staticText->heading;
        }
        if (trim((string) $titleTemplate) === '') {
            $titleTemplate = $staticText->meta_title;
        }
        if (trim((string) $descriptionTemplate) === '') {
            $descriptionTemplate = $staticText->meta_description;
        }

        return [
            'heading' => $this->replaceTokens($headingTemplate, $replacements),
            'title' => $this->replaceTokens($titleTemplate, $replacements),
            'description' => $this->replaceTokens($descriptionTemplate, $replacements),
        ];
    }

    /**
     * Завантажує повʼязаний запис TagStaticText лише один раз за запит.
     */
    private static function voteTokenDescriptions(): array
    {
        $tokens = [
            '@age_groups' => 'Вікові групи з голосами.',
            '@age_top' => 'Найактивніші вікові групи (усі при однаковій кількості).',
            '@last_vote_date' => 'Дата останнього голосу.',
            '@region_percent' => 'Відсоток усіх голосів із відомим регіоном.',
            '@guest_percent' => 'Відсоток гостьових голосів.',
            '@registered_percent' => 'Відсоток голосів зареєстрованих користувачів.',
            '@active_polls_7d' => 'Скільки опитувань отримали голос за останні сім діб.',
            '@age_group_count' => 'Кількість представлених вікових груп.',
            '@age_votes' => 'Вікові групи та кількість голосів у кожній.',
            '@age_rows' => 'HTML-рядки таблиці з віковими групами, кількістю голосів і відсотками.',
            '@sex_votes' => 'Статі та кількість голосів для кожної.',
            '@sex_rows' => 'HTML-рядки таблиці зі статтю, кількістю голосів і відсотками.',
            '@votes_male' => 'Кількість голосів чоловіків.',
            '@votes_female' => 'Кількість голосів жінок.',
            '@region_votes' => 'Регіони та кількість голосів у кожному.',
            '@region_rows' => 'HTML-рядки таблиці зі штатами або регіонами поточного піддомену.',
            '@region_count' => 'Кількість представлених регіонів.',
            '@top_region' => 'Найактивніший регіон (за рівності — перший за назвою).',
            '@top_region_votes' => 'Кількість голосів у найактивнішому регіоні.',
            '@month' => 'Поточний місяць і рік.',
            '@pmonth' => 'Попередній місяць і рік.',
            '@next_month' => 'Наступний місяць і рік.',
            '@votes_this_month' => 'Голоси за поточний місяць.',
            '@votes_last_month' => 'Голоси за попередній місяць.',
            '@votes_next_month' => 'Голоси за наступний місяць.',
        ];
        foreach (User::getUserAgeIntervalList() as $index => $label) {
            $tokens["@age_votes_$index"] = "Голоси вікової групи $label.";
        }
        foreach ([2025, 2026, 2027] as $year) {
            $tokens["@votes_$year"] = "Голоси за $year рік.";
        }
        return $tokens;
    }

    private function loadVoteTokens(array $needed): void
    {
        $pollIds = (new Query())->select('pt.poll_id')->from(['pt' => PollTag::tableName()])
            ->innerJoin(['poll' => Poll::tableName()], 'poll.id = pt.poll_id')
            ->where(['pt.tag_id' => $this->id, 'poll.status' => Poll::POLL_STATUS_ACTIVE]);
        $votes = (new Query())->from(['v' => PollVote::tableName()])->where(['v.poll_id' => $pollIds]);
        $profile = (clone $votes)->leftJoin(['p' => Profile::tableName()], 'p.user_id = v.user_id AND v.is_guest = 0');
        $countryCode = $this->getCurrentVoteCountryCode();
        $countryId = $countryCode
            ? (int) Country::find()->select('id')->where(['iso_code' => $countryCode])->scalar()
            : 0;
        $needed = array_diff_key($needed, $this->voteTokens);
        $keys = implode(' ', array_keys($needed));
        if (strpos($keys, '@age_') !== false) {
            $counts = (clone $profile)->select(['votes' => 'COUNT(*)', 'bucket' => Poll::voteAgeExpression()])
                ->groupBy('bucket')->indexBy('bucket')->column();
            $names = $rows = [];
            foreach (User::getUserAgeIntervalList() as $index => $label) {
                $count = (int) ($counts[$index] ?? 0);
                $this->voteTokens["@age_votes_$index"] = $count;
                if ($count) {
                    $names[] = $label;
                    $rows[] = "$label ($count)";
                }
            }
            $this->voteTokens['@age_groups'] = implode(', ', $names);
            $groups = User::getUserAgeIntervalList();
            $known = array_intersect_key($counts, $groups);
            $leaders = $known ? array_keys($known, max($known)) : [];
            $this->voteTokens['@age_top'] = implode(', ', array_intersect_key($groups, array_flip($leaders)))
                ?: Yii::t('tag', 'Немає даних');
            $this->voteTokens['@age_group_count'] = count($names);
            $this->voteTokens['@age_votes'] = implode(', ', $rows);
            $ageTotal = array_sum(array_intersect_key($counts, User::getUserAgeIntervalList()));
            $ageRows = [];
            $demographic = Html::encode(Yii::t('poll', 'Вік'));
            foreach (User::getUserAgeIntervalList() as $index => $label) {
                $count = (int) ($counts[$index] ?? 0);
                if (!$count) { continue; }
                $percent = $ageTotal ? number_format(100 * $count / $ageTotal, 1) . '%' : '-';
                $ageRows[] = '<tr><th scope="row">' . Html::encode($label)
                    . '</th><td>' . $count . '</td><td>' . $percent . '</td></tr>';
            }
            if ($ageRows) {
                $ageRows[0] = '<tr><td rowspan="' . count($ageRows) . '">' . $demographic . '</td>'
                    . substr($ageRows[0], 4);
            }
            $this->voteTokens['@age_rows'] = implode('', $ageRows);
        }
        if (isset($needed['@sex_votes']) || isset($needed['@sex_rows'])
            || isset($needed['@votes_male']) || isset($needed['@votes_female'])) {
            $counts = (clone $profile)->select(['votes' => 'COUNT(*)',
                'sex' => new Expression('CASE WHEN v.is_guest = 1 THEN v.sex_at_birth ELSE p.gender END')])
                ->groupBy('sex')->indexBy('sex')->column();
            $rows = [];
            foreach ([1 => ['@votes_male', 'Чоловіки'], 2 => ['@votes_female', 'Жінки']] as $id => [$token, $label]) {
                $count = (int) ($counts[$id] ?? 0);
                $this->voteTokens[$token] = $count;
                if ($count) {
                    $rows[] = Yii::t('poll', $label) . " ($count)";
                }
            }
            $this->voteTokens['@sex_votes'] = implode(', ', $rows);
            $sexTotal = array_sum(array_intersect_key($counts, [1 => true, 2 => true]));
            $sexRows = [];
            $demographic = Html::encode(Yii::t('poll', 'Стать'));
            foreach ([1 => ['Чоловіки', '@votes_male'], 2 => ['Жінки', '@votes_female']] as $id => [$label, $_]) {
                $count = (int) ($counts[$id] ?? 0);
                if (!$count) { continue; }
                $percent = $sexTotal ? number_format(100 * $count / $sexTotal, 1) . '%' : '-';
                $sexRows[] = '<tr><th scope="row">'
                    . Html::encode(Yii::t('poll', $label)) . '</th><td>' . $count . '</td><td>' . $percent . '</td></tr>';
            }
            if ($sexRows) {
                $sexRows[0] = '<tr><td rowspan="' . count($sexRows) . '">' . $demographic . '</td>'
                    . substr($sexRows[0], 4);
            }
            $this->voteTokens['@sex_rows'] = implode('', $sexRows);
        }
        if (strpos($keys, 'region') !== false) {
            $regions = (clone $profile)->innerJoin(['r' => CountryRegion::tableName()],
                'r.id = CASE WHEN v.is_guest = 1 THEN v.region_id ELSE p.region_id END
                 AND r.country_id = CASE WHEN v.is_guest = 1 THEN v.country_id ELSE p.country_id END')
                ->andWhere($countryId ? ['r.country_id' => $countryId] : '0=1')
                ->select(['r.name', 'votes' => 'COUNT(*)'])->groupBy(['r.id', 'r.name'])
                ->orderBy(['votes' => SORT_DESC, 'r.name' => SORT_ASC, 'r.id' => SORT_ASC])->all();
            $rows = [];
            foreach ($regions as $region) {
                $rows[] = Html::encode($region['name']) . ' (' . $region['votes'] . ')';
            }
            $this->voteTokens['@region_votes'] = implode(', ', $rows);
            $regionTotal = array_sum(array_column($regions, 'votes'));
            $regionRows = [];
            $demographic = Html::encode(Yii::t('poll', 'Регіон'));
            foreach ($regions as $region) {
                $percent = $regionTotal ? number_format(100 * (int) $region['votes'] / $regionTotal, 1) . '%' : '-';
                $regionRows[] = '<tr><th scope="row">'
                    . Html::encode($region['name']) . '</th><td>' . (int) $region['votes'] . '</td><td>' . $percent . '</td></tr>';
            }
            if ($regionRows) {
                $regionRows[0] = '<tr><td rowspan="' . count($regionRows) . '">' . $demographic . '</td>'
                    . substr($regionRows[0], 4);
            }
            $this->voteTokens['@region_rows'] = implode('', $regionRows);
            $this->voteTokens['@region_count'] = count($regions);
            if (isset($needed['@region_percent'])) {
                $total = (int) (clone $votes)->count();
                $this->voteTokens['@region_percent'] = $total ? round(100 * array_sum(array_column($regions, 'votes')) / $total, 1) : 0;
            }
            $this->voteTokens['@top_region'] = Html::encode($regions[0]['name'] ?? '');
            $this->voteTokens['@top_region_votes'] = (int) ($regions[0]['votes'] ?? 0);
        }
        $start = new \DateTimeImmutable('first day of this month midnight');
        $periods = [];
        foreach ([-1 => ['@pmonth', '@votes_last_month'], 0 => ['@month', '@votes_this_month'],
            1 => ['@next_month', '@votes_next_month']] as $offset => [$label, $token]) {
            $this->voteTokens[$label] = Poll::voteMonthLabel($offset);
            $from = $start->modify("$offset months");
            $periods[$token] = [$from->format('Y-m-d'), $from->modify('+1 month')->format('Y-m-d')];
        }
        foreach ([2025, 2026, 2027] as $year) {
            $periods["@votes_$year"] = ["$year-01-01", ($year + 1) . '-01-01'];
        }
        $select = [];
        if (isset($needed['@last_vote_date'])) {
            $date = (clone $votes)->max('v.date_add');
            $this->voteTokens['@last_vote_date'] = $date ? substr($date, 0, 10) : Yii::t('tag', 'Немає даних');
        }
        if (isset($needed['@guest_percent']) || isset($needed['@registered_percent'])) {
            $counts = (clone $votes)->select(['n' => 'COUNT(*)', 'v.is_guest'])->groupBy('v.is_guest')->indexBy('is_guest')->column();
            $total = array_sum($counts);
            foreach ([0 => '@registered_percent', 1 => '@guest_percent'] as $key => $token) {
                $this->voteTokens[$token] = $total ? round(100 * ($counts[$key] ?? 0) / $total, 1) : 0;
            }
        }
        if (isset($needed['@active_polls_7d'])) {
            $this->voteTokens['@active_polls_7d'] = (clone $votes)
                ->andWhere(['between', 'v.date_add', date('Y-m-d H:i:s', strtotime('-7 days')), date('Y-m-d H:i:s')])
                ->count('DISTINCT v.poll_id');
        }
        foreach (array_intersect_key($periods, $needed) as $token => [$from, $to]) {
            $name = substr($token, 1);
            $select[$name] = new Expression("COUNT(CASE WHEN v.date_add >= :{$name}From AND v.date_add < :{$name}To THEN 1 END)",
                [":{$name}From" => $from, ":{$name}To" => $to]);
        }
        if ($select) {
            foreach ($votes->select($select)->one() as $name => $count) {
                $this->voteTokens['@' . $name] = (int) $count;
            }
        }
    }

    private function getCurrentVoteCountryCode(): ?string
    {
        $domain = Yii::$app->request instanceof \yii\web\Request
            ? strtolower(Yii::$app->request->hostName)
            : (Yii::$app->params['langDomains'][$this->language_id] ?? '');
        return Yii::$app->params['domainCountryCodes'][$domain] ?? null;
    }

    private function getStaticTextRecord(): ?TagStaticText
    {
        if (!$this->_staticTextRecordLoaded) {
            $this->_staticTextRecord = $this->language_id
                ? TagStaticText::find()->where(['language_id' => $this->language_id])->one()
                : null;
            $this->_staticTextRecordLoaded = true;
        }

        return $this->_staticTextRecord;
    }

    /**
     * Акуратно підставляє змінні у вказане значення.
     * Якщо значення після тримінгу порожнє — повертаємо null.
     */
    private function replaceTokens(?string $value, array $replacements): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        preg_match_all('/@[a-z0-9_]+/i', $value, $matches);
        if (in_array('@related_tags', $matches[0], true)) {
            $replacements['@related_tags'] = $this->getRelatedTagsText();
        }
        $needed = array_intersect_key(self::voteTokenDescriptions(), array_flip($matches[0]));
        if (array_diff_key($needed, $this->voteTokens)) {
            $this->loadVoteTokens($needed);
        }
        return strtr($value, $replacements + $this->voteTokens);
    }

    private function getRelatedTagsText(): string
    {
        if ($this->relatedTagsText === null) {
            $rows = (new Query())->from(['current_tag' => PollTag::tableName()])
                ->innerJoin(['p' => Poll::tableName()], 'p.id = current_tag.poll_id')
                ->innerJoin(['pt' => PollTag::tableName()], 'pt.poll_id = p.id AND pt.tag_id <> current_tag.tag_id')
                ->innerJoin(['t' => self::tableName()], 't.id = pt.tag_id')
                ->where(['current_tag.tag_id' => $this->id, 'p.status' => Poll::POLL_STATUS_ACTIVE,
                    't.language_id' => $this->language_id])
                ->select(['t.name', 'polls' => new Expression('COUNT(DISTINCT p.id)')])
                ->groupBy(['t.id', 't.name'])
                ->orderBy(['polls' => SORT_DESC, 't.name' => SORT_ASC, 't.id' => SORT_ASC])
                ->limit(5)->all();
            $items = [];
            foreach ($rows as $row) {
                $slug = rawurlencode(self::normalizeTagSlug($row['name']));
                $items[] = Html::a(Html::encode($row['name']), '/tag/' . $slug);
            }
            $this->relatedTagsText = implode(', ', $items);
        }
        return $this->relatedTagsText;
    }

    /**
     * Формує перелік FAQ зі вже підставленими змінними.
     *
     * @return array[] Кожен елемент містить ключі question та answer.
     */
    public function getFaqList(): array
    {
        if ($this->_faqList !== null) {
            return $this->_faqList;
        }

        if (!$this->language_id) {
            return $this->_faqList = [];
        }

        $data = $this->getStaticContentData();

        $faqRecords = TagStaticFaq::find()
            ->where(['language_id' => $this->language_id])
            ->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $items = [];
        foreach ($faqRecords as $faqRecord) {
            $question = (string) $this->replaceTokens($faqRecord->question, $data['replacements']);
            $answer = (string) $this->replaceTokens($faqRecord->answer, $data['replacements']);

            if (trim(strip_tags($question)) === '' || trim(strip_tags($answer)) === '') {
                continue;
            }

            $items[] = [
                'question' => $question,
                'answer' => $answer,
            ];
        }

        return $this->_faqList = $items;
    }
}
