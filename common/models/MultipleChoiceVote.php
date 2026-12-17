<?php
namespace common\models;

use common\helpers\VoteChange;
use Yii;
use yii\db\Expression;
use yii\db\IntegrityException;
use yii\db\Query;

final class MultipleChoiceVote
{
    public static function hasVoted(Poll $poll): bool
    {
        $guest = Yii::$app->user->isGuest;
        $key = $guest ? OptionGuestVote::resolveGuestVoteKey() : Yii::$app->user->id;
        return $key !== null && PollVote::find()->where([
            'poll_id' => $poll->id,
            ($guest ? 'guest_lock_key' : 'registered_lock_key') => $key,
        ])->exists();
    }

    public static function cast(Poll $poll, $choices): bool
    {
        if (!$poll->getAttribute('multiple_choice') || !is_array($choices) || !$choices) {
            return false;
        }
        $allowed = array_column($poll->pollOptions, 'id', 'id');
        if (count($allowed) < 2 || count($choices) > ($poll->choice_limit ?: count($allowed))) {
            return false;
        }
        $ids = [];
        foreach ($choices as $id) {
            if ((!is_string($id) && !is_int($id)) || !isset($allowed[$id]) || isset($ids[$id])) {
                return false;
            }
            $ids[$id] = (int) $id;
        }

        $vote = new PollVote();
        $vote->poll_id = (int) $poll->id;
        $vote->option_id = array_shift($ids);
        $vote->is_guest = (int) Yii::$app->user->isGuest;
        $ip = Yii::$app->request->userIP;
        $vote->user_ip = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? ip2long($ip) : null;
        if ($vote->is_guest) {
            $vote->guest_ip_key = OptionGuestVote::resolveGuestVoteKey();
            $vote->ip_of_user = $ip;
        } else {
            $vote->user_id = Yii::$app->user->id;
        }
        $vote->date_add = date('Y-m-d H:i:s');

        $db = PollVote::getDb();
        try {
            $saved = $db->transaction(function () use ($db, $vote, $ids) {
                if (!$vote->save()) {
                    return false;
                }
                if ($ids) {
                    $rows = [];
                    foreach ($ids as $id) {
                        $rows[] = [$vote->id, $id];
                    }
                    $db->createCommand()->batchInsert('{{%poll_vote_extra_option}}', ['vote_id', 'option_id'], $rows)->execute();
                }
                return true;
            });
        } catch (IntegrityException $e) {
            // Паралельний запит міг першим зайняти унікальний ключ учасника.
            if (self::hasVoted($poll)) {
                return false;
            }
            throw $e;
        }
        if ($saved && $vote->is_guest) {
            VoteChange::startGuestSample((int) $poll->id, (int) $vote->id);
            VoteChange::rememberGuestVote((int) $poll->id, (int) $vote->id);
        }
        return $saved;
    }

    /** Один учасник на основний запис, один вибір на кожний рядок об'єднання. */
    public static function breakdown(Poll $poll, $sex, $ageInterval, $country, $registration, $region, bool $daily = false): array
    {
        $votes = (new Query())->from(['v' => PollVote::tableName()])->where(['v.poll_id' => $poll->id]);
        if ($registration) {
            $votes->andWhere(['v.is_guest' => (int) $registration === 2 ? 1 : 0]);
        }
        if ($sex || $ageInterval || $country || $region) {
            $votes->leftJoin(['p' => Profile::tableName()], 'p.user_id = v.user_id AND v.is_guest = 0');
            foreach (['sex_at_birth' => $sex, 'country_id' => $country, 'region_id' => $region] as $field => $value) {
                if ($value) {
                    $profileField = $field === 'sex_at_birth' ? 'gender' : $field;
                    $votes->andWhere(['or',
                        ['v.is_guest' => 1, "v.$field" => $value],
                        ['v.is_guest' => 0, "p.$profileField" => $value],
                    ]);
                }
            }
            if ($ageInterval) {
                $age = User::getAgesByIntervalIndex($ageInterval);
                if (!$age) {
                    return [];
                }
                $votes->andWhere(['or',
                    ['v.is_guest' => 1, 'v.age_interval' => $ageInterval],
                    ['and', ['v.is_guest' => 0], ['between',
                        new Expression('TIMESTAMPDIFF(YEAR, p.date_birthday, CURDATE())'), $age['min'], $age['max']]],
                ]);
            }
        }

        $fields = ['v.is_guest'];
        if ($daily) {
            $fields['vote_date'] = new Expression('DATE(v.date_add)');
        }
        $extra = (clone $votes)->innerJoin('{{%poll_vote_extra_option}} e', 'e.vote_id = v.id')
            ->select($fields + ['option_id' => 'e.option_id', 'participant' => new Expression('0')]);
        $votes->select($fields + ['option_id' => 'v.option_id', 'participant' => new Expression('1')])->union($extra, true);
        $group = $daily ? ['option_id', 'is_guest', 'vote_date'] : ['option_id', 'is_guest'];
        return (new Query())->from(['choices' => $votes])
            ->select($group + ['votes' => 'COUNT(*)', 'participants' => 'SUM(participant)'])
            ->groupBy($group)->all();
    }

    public static function results(Poll $poll, $sex = 0, $ageInterval = 0, $country = 0, $registration = 0, $region = 0): array
    {
        $result = [
            'participants' => 0, 'selections' => 0, 'counts' => [],
            'registered' => [], 'guests' => [], 'registeredVotes' => 0, 'guestVotes' => 0,
        ];
        foreach (self::breakdown($poll, $sex, $ageInterval, $country, $registration, $region) as $row) {
            $id = (int) $row['option_id'];
            $votes = (int) $row['votes'];
            $result[$row['is_guest'] ? 'guests' : 'registered'][$id] = $votes;
            $result[$row['is_guest'] ? 'guestVotes' : 'registeredVotes'] += (int) $row['participants'];
            $result['participants'] += (int) $row['participants'];
            $result['selections'] += $votes;
            $result['counts'][$id] = ($result['counts'][$id] ?? 0) + $votes;
        }
        return $result;
    }
}
