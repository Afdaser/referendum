<?php
namespace common\helpers;

use Yii;
use common\models\Poll;
use common\models\PollVote;

/** Право скинути голос підтверджує акаунт або серверна сесія, а не спільний IP. */
class VoteChange
{
    private const SESSION_PREFIX = 'owned-guest-vote:';

    public static function rememberGuestVote(int $pollId, int $voteId): void
    {
        Yii::$app->session->set(self::SESSION_PREFIX . $pollId, $voteId);
    }

    public static function forgetGuestVote(int $pollId): void
    {
        Yii::$app->session->remove(self::SESSION_PREFIX . $pollId);
    }

    public static function ownedVote(Poll $poll): ?PollVote
    {
        if (!Yii::$app->user->isGuest) {
            return PollVote::find()->where([
                'poll_id' => (int) $poll->id, 'is_guest' => 0,
                'user_id' => Yii::$app->user->id,
            ])->orderBy(['id' => SORT_ASC])->one();
        }
        $voteId = Yii::$app->session->get(self::SESSION_PREFIX . $poll->id);
        // Сумісність із голосом, для якого в цій самій сесії ще заповнюється вибірка.
        $voteId = $voteId ?: Yii::$app->session->get('guest-vote-sample-v2:' . $poll->id);
        if (!$voteId) {
            return null;
        }
        return PollVote::findOne(['id' => (int) $voteId, 'poll_id' => (int) $poll->id, 'is_guest' => 1]);
    }
}
