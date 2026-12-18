<?php
namespace common\helpers;

use Yii;
use common\models\Poll;
use common\models\PollVote;

/** Право скинути голос підтверджує акаунт або серверна сесія, а не спільний IP. */
class VoteChange
{
    public const SAMPLE_PREFIX = 'guest-vote-sample-v2:';
    private const SESSION_PREFIX = 'owned-guest-vote:';

    private const SAMPLE_DEFAULTS = 'guest-sample-defaults';

    /** Лише перевірені поля, які вже записали до голосу цієї сесії. */
    public static function rememberSampleFields(array $fields): void
    {
        $session = Yii::$app->session;
        $defaults = $session->get(self::SAMPLE_DEFAULTS, []);
        if (isset($fields['country_code'])) {
            $defaults['regions'][$fields['country_code']] = $fields;
        } else {
            $defaults['personal'] = $fields + ($defaults['personal'] ?? []);
        }
        $session->set(self::SAMPLE_DEFAULTS, $defaults);
    }

    public static function applyGuestSample(PollVote $vote): void
    {
        $defaults = Yii::$app->session->get(self::SAMPLE_DEFAULTS, []);
        $country = VoteLocations::countryForHost(Yii::$app->request->hostName);
        $vote->setAttributes(($defaults['personal'] ?? []) + ($defaults['regions'][$country] ?? []), false);
    }

    public static function startGuestSample(PollVote $vote): void
    {
        self::rememberGuestVote((int) $vote->poll_id, (int) $vote->id);
        $key = self::SAMPLE_PREFIX . $vote->poll_id;
        $session = Yii::$app->session;
        $session->remove($key);
        $session->remove($key . ':step');
        $fields = [1 => 'sex_at_birth', 2 => 'age_interval'];
        if (VoteLocations::countryForHost(Yii::$app->request->hostName) !== null) {
            $fields[3] = 'state_code';
        }
        foreach ($fields as $step => $field) {
            if ($vote->$field === null) {
                $session->set($key, (int) $vote->id);
                $session->set($key . ':step', $step);
                break;
            }
        }
    }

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
        $voteId = $voteId ?: Yii::$app->session->get(self::SAMPLE_PREFIX . $poll->id);
        if (!$voteId) {
            return null;
        }
        return PollVote::findOne(['id' => (int) $voteId, 'poll_id' => (int) $poll->id, 'is_guest' => 1]);
    }
}
