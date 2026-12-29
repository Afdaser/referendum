<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\helpers\Console;
use common\models\Language;
use common\models\News;
use common\models\Tag;
use common\models\Poll;

class SitemapController extends Controller
{
    public static $subdomains= [];
    protected static $data = [];
    protected static $types = ['poll', 'tags', 'news'];
    protected static $protocol = 'https://';
    protected static $domen = SITE_DOMAIN;
    protected static $br = "\n";
    protected static $minimalDate = '2021-10-20';
    protected static $dir = '';

    public function actionIndex()
    {
        self::$dir = __DIR__ . '/../../';

        self::setSubdomains();

        $sitemap['tags'] = self::generateTag();
        $sitemap['poll'] = self::generatePoll();
        $sitemap['news'] = self::generateNews();
        $sitemap['indexes'] = self::generateIndexes();

        foreach (static::$subdomains as $langId => $subdomain) {
            if ($subdomain) {
                foreach (self::$types as $key) {
                    $filename = "sitemaps/{$subdomain}.{$key}.xml";
                    $target = self::$dir . $filename;
                    $xml = self::$data[$key]['xml'][$langId] ?? '';
                    // Записуємо лише непорожній XML, щоб не створювати зламані карти сайту.
                    if ($xml !== '') {
                        $tmp = $target . '.tmp';
                        file_put_contents($tmp, $xml);
                        rename($tmp, $target);
                        @chmod($target, 0644);
                    }
                }
                $filename = "sitemaps/{$subdomain}.index.xml";
                $target = self::$dir . $filename;
                $xml = self::$data['indexes']['xml'][$langId] ?? '';
                if ($xml !== '') {
                    $tmp = $target . '.tmp';
                    file_put_contents($tmp, $xml);
                    rename($tmp, $target);
                    @chmod($target, 0644);
                }

                self::$data['index']['links'] = [
                    self::$data['index']['dates'][$langId],
                ];
            }
        }
        self::generateIndex();
        echo "Generated successfully\n";
    }

    protected static function setSubdomains()
    {
        $langs = Language::find()->orderBy(['id' => SORT_ASC])->all();
        static::$subdomains[0] = '';
        foreach ($langs as $lang) {
            static::$subdomains[$lang->id] = $lang->name;
        }
    }

    public function generateIndex()
    {
        self::$data['index']['xml'] = '<?xml version="1.0" encoding="UTF-8"?>';
        self::$data['index']['xml'] .= self::$br . '<?xml-stylesheet type="text/xsl" href="//'.self::$domen.'/main-sitemap.xsl"?>';
        self::$data['index']['xml'] .= self::$br . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach (static::$subdomains as $langId => $subdomain) {
            if ($subdomain) {
                self::$data['index']['xml'] .= self::$br . '<sitemap>';
                self::$data['index']['xml'] .= self::$br . '<loc>'.self::$protocol."{$subdomain}.".self::$domen."/sitemap.xml".'</loc>';
                self::$data['index']['xml'] .= self::$br . '<lastmod>'.self::$data['index']['dates'][$langId].'</lastmod>';
                self::$data['index']['xml'] .= self::$br . '</sitemap>';
            }
        }
        self::$data['index']['xml'] .= self::$br . '</sitemapindex>';
        $filename = "sitemaps/index.xml";
        $target = self::$dir . $filename;
        $xml = self::$data['index']['xml'] ?? '';
        if ($xml !== '') {
            $tmp = $target . '.tmp';
            file_put_contents($tmp, $xml);
            rename($tmp, $target);
            @chmod($target, 0644);
        }
    }

    protected static function generateIndexes()
    {
        foreach (static::$subdomains as $langId => $subdomain) {
            if (!empty($subdomain)) {
                foreach (self::$types as $key) {
                    self::$data['indexes']['links'][$langId][] = [
                        'url' =>  self::$protocol."{$subdomain}.".self::$domen."/{$key}-sitemap.xml",
                        'lastmod' => !empty(self::$data[$key]['maxDates'][$langId]) ? self::$data[$key]['maxDates'][$langId] : self::$data[$key]['maxDate'],
                    ];
                }
            }
        }
        self::$data['index']['dates'] = array_fill_keys(array_keys(static::$subdomains), self::$minimalDate);
        self::$data['indexes']['xml'] = [];
        foreach (static::$subdomains as $langId => $subdomain) {
            if (!empty($subdomain)) {
                self::$data['indexes']['xml'][$langId] = '<?xml version="1.0" encoding="UTF-8"?>';
                self::$data['indexes']['xml'][$langId] .= self::$br . '<?xml-stylesheet type="text/xsl" href="//'.$subdomain.'.'.self::$domen.'/main-sitemap.xsl"?>';
                self::$data['indexes']['xml'][$langId] .= self::$br . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
                foreach (self::$data['indexes']['links'][$langId] as $item) {
                    self::$data['indexes']['xml'][$langId] .= self::$br . '<sitemap>';
                    self::$data['indexes']['xml'][$langId] .= self::$br . "<loc>{$item['url']}</loc>";
                    // Виводимо lastmod лише тоді, коли реально є інформація про дату оновлення.
                    if (!empty($item['lastmod'])) {
                        self::$data['indexes']['xml'][$langId] .= self::$br . "<lastmod>{$item['lastmod']}</lastmod>";
                        if(self::$data['index']['dates'][$langId] < $item['lastmod']){
                            self::$data['index']['dates'][$langId] = $item['lastmod'];
                        }
                    }
                    self::$data['indexes']['xml'][$langId] .= self::$br . '</sitemap>';
                }
                self::$data['indexes']['xml'][$langId] .= self::$br . '</sitemapindex>';
            }
        }
    }

