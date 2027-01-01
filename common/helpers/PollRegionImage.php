<?php
namespace common\helpers;

use common\models\Language;
use common\models\User;
use common\models\Country;
use yii\helpers\Html;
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
        return $size ? ['url' => '/uploads/poll-regions/' . $id . '.png',
            'width' => $size[0], 'height' => $size[1]] : null;
    }

    /** Підставляє PNG у HTML-шаблон, зберігаючи лише керовані alt і title. */
    public static function renderTemplate(string $html, int $id, array $replacements = []): string
    {
        $images = [];
        $prefix = '__poll_image_' . bin2hex(random_bytes(12)) . '_';
        $html = preg_replace_callback('~<img\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~i', static function ($match) use ($id, $replacements, &$images, $prefix) {
            $attributes = [];
            preg_match_all('~\b(src|alt|title)\s*=\s*(["\'])(.*?)\2~is', $match[0], $pairs, PREG_SET_ORDER);
            foreach ($pairs as $pair) {
                $attributes[strtolower($pair[1])] = html_entity_decode($pair[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            if (($attributes['src'] ?? '') !== '@poll_image') { return $match[0]; }
            $info = self::info($id);
            if (!$info) { return ''; }
            $textReplacements = array_map([self::class, 'attributeText'], $replacements);
            $key = $prefix . count($images);
            $images[$key] = Html::img($info['url'], [
                'alt' => strtr($attributes['alt'] ?? '', $textReplacements),
                'title' => isset($attributes['title']) ? strtr($attributes['title'], $textReplacements) : null,
                'data-poll-image' => '1', 'width' => $info['width'], 'height' => $info['height'],
                'loading' => 'lazy', 'decoding' => 'async',
                'style' => 'display:block;width:100%;height:auto;margin:20px 0;',
            ]);
            return $key;
        }, $html);
        // Підписи картинки не проходять повторну підстановку змінних як HTML.
        return strtr(strtr($html, $replacements), $images);
    }

    /** Перетворює HTML-значення змінної на текст перед екрануванням атрибута. */
    private static function attributeText($value): string
    {
        $text = preg_replace('~<(?:br\b[^>]*|/(?:li|p|div|tr|td|th)\s*)>~i', ' ', (string) $value);
        $text = strip_tags($text);
        // Частина старих значень закодована і під час збереження, і під час виведення.
        for ($i = 0; $i < 3; $i++) {
            $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($decoded === $text) { break; }
            $text = $decoded;
        }
        return trim(preg_replace('/\s+/u', ' ', $text));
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
            $countryId = Country::find()->select('id')->where(['iso_code' => $country])->scalar();
            if (!$countryId) { throw new \RuntimeException('Країну опитування не знайдено.'); }
            $add = static function (string $name, array $data, string $group) use (&$rows) {
                $total = reset($data)['participants'] ?? array_sum(array_column($data, 'value'));
                if ($total <= 0) { return; }
                $rows[] = ['name' => $name, 'data' => $data, 'total' => $total, 'group' => $group];
            };
            foreach ($poll->getVoteRegions($country) as $region) {
                $data = $poll->getChartData(0, 0, (int) $region['country_id'], 0, (int) $region['id']);
                $add($region['name'], $data, Yii::t('poll', 'За регіонами'));
            }
            foreach ([User::SEX_MAN => Yii::t('poll', 'Чоловіки'), User::SEX_WOMAN => Yii::t('poll', 'Жінки')] as $sex => $name) {
                $add($name, $poll->getChartData($sex, 0, (int) $countryId), Yii::t('poll', 'За статтю'));
            }
            foreach (User::getUserAgeIntervalList() as $age => $name) {
                $add($name, $poll->getChartData(0, $age, (int) $countryId), Yii::t('poll', 'За віком'));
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

    /** Кожна відповідь має незалежну шкалу від 0 до 100% учасників групи. */
    private static function drawTable($image, array $rows, int $y, int $columns, int $bands,
        string $font, string $bold, int $ink, int $white, callable $draw): void
    {
        $width = (int) floor(760 / $columns);
        $center = static function (string $text, int $x, int $baseline, int $color) use ($image, $bold) {
            $box = imagettfbbox(15, 0, $bold, $text);
            imagettftext($image, 15, 0, $x - (int) round(($box[2] - $box[0]) / 2), $baseline, $color, $bold, $text);
        };
        for ($band = 0; $band < $bands; $band++) {
            $offset = $band * $columns;
            foreach ($rows as $row) {
                $cells = array_slice($row['data'], $offset, $columns);
                if ($row['heading'] !== '') {
                    $draw([$row['heading']], 40, $y + 33, 20, 28, $bold, $ink);
                    $center('N', 340, $y + 33, $ink);
                    foreach ($cells as $i => $_) {
                        $center('#' . ($offset + $i + 1), 400 + $i * $width + intdiv($width, 2), $y + 33, $ink);
                    }
                    $y += 52;
                }
                $middle = $y + intdiv($row['height'], 2);
                $draw($row['lines'], 40, $middle + 7 - 12 * (count($row['lines']) - 1), 16, 24, $font, $ink);
                $center((string) $row['total'], 340, $middle + 7, $ink);
                foreach ($cells as $i => $answer) {
                    $x = 400 + $i * $width;
                    $ratio = $answer['percent'] / 100;
                    // Зберігаємо контраст написів і для середніх значень.
                    $shade = $ratio < 0.6 ? $ratio * 0.72 : 0.4 + $ratio * 0.6;
                    $fill = imagecolorallocate($image, 242 - (int) round(219 * $shade),
                        248 - (int) round(172 * $shade), 245 - (int) round(196 * $shade));
                    imagefilledrectangle($image, $x, $y + 2, $x + $width - 5, $y + $row['height'] - 3, $fill);
                    $center(round($answer['percent'], 1) . '%', $x + intdiv($width, 2), $middle + 7,
                        $ratio >= 0.6 ? $white : $ink);
                }
                $y += $row['height'];
            }
        }
    }

    private static function save(Poll $poll, array $rows, string $domain): void
    {
        $font = Yii::getAlias('@frontend/web/fonts/arimo-regular.ttf');
        $bold = Yii::getAlias('@frontend/web/fonts/arimo-bold.ttf');
        $meta = $poll->getStaticMeta();
        $title = self::lines($meta['title'] ?: $poll->title . ' ' . Yii::t('main', 'опрос'), $bold, 27, 1100);
        $countries = ['US' => 'США', 'UA' => 'Україна', 'RU' => 'Росія', 'NO' => 'Норвегія', 'NZ' => 'Нова Зеландія'];
        $code = Yii::$app->params['domainCountryCodes'][$domain] ?? '';
        $countryName = Yii::t('poll', $countries[$code] ?? $code);
        $subtitle = self::lines(Yii::t('poll', 'Результати опитування: {country}', ['country' => $countryName]), $font, 17, 1100);
        $multiple = (bool) $poll->getAttribute('multiple_choice');
        if ($multiple) {
            $subtitle = array_merge($subtitle, self::lines(Yii::t('poll',
                'Можна вибрати кілька відповідей. У клітинках вказано частку учасників групи, які вибрали відповідь. N = кількість учасників.'
            ), $font, 16, 1100));
        }
        $y = 145 + count($title) * 40 + count($subtitle) * 28 + 20;
        $overall = $poll->getChartData();
        $participants = $overall[0]['participants'] ?? array_sum(array_column($overall, 'value'));
        $summary = Yii::t('poll', 'Загальні результати опитування · Учасників: {count}', ['count' => $participants]);
        $summaryY = $y;
        $legendY = $summaryY + 42;
        $y = $legendY;
        $legend = [];
        foreach ($overall as $answer) {
            $label = $answer['option'] . ' — ' . $answer['value'] . ' (' . round($answer['percent'], 1) . '%)';
            $legend[] = self::lines($label, $font, 18, 1040);
            $y += count(end($legend)) * 27 + 14;
        }
        $start = $y;
        // У широкій таблиці повторюємо групи для наступної серії стовпців.
        $bands = $multiple ? (int) ceil(count($poll->pollOptions) / 8) : 1;
        $columns = (int) ceil(count($poll->pollOptions) / $bands);
        $previousGroup = null;
        foreach ($rows as &$row) {
            $row['heading'] = $row['group'] !== $previousGroup ? $row['group'] : '';
            $previousGroup = $row['group'];
            if ($row['heading'] !== '') { $y += 52; }
            $row['lines'] = self::lines($row['name'], $font, 16, 245);
            $row['height'] = max($multiple ? 46 : 38, count($row['lines']) * 24 + 12);
            $y += $row['height'];
        }
        unset($row);
        $bandHeight = $y - $start;
        $axisY = $start + $bandHeight * $bands;
        $noteY = $axisY + (!$multiple && $rows ? 65 : 16);
        $note = self::lines(Yii::t('poll', 'Останнє оновлення: {date}', ['date' => gmdate('Y-m-d H:i') . ' UTC']), $font, 15, 1100);
        $height = $noteY + count($note) * 24 + 25;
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
        $logoPath = Yii::getAlias('@frontend/web/img/layout/logo.png');
        $logo = is_file($logoPath) ? imagecreatefrompng($logoPath) : false;
        imagefilledrectangle($image, 0, 0, 1199, 90, $ink);
        if ($logo) {
            imagecopyresampled($image, $logo, 40, 15, 0, 0, 184, 58, imagesx($logo), imagesy($logo));
            imagedestroy($logo);
        }
        $source = $domain . '/poll/' . (int) $poll->id;
        $sourceSize = 24;
        do {
            $box = imagettfbbox($sourceSize, 0, $bold, $source);
            if ($box[2] - $box[0] <= 850) { break; }
            $sourceSize--;
        } while ($sourceSize > 12);
        imagettftext($image, $sourceSize, 0, 1160 - ($box[2] - $box[0]), 56, $white, $bold, $source);
        $draw($title, 40, 145, 27, 40, $bold, $ink);
        $draw($subtitle, 40, 145 + count($title) * 40, 17, 28, $font, $muted);
        if ($multiple) {
            self::drawTable($image, $rows, $start, $columns, $bands, $font, $bold, $ink, $white, $draw);
        } else {
            $y = $start;
            foreach ($rows as $row) {
                if ($row['heading'] !== '') {
                    $draw([$row['heading']], 40, $y + 30, 20, 28, $bold, $ink);
                    $y += 52;
                }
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
            foreach ($rows ? [0, 25, 50, 75, 100] : [] as $percent) {
                $x = 310 + $percent * 8;
                imageline($image, $x, $axisY + 4, $x, $axisY + 10, $grid);
                imagettftext($image, 15, 0, $x - 12, $axisY + 33, $muted, $font, $percent . '%');
            }
        }
        $draw([$summary], 40, $summaryY, 20, 28, $bold, $ink);
        $y = $legendY;
        foreach ($legend as $i => $lines) {
            if ($multiple) {
                $draw(['#' . ($i + 1)], 40, $y, 16, 27, $bold, $ink);
            } else {
                imagefilledrectangle($image, 40, $y - 16, 60, $y + 4, $palette[$i]);
            }
            $draw($lines, $multiple ? 108 : 76, $y, 18, 27, $font, $ink);
            $y += count($lines) * 27 + 14;
        }
        $draw($note, 40, $noteY + 4, 15, 24, $font, $muted);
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
