<?php
namespace common\helpers;

use common\models\Language;
use common\models\Poll;
use Yii;
use yii\helpers\FileHelper;

/** Збережений PNG-знімок регіональних результатів; генерується лише адміністратором. */
class PollRegionImage
{
    public static function path(int $id): string
    {
        return Yii::getAlias('@frontend/web/uploads/poll-regions/') . $id . '.png';
    }

    public static function info(int $id): ?array
    {
        $path = self::path($id);
        if (!is_file($path)) {
            return null;
        }
        $size = getimagesize($path);
        return $size ? ['url' => '/uploads/poll-regions/' . $id . '.png?v=' . filemtime($path),
            'width' => $size[0], 'height' => $size[1]] : null;
    }

    public static function delete(int $id): void
    {
        $path = self::path($id);
        if (is_file($path) && !unlink($path)) {
            throw new \RuntimeException('Не вдалося видалити файл зображення. Перевірте права папки uploads/poll-regions.');
        }
    }

    public static function generate(Poll $poll): void
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagettftext')) {
            throw new \RuntimeException('Для створення PNG увімкніть розширення PHP GD із підтримкою FreeType у налаштуваннях PHP хостингу.');
        }
        $domain = Yii::$app->params['langDomains'][$poll->poll_language_id] ?? '';
        $country = Yii::$app->params['domainCountryCodes'][$domain] ?? null;
        if (!$country || !$poll->pollOptions) {
            throw new \RuntimeException('Для цього опитування не визначено країну або немає варіантів відповіді.');
        }
        $oldLanguage = Yii::$app->language;
        Yii::$app->language = Language::findOne($poll->poll_language_id)->locale ?? $oldLanguage;
        try {
            $rows = [];
            foreach ($poll->getVoteRegions($country) as $region) {
                $data = $poll->getChartData(0, 0, (int) $region['country_id'], 0, (int) $region['id']);
                $total = array_sum(array_column($data, 'value'));
                if ($total > 0) {
                    $rows[] = ['name' => $region['name'], 'data' => $data, 'total' => $total];
                }
            }
            if (!$rows) {
                throw new \RuntimeException('Поки немає голосів із визначеним регіоном цієї країни.');
            }
            self::save($poll, $rows, $domain);
        } finally {
            Yii::$app->language = $oldLanguage;
        }
    }

    /** Переносить текст за реальною шириною шрифту, включно з довгими словами. */
    private static function lines(string $text, string $font, int $size, int $width): array
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', trim($text));
        $lines = [];
        $line = '';
        foreach (explode(' ', $text) as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            $box = imagettfbbox($size, 0, $font, $candidate);
            if ($line !== '' && $box[2] - $box[0] > $width) {
                $lines[] = $line;
                $line = '';
            }
            foreach (preg_split('//u', ($line === '' ? '' : ' ') . $word, -1, PREG_SPLIT_NO_EMPTY) as $char) {
                $box = imagettfbbox($size, 0, $font, $line . $char);
                if ($line !== '' && $box[2] - $box[0] > $width) {
                    $lines[] = trim($line);
                    $line = '';
                }
                $line .= $char;
            }
        }
        $lines[] = trim($line);
        return $lines;
    }

    private static function save(Poll $poll, array $rows, string $domain): void
    {
        $font = Yii::getAlias('@frontend/web/fonts/arimo-regular.ttf');
        $bold = Yii::getAlias('@frontend/web/fonts/arimo-bold.ttf');
        $title = self::lines($poll->title, $bold, 27, 1100);
        $subtitle = self::lines(Yii::t('poll', 'Розподіл відповідей за регіонами, %'), $font, 17, 1100);
        $y = 45 + count($title) * 40 + count($subtitle) * 28 + 20;
        $start = $y;
        foreach ($rows as &$row) {
            $row['lines'] = self::lines($row['name'], $font, 16, 245);
            $row['height'] = max(38, count($row['lines']) * 24 + 12);
            $y += $row['height'];
        }
        unset($row);
        $axisY = $y;
        $y += 65;
        $legend = [];
        foreach ($poll->pollOptions as $option) {
            $legend[] = self::lines($option->title, $font, 18, 1040);
            $y += count(end($legend)) * 27 + 14;
        }
        $note = self::lines(Yii::t('poll', 'Лише голоси з визначеним регіоном. Знімок на дату створення.'), $font, 15, 1100);
        $height = $y + count($note) * 24 + 80;
        if ($height > 16000) {
            throw new \RuntimeException('Забагато тексту для одного зображення. Скоротіть назву або варіанти відповідей.');
        }
        $image = imagecreatetruecolor(1200, $height);
        $color = static function (string $hex) use ($image) {
            return imagecolorallocate($image, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
        };
        $white = $color('ffffff'); $ink = $color('174c31'); $muted = $color('5b7067'); $grid = $color('dce6e4');
        $palette = [];
        foreach ($legend as $i => $_) {
            $base = ['226338', '3686b3', 'edaa44', '8a6aad', 'd66b43', '62a89b', '82919d', 'b75c8c'];
            $palette[] = $color($base[$i] ?? substr(hash('sha256', (string) $i), 0, 6));
        }
        imagefill($image, 0, 0, $white);
        $draw = static function (array $lines, int $x, int $y, int $size, int $step, string $face, int $c) use ($image) {
            foreach ($lines as $line) { imagettftext($image, $size, 0, $x, $y, $c, $face, $line); $y += $step; }
        };
        $draw($title, 40, 45, 27, 40, $bold, $ink);
        $draw($subtitle, 40, 45 + count($title) * 40, 17, 28, $font, $muted);
        $y = $start;
        foreach ($rows as $row) {
            $draw($row['lines'], 40, $y + 24, 16, 24, $font, $ink);
            $x = 310;
            foreach ($row['data'] as $i => $answer) {
                $next = $x + 800 * $answer['value'] / $row['total'];
                if ($answer['value'] > 0) {
                    imagefilledrectangle($image, (int) round($x), $y + 6, (int) round($next) - 1, $y + 29, $palette[$i]);
                }
                $x = $next;
            }
            $y += $row['height'];
        }
        foreach ([0, 25, 50, 75, 100] as $percent) {
            $x = 310 + $percent * 8;
            imageline($image, $x, $axisY + 4, $x, $axisY + 10, $grid);
            imagettftext($image, 15, 0, $x - 12, $axisY + 33, $muted, $font, $percent . '%');
        }
        $y = $axisY + 65;
        foreach ($legend as $i => $lines) {
            imagefilledrectangle($image, 40, $y - 16, 60, $y + 4, $palette[$i]);
            $draw($lines, 76, $y, 18, 27, $font, $ink);
            $y += count($lines) * 27 + 14;
        }
        $draw($note, 40, $y + 4, 15, 24, $font, $muted);
        imagettftext($image, 15, 0, 40, $height - 25, $muted, $font, $domain . '/poll/' . (int) $poll->id . ' | ' . gmdate('Y-m-d H:i') . ' UTC');
        $path = self::path((int) $poll->id);
        FileHelper::createDirectory(dirname($path));
        $temp = tempnam(dirname($path), '.chart-');
        try {
            if (!$temp || !imagepng($image, $temp) || !chmod($temp, 0644) || !rename($temp, $path)) {
                throw new \RuntimeException('Не вдалося зберегти PNG. Перевірте права папки uploads/poll-regions.');
            }
        } finally {
            imagedestroy($image);
            if ($temp && is_file($temp)) { unlink($temp); }
        }
    }
}
