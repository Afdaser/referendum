<?php
namespace common\models;

use common\helpers\VoteChange;
use Yii;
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

    public static function results(Poll $poll): array
    {
        $votes = (new Query())->from(['v' => PollVote::tableName()])->where(['v.poll_id' => $poll->id]);
        $extra = (clone $votes)->innerJoin('{{%poll_vote_extra_option}} e', 'e.vote_id = v.id')
            ->select(['e.option_id', 'participant' => new \yii\db\Expression('0')]);
        $votes->select(['v.option_id', 'participant' => new \yii\db\Expression('1')])->union($extra, true);
        $rows = (new Query())->from(['choices' => $votes])
            ->select(['option_id', 'total' => 'COUNT(*)', 'participants' => 'SUM(participant)'])
            ->groupBy('option_id')->all();

        return [
            'participants' => array_sum(array_column($rows, 'participants')),
            'selections' => array_sum(array_column($rows, 'total')),
            'counts' => array_column($rows, 'total', 'option_id'),
        ];
    }
}