    protected static function generatePoll()
    {
        $columns = ['p.id', 'p.poll_language_id', 'p.updated_at'];
        if (Poll::getTableSchema()->getColumn('public_number')) {
            $columns[] = 'p.public_number';
        }
        $list = Poll::find()
            // Беремо останню зміну самого опитування, без додаткових обчислень і перевірок.
            ->select($columns)
            ->from('poll p')
            ->published()
            ->orderBy(['p.updated_at' => SORT_DESC ])
            ->asArray()->all();

        self::$data['poll']['links'] = array_fill_keys(array_keys(static::$subdomains), []);
        self::$data['poll']['maxDate'] = null;

        foreach ($list as $item) {
            $date = date('Y-m-d', (int)$item['updated_at']);
            if (self::$data['poll']['maxDate'] === null || self::$data['poll']['maxDate'] < $date) {
                self::$data['poll']['maxDate'] = $date;
            }

            if ( empty(self::$data['poll']['maxDates'][$item['poll_language_id']]) || self::$data['poll']['maxDates'][$item['poll_language_id']] < $date) {
                self::$data['poll']['maxDates'][$item['poll_language_id']] = $date;
            }
            if(!empty($item['poll_language_id']) && !empty($item['id'])){
                self::$data['poll']['links'][$item['poll_language_id']][] = [
                    'url' => 'https://'.static::$subdomains[$item['poll_language_id']] . '.' . SITE_DOMAIN . '/poll/' . ($item['public_number'] ?? $item['id']),
                    'lastmod' => $date,
                    'changefreq' => 'weekly',
                    'priority' =>  '0.7',
                ];
            }
        }

        self::$data['poll']['xml'] = [];
        foreach (static::$subdomains as $id => $subdomain) {
            self::$data['poll']['xml'][$id] = '<?xml version="1.0" encoding="UTF-8"?>';
            self::$data['poll']['xml'][$id] .= self::$br . '<?xml-stylesheet type="text/xsl" href="//' . $subdomain . '.' . self::$domen . '/main-sitemap.xsl"?>';
            self::$data['poll']['xml'][$id] .= self::$br . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . self::$br;
        }

        foreach (self::$data['poll']['links'] as $langId => $items) {
            foreach ($items as $item) {
                self::$data['poll']['xml'][$langId] .= self::getUrlBlock($item['url'], $item['lastmod'], $item['changefreq'], $item['priority']);
            }
        }

        foreach (static::$subdomains as $id => $subdomain) {
            self::$data['poll']['xml'][$id] .= '</urlset>';
        }

        return self::$data['poll']['xml'];
    }

    protected static function generateTag()
    {
        $list = Tag::find()
            // Для тегів теж беремо тільки дату останньої зміни самого тегу.
            ->select(['t.id', 't.language_id', 't.name AS idt', 't.updated_at'])
            ->from('tag t')
            ->innerJoin('poll_tag p2t', 'p2t.tag_id = t.id')
            ->groupBy(['t.id', 't.language_id', 't.name'])
            ->orderBy(['t.updated_at' => SORT_DESC])
            ->asArray()->all();

        self::$data['tags']['links'] = array_fill_keys(array_keys(static::$subdomains), []);
        self::$data['tags']['maxDate'] = null;

        foreach ($list as $item) {
            $date = date('Y-m-d', (int)$item['updated_at']);

            if (self::$data['tags']['maxDate'] === null || self::$data['tags']['maxDate'] < $date) {
                self::$data['tags']['maxDate'] = $date;
            }

            if ( empty(self::$data['tags']['maxDates'][$item['language_id']]) || self::$data['tags']['maxDates'][$item['language_id']] < $date) {
                self::$data['tags']['maxDates'][$item['language_id']] = $date;
            }
            if(!empty($item['language_id']) && !empty($item['idt'])){
                // Формуємо канонічний slug тегу в нижньому регістрі для всіх піддоменів у sitemap.
                $tagSlug = Tag::normalizeTagSlug((string) $item['idt']);
                self::$data['tags']['links'][$item['language_id']][] = [
                    'url' => 'https://'.static::$subdomains[$item['language_id']] . '.' . SITE_DOMAIN . '/tag/' . rawurlencode($tagSlug),
                    'lastmod' => $date,
                    'changefreq' => 'weekly',
                    'priority' =>  '0.7',
                ];
            }
        }

        self::$data['tags']['xml'] = [];
        foreach (static::$subdomains as $id => $subdomain) {
            self::$data['tags']['xml'][$id] = '<?xml version="1.0" encoding="UTF-8"?>';
            self::$data['tags']['xml'][$id] .= self::$br . '<?xml-stylesheet type="text/xsl" href="//' . $subdomain . '.' . self::$domen . '/main-sitemap.xsl"?>';
            self::$data['tags']['xml'][$id] .= self::$br . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . self::$br;
        }

        foreach (self::$data['tags']['links'] as $langId => $items) {
            foreach ($items as $item) {
                self::$data['tags']['xml'][$langId] .= self::getUrlBlock($item['url'], $item['lastmod'], $item['changefreq'], $item['priority']);
            }
        }

        foreach (static::$subdomains as $id => $subdomain) {
            self::$data['tags']['xml'][$id] .= self::$br.'</urlset>';
        }

        return self::$data['tags']['xml'];
    }

