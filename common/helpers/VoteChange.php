<?php
namespace common\helpers;

use Yii;
use common\models\Poll;
use common\models\PollVote;
use yii\web\Cookie;

/** Підтвердження права змінювати власний голос без довіри до IP чи ID з форми. */
class VoteChange
{
    private const COOKIE_NAME = 'poll_vote_browser';

    private static function browserToken(): ?string
    {
        $token = Yii::$app->request->cookies->getValue(self::COOKIE_NAME);
        return is_string($token) && preg_match('/^[A-Za-z0-9_-]{48}$/D', $token) ? $token : null;
    }

    /** Один ключ браузера для всіх опитувань; у голосах зберігаємо лише його хеш. */
    public static function tokenForNewGuestVote(): string
    {
        $token = self::browserToken();
        if ($token === null) {
            // Сесія узгоджує ключ для одночасних перших голосувань до отримання cookie.
            $token = Yii::$app->session->get(self::COOKIE_NAME);
            if (!is_string($token) || !preg_match('/^[A-Za-z0-9_-]{48}$/D', $token)) {
                $token = Yii::$app->security->generateRandomString(48);
            }
        }
        Yii::$app->session->set(self::COOKIE_NAME, $token);
        return $token;
    }

    public static function rememberGuestVote(string $token): void
    {
        Yii::$app->response->cookies->add(new Cookie([
            'name' => self::COOKIE_NAME,
            'value' => $token,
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
        $token = self::browserToken();
        if ($token === null) {
            return null;
        }
        return PollVote::findOne([
            'poll_id' => (int) $poll->id, 'is_guest' => 1,
            'change_token_hash' => hash('sha256', $token),
        ]);
    }
}
