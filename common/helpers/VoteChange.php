<?php
namespace common\helpers;

use Yii;
use common\models\Poll;
use common\models\PollVote;
use yii\web\Cookie;

/** Підтвердження права змінювати власний голос без довіри до IP чи ID з форми. */
class VoteChange
{
    public static function cookieName(int $pollId): string
    {
        return 'poll_vote_receipt_' . $pollId;
    }

    public static function rememberGuestVote(PollVote $vote, string $token): void
    {
        Yii::$app->response->cookies->add(new Cookie([
            'name' => self::cookieName((int) $vote->poll_id),
            'value' => $vote->id . '.' . $token,
            'expire' => time() + 365 * 86400,
            'httpOnly' => true,
            'secure' => Yii::$app->request->isSecureConnection,
            'sameSite' => Cookie::SAME_SITE_LAX,
            'path' => '/',
            'domain' => defined('SITE_DOMAIN') ? '.' . SITE_DOMAIN : '',
        ]));
    }

    public static function ownedVote(Poll $poll): ?PollVote
    {
        if (!Yii::$app->user->isGuest) {
            return PollVote::find()->where([
                'poll_id' => (int) $poll->id, 'is_guest' => 0,
                'user_id' => Yii::$app->user->id,
                'registered_lock_key' => Yii::$app->user->id,
            ])->one();
        }
        $receipt = Yii::$app->request->cookies->getValue(self::cookieName((int) $poll->id));
        if (!is_string($receipt) || !preg_match('/^(\d+)\.([A-Za-z0-9_-]{48})$/D', $receipt, $parts)) {
            return null;
        }
        $vote = PollVote::findOne(['id' => $parts[1], 'poll_id' => (int) $poll->id, 'is_guest' => 1]);
        return $vote && $vote->change_token_hash
            && hash_equals($vote->change_token_hash, hash('sha256', $parts[2])) ? $vote : null;
    }
}