    /**
     * Формує окрему карту опублікованих новин для кожного мовного піддомену.
     */
    protected static function generateNews()
    {
        $list = News::find()
            ->select(['n.slug', 'n.language_id', 'n.published_at', 'n.updated_at'])
            ->from(['n' => News::tableName()])
            ->where(['n.is_published' => 1])
            // Майбутні публікації не повинні з'являтися у sitemap раніше, ніж на сайті.
            ->andWhere(['<=', 'n.published_at', date('Y-m-d H:i:s')])
            ->orderBy(['n.updated_at' => SORT_DESC, 'n.published_at' => SORT_DESC])
            ->asArray()
            ->all();

        self::$data['news']['links'] = array_fill_keys(array_keys(static::$subdomains), []);
        self::$data['news']['maxDate'] = null;
        self::$data['news']['maxDates'] = [];

        foreach ($list as $item) {
            $languageId = (int) $item['language_id'];
            $slug = trim((string) $item['slug']);
            if ($languageId < 1 || $slug === '' || empty(static::$subdomains[$languageId])) {
                continue;
            }

            $publishedTimestamp = strtotime((string) $item['published_at']) ?: 0;
            $updatedTimestamp = (int) $item['updated_at'];
            $lastModifiedTimestamp = max($publishedTimestamp, $updatedTimestamp);
            $date = $lastModifiedTimestamp > 0 ? date('Y-m-d', $lastModifiedTimestamp) : null;

            if ($date !== null) {
                if (self::$data['news']['maxDate'] === null || self::$data['news']['maxDate'] < $date) {
                    self::$data['news']['maxDate'] = $date;
                }
                if (empty(self::$data['news']['maxDates'][$languageId]) || self::$data['news']['maxDates'][$languageId] < $date) {
                    self::$data['news']['maxDates'][$languageId] = $date;
                }
            }

            self::$data['news']['links'][$languageId][] = [
                'url' => self::$protocol . static::$subdomains[$languageId] . '.' . self::$domen . '/news/' . rawurlencode($slug),
                'lastmod' => $date,
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
        }

        self::$data['news']['xml'] = [];
        foreach (static::$subdomains as $id => $subdomain) {
            self::$data['news']['xml'][$id] = '<?xml version="1.0" encoding="UTF-8"?>';
            self::$data['news']['xml'][$id] .= self::$br . '<?xml-stylesheet type="text/xsl" href="//' . $subdomain . '.' . self::$domen . '/main-sitemap.xsl"?>';
            self::$data['news']['xml'][$id] .= self::$br . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . self::$br;
        }

        foreach (self::$data['news']['links'] as $languageId => $items) {
            foreach ($items as $item) {
                self::$data['news']['xml'][$languageId] .= self::getUrlBlock(
                    $item['url'],
                    $item['lastmod'],
                    $item['changefreq'],
                    $item['priority']
                );
            }
        }

        foreach (static::$subdomains as $id => $subdomain) {
            self::$data['news']['xml'][$id] .= self::$br . '</urlset>';
        }

        return self::$data['news']['xml'];
    }

    public static function getUrlBlock($url, $lastmod, $changefreq = 'monthly', $priority = 0.3)
    {
        // Генеруємо тег lastmod лише при наявності дати, аби не вводити Google в оману пустим значенням.
        $lastmodTag = '';
        if (!empty($lastmod)) {
            $lastmodTag = "<lastmod>$lastmod</lastmod>";
        }

        return "<url><loc>$url</loc>$lastmodTag<changefreq>$changefreq</changefreq><priority>$priority</priority></url>";
    }
}
