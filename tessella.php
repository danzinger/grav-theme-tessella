<?php
namespace Grav\Theme;

use Grav\Common\Data\Data;
use Grav\Common\Grav;
use Grav\Common\Language\LanguageCodes;
use Grav\Common\Page\Interfaces\PageInterface;
use Grav\Common\Page\Pages;
use Grav\Common\Theme;
use Grav\Common\Utils;
use Grav\Theme\Tessella\Mosaic;
use Grav\Theme\Tessella\Palette;
use RocketTheme\Toolbox\Event\Event;

require_once __DIR__ . '/classes/Mosaic.php';
require_once __DIR__ . '/classes/Palette.php';

class Tessella extends Theme
{
    /** Posts on a page: a big one on top and four rows of two */
    const POSTS = 9;

    /** @var array Places of pages among their siblings, by path of the parent */
    private $places = [];

    public static function getSubscribedEvents()
    {
        return [
            'onTwigInitialized' => ['onTwigInitialized', 0],
            'onAdminTwigTemplatePaths' => ['onAdminTwigTemplatePaths', 0],
            'onAdminCreatePageFrontmatter' => ['onAdminCreatePageFrontmatter', 0],
            'onAdminSave' => ['onAdminSave', 0]
        ];
    }

    /** Non-destructively copy bundled example pages when the Admin toggle is enabled. */
    public function onAdminSave(Event $event)
    {
        $object = $event['object'];
        $file = $object instanceof Data ? $object->file() : null;
        if (!$file || !Utils::endsWith(str_replace('\\', '/', $file->filename()), '/themes/tessella.yaml')) {
            return;
        }
        if (!$object->get('add_demo')) {
            return;
        }
        $object->set('add_demo', 0);
        $source = __DIR__ . '/_demo/pages';
        $target = $this->grav['locator']->findResource('page://', true, true);
        if (!is_dir($source) || !$target) {
            return;
        }
        foreach (scandir($source) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $from = $source . '/' . $entry;
            $to = rtrim($target, '/\\') . '/' . $entry;
            if (is_dir($from) && !file_exists($to)) {
                $this->copyDir($from, $to);
            }
        }
        $this->grav['cache']->clearCache('all');
    }

    private function copyDir(string $from, string $to): void
    {
        @mkdir($to, 0755, true);
        foreach (scandir($from) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $src = $from . '/' . $item;
            $dst = $to . '/' . $item;
            if (is_dir($src)) {
                $this->copyDir($src, $dst);
            } else {
                @copy($src, $dst);
            }
        }
    }

    /** The picture picker for looks and tiles in the admin of Grav 1.7. Grav 2 finds it in admin-next/fields. */
    public function onAdminTwigTemplatePaths($event)
    {
        $paths = $event['paths'];
        $paths[] = __DIR__ . '/admin/templates';
        $event['paths'] = $paths;
    }

    /** A new post gets its date. Without one it would move to the top of the blog with every change. */
    public function onAdminCreatePageFrontmatter($event)
    {
        $data = (array)$event['data'];
        $header = $event['header'];
        if (($data['template'] ?? $data['name'] ?? '') === 'item' && is_array($header) && empty($header['date'])) {
            $header['date'] = date('Y-m-d H:i');
            $event['header'] = $header;
        }
    }

    public function onTwigInitialized()
    {
        $twig = $this->grav['twig']->twig();
        $html = ['is_safe' => ['html']];
        $functions = [
            'mosaic' => $html, 'picture' => $html, 'text' => $html, 'head_css' => $html, 'chrome' => [], 'icon' => [], 't' => [],
            'lang' => [], 'site' => [], 'posts' => [], 'below' => [], 'parts' => [], 'album' => [],
            'cover' => [], 'tone' => [], 'date' => [], 'minutes' => [], 'excerpt' => [], 'topic_url' => []
        ];
        foreach ($functions as $name => $options) {
            $method = lcfirst(str_replace('_', '', ucwords($name, '_')));
            $twig->addFunction(new \Twig\TwigFunction('tessella_' . $name, [$this, $method], $options));
        }
    }

    // ---- Look ----------------------------------------------------------------------------------------------------

    public static function looks(): array
    {
        static $looks;

        return $looks ?: $looks = require __DIR__ . '/classes/looks.php';
    }

    /** The look of the site. A page can have one of its own. */
    private function look(): array
    {
        $looks = self::looks();
        $page = $this->grav['page'] ?? null;
        $own = $page instanceof PageInterface ? (string)($page->header()->look ?? '') : '';
        $name = isset($looks[$own]) ? $own : (string)$this->config->get('theme.look', 'lisbon');
        $name = isset($looks[$name]) ? $name : 'lisbon';
        $look = $looks[$name] + ['name' => $name];

        // Colours of one's own go on top of the look of the site
        foreach ($name === $own ? [] : (array)$this->config->get('theme.colors', []) as $key => $color) {
            $color = Palette::hex($color);
            if ($color && isset($look['colors'][$key])) {
                $look['colors'][$key] = $color;
                $mixed = $key === 'base' || $key === 'contrast';
            }
        }
        if (!empty($mixed)) {
            $look['colors']['surface'] = Palette::mix($look['colors']['base'], $look['colors']['contrast'], 0.1);
            $look['colors']['muted'] = Palette::mix($look['colors']['base'], $look['colors']['contrast'], 0.7);
        }

        return $look;
    }

    /** Effective appearance mode for this page: look, other, or auto. */
    private function scheme(): string
    {
        $page = $this->grav['page'] ?? null;
        $own = $page instanceof PageInterface ? (string)($page->header()->scheme ?? '') : '';
        $mode = in_array($own, ['look', 'other', 'auto'], true) ? $own : (string)$this->config->get('theme.scheme', 'look');

        return in_array($mode, ['look', 'other', 'auto'], true) ? $mode : 'look';
    }

    /** Nearest ancestor (or current page) configured as an independent mini-site. */
    private function miniSite(): ?PageInterface
    {
        $page = $this->grav['page'] ?? null;
        for ($p = $page; $p instanceof PageInterface && !$p->root(); $p = $p->parent()) {
            if (!empty($p->header()->mini_site)) {
                return $p;
            }
        }

        return null;
    }

    /** Base and alternate surface hex colors for mobile browser chrome */
    public function chrome(): array
    {
        $look = $this->look();
        $other = Palette::other($look['colors']);
        return [
            'own' => $look['colors']['base'],
            'other' => $other['base'],
            'scheme' => Palette::isLight($look['colors']) ? 'light' : 'dark',
            'mode' => $this->scheme()
        ];
    }

    public function headCss(): string
    {
        $look = $this->look();
        $own = Palette::css($look['colors']);
        $other = Palette::css(Palette::other($look['colors']));
        $scheme = $this->scheme();
        $fonts = '--font-heading:' . $look['heading']['font'] . ';--weight:' . $look['heading']['weight']
            . ';--spacing:' . $look['heading']['spacing'] . ';--line:' . $look['heading']['line']
            . ';--font-text:' . $look['text'] . ';--radius:' . $look['radius'] . ';';

        if ($scheme === 'other') {
            return ':root{' . $other . $fonts . '}'
                . ':root[data-scheme="own"]{' . $own . '}'
                . ':root[data-scheme="other"]{' . $other . '}';
        }

        $css = ':root{' . $own . $fonts . '}'
            . ':root[data-scheme="own"]{' . $own . '}'
            . ':root[data-scheme="other"]{' . $other . '}';
        if ($scheme === 'auto') {
            $device = Palette::isLight($look['colors']) ? 'dark' : 'light';
            $css .= '@media (prefers-color-scheme:' . $device . '){:root:not([data-scheme="own"]){' . $other . '}}';
        }

        return $css;
    }

    public function mosaic($words, array $options = []): string
    {
        return Mosaic::draw((string)$words, $options + [
            'set' => $this->look()['name'],
            'seed' => (int)$this->config->get('theme.seed', 0)
        ]);
    }

    /** The site's own mosaic for the browser tab */
    public function icon(): string
    {
        $look = $this->look();
        $colors = ['a' => $look['colors']['contrast'], 'b' => $look['colors']['surface']] + $look['colors'];

        return 'data:image/svg+xml,' . rawurlencode($this->mosaic($this->name(), [
            'cols' => 2, 'rows' => 2, 'large' => 0, 'tones' => 4, 'colors' => $colors
        ]));
    }

    /** What the picker in the admin needs to draw the looks with the name of the site */
    public static function kit(): string
    {
        $grav = Grav::instance();
        $looks = [];
        foreach (self::looks() as $name => $look) {
            $file = strtolower(str_replace(' ', '-', explode('"', $look['heading']['font'])[1]));
            $files = glob(__DIR__ . '/fonts/' . $file . '-latin-*-normal.woff2') ?: [];
            $files = array_filter($files, static function ($path) {
                return strpos($path, 'latin-ext') === false;
            });
            $looks[$name] = [
                'title' => $look['title'],
                'colors' => ['a' => $look['colors']['contrast'], 'b' => $look['colors']['surface']] + $look['colors'],
                'weight' => $look['heading']['weight'],
                'font' => $files ? Utils::url('themes://tessella/fonts/' . basename(reset($files))) : ''
            ];
        }

        return json_encode([
            'words' => (string)$grav['config']->get('site.title'),
            'looks' => $looks,
            'shapes' => Mosaic::SHAPES,
            'sets' => Mosaic::SETS
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** The looks for the page options */
    public static function lookNames(): array
    {
        return array_map(static function ($look) {
            return $look['title'];
        }, self::looks());
    }

    // ---- Site ----------------------------------------------------------------------------------------------------

    private function name(): string
    {
        $mini = $this->miniSite();
        if ($mini) {
            return trim((string)$mini->title()) ?: 'Grav';
        }

        return trim((string)$this->config->get('site.title')) ?: 'Grav';
    }

    public function lang(): array
    {
        $code = (string)($this->grav['language']->getLanguage() ?: $this->config->get('site.default_lang', 'en') ?: 'en');

        return ['code' => $code, 'dir' => LanguageCodes::isRtl($code) || in_array($code, ['ug', 'ckb'], true) ? 'rtl' : 'ltr'];
    }

    public function t(string $key): string
    {
        return (string)$this->grav['language']->translate('THEME_TESSELLA.' . $key, [$this->lang()['code'], 'en']);
    }

    private function home()
    {
        return $this->grav['pages']->find('/' . trim((string)Pages::getHomeRoute(), '/'));
    }

    /** Name, menu and topics */
    public function site(): array
    {
        $mini = $this->miniSite();
        if ($mini) {
            $current = $this->grav['page'] ?? null;
            $menu = [];
            if ($mini->template() === 'modular') {
                foreach ($mini->collection() as $module) {
                    if ($module->template() === 'modular/hero') {
                        continue;
                    }
                    $label = trim((string)$module->menu());
                    if ($label === '') {
                        continue;
                    }
                    $anchor = class_exists('\Grav\Common\Inflector')
                        ? \Grav\Common\Inflector::hyphenize($label)
                        : strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $label), '-'));
                    $base = $current && $current->path() === $mini->path() ? '' : $mini->url();
                    $menu[] = ['title' => $label, 'url' => $base . '#' . $anchor, 'active' => false, 'pages' => []];
                }
            } else {
                foreach ($mini->children()->visible() as $child) {
                    if ($child->published() && $child->template() !== 'item') {
                        $entry = $this->entry($child);
                        if ($entry) {
                            $menu[] = $entry;
                        }
                    }
                }
            }

            return ['name' => $this->name(), 'home' => $mini, 'menu' => $menu, 'topics' => [], 'mini' => true];
        }

        $home = $this->home();
        $menu = [];
        foreach ($this->grav['pages']->root()->children()->visible() as $child) {
            if (!$child->published() || $child->template() === 'item' || ($home && $child->path() === $home->path())) {
                continue;
            }
            $entry = $this->entry($child);
            if ($entry) {
                $menu[] = $entry;
            }
        }

        return ['name' => $this->name(), 'home' => $home, 'menu' => $menu, 'topics' => $this->topics(), 'mini' => false];
    }

    private function entry(PageInterface $page)
    {
        $pages = [];
        foreach ($page->children()->visible() as $child) {
            if ($child->published() && $child->template() !== 'item') {
                $sub = $this->entry($child);
                if ($sub) {
                    $pages[] = $sub;
                }
            }
        }
        // A folder without a page of its own leads to the first page in it
        $url = $page->routable() ? $page->url() : ($pages[0]['url'] ?? null);

        return $url === null ? null : [
            'title' => $page->menu(), 'url' => $url, 'active' => $page->active() || $page->activeChild(), 'pages' => $pages
        ];
    }

    /** The page that lists the posts about a topic: the blog above a post, or else the first page */
    public function topicUrl(string $topic, $post = null, string $kind = 'category'): string
    {
        $list = null;
        for ($page = $post; $page instanceof PageInterface && !$page->root(); $page = $page->parent()) {
            if ($page->template() === 'blog') {
                $list = $page;
                break;
            }
        }
        $list = $list ?: $this->home();

        return rtrim($list ? $list->url() : '', '/') . '/' . $kind . $this->config->get('system.param_sep', ':') . rawurlencode($topic);
    }

    private function topics(): array
    {
        $topics = [];
        foreach ($this->all('item', false) as $post) {
            foreach ((array)($post->taxonomy()['category'] ?? []) as $topic) {
                if (!isset($topics[$topic])) {
                    $topics[$topic] = $this->topicUrl((string)$topic, $post);
                }
            }
        }
        uksort($topics, 'strnatcasecmp');

        return $topics;
    }

    // ---- Posts ---------------------------------------------------------------------------------------------------

    /** All pages of a type, the newest first */
    private function all(string $type, bool $filtered = true)
    {
        return $this->grav['pages']->getCollection([
            'items' => ['@root.descendants' => ''],
            'filter' => ['type' => $type, 'published' => true, 'routable' => true],
            'order' => ['by' => 'date', 'dir' => 'desc'],
            'url_taxonomy_filters' => $filtered
        ], ['pagination' => false, 'event' => false]);
    }

    /** The posts of a blog, or all posts on the first page */
    public function posts(PageInterface $page): array
    {
        $limit = self::POSTS;
        if ($page->template() === 'blog') {
            $params = (array)($page->header()->content ?? []);
            $limit = (int)($params['limit'] ?? $limit) ?: 1000;
            $params = ['items' => $params['items'] ?? '@self.children', 'limit' => 0, 'pagination' => false] + $params
                + ['order' => ['by' => 'date', 'dir' => 'desc'], 'url_taxonomy_filters' => true];
            $found = $this->grav['pages']->getCollection($params, ['self' => $page, 'pagination' => false, 'event' => false]);
        } else {
            $found = $this->all('item');
        }

        $posts = [];
        foreach ($found as $post) {
            if ($post->routable() && $post->path() !== $page->path()) {
                $posts[] = $post;
            }
        }

        $topic = '';
        $kind = '';
        foreach ((array)$this->config->get('site.taxonomies') as $kind) {
            $topic = (string)$this->grav['uri']->param(rawurlencode((string)$kind));
            if ($topic !== '') {
                break;
            }
        }
        $count = max(1, (int)ceil(count($posts) / $limit));
        $current = min($count, max(1, (int)$this->grav['uri']->param('page')));

        $sep = $this->config->get('system.param_sep', ':');
        $url = rtrim($page->url(), '/') . ($topic !== '' ? '/' . $kind . $sep . rawurlencode($topic) : '');
        $links = [];
        for ($i = 1; $i <= $count; $i++) {
            $links[$i] = $i === 1 ? ($url ?: '/') : $url . '/page' . $sep . $i;
        }

        return [
            'posts' => array_slice($posts, ($current - 1) * $limit, $limit),
            'topic' => $topic,
            'current' => $current,
            'links' => $count > 1 ? $links : []
        ];
    }

    /** What stands as tiles below a page: more posts below a post, the pages in it below any other page */
    public function below(PageInterface $page): array
    {
        $below = [];
        if ($page->template() === 'item') {
            $siblings = $page->parent() ? $page->parent()->children()->published()->routable()->ofType('item')->order('date', 'desc') : [];
            foreach ($siblings as $post) {
                if ($post->path() !== $page->path() && count($below) < 4) {
                    $below[] = $post;
                }
            }

            return $below;
        }

        $home = $this->home();
        $is_home = $home && $home->path() === $page->path();
        $children = $is_home ? $this->grav['pages']->root()->children() : $page->children();
        foreach ($children->visible() as $child) {
            if ($child->published() && $child->routable() && !$child->isModule() && $child->path() !== $page->path()) {
                $below[] = $child;
            }
        }

        return $below;
    }

    /** One of five colours for each page. Pages that follow each other never have the same one. */
    public function tone(PageInterface $page): int
    {
        $parent = $page->parent();
        if (!$parent) {
            return 1;
        }
        $key = (string)$parent->path();
        if (!isset($this->places[$key])) {
            $order = [];
            foreach ($parent->children() as $child) {
                $order[$child->path()] = $child->template() === 'item' ? $child->date() : 0;
            }
            // The oldest first, so that a new post does not change the colours of the others
            asort($order);
            $this->places[$key] = array_flip(array_keys($order));
        }

        return (($this->places[$key][$page->path()] ?? 0) + 2) % 5;
    }

    public function date(PageInterface $page): string
    {
        $time = (int)$page->date();
        $format = $this->config->get('system.pages.dateformat.default');
        if ($format) {
            return date($format, $time);
        }
        if (class_exists('IntlDateFormatter')) {
            $date = \IntlDateFormatter::create($this->lang()['code'], \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, date_default_timezone_get());
            $text = $date ? $date->format($time) : '';
        }

        return !empty($text) ? $text : date('F j, Y', $time);
    }

    /** How long it takes to read */
    public function minutes(PageInterface $page): string
    {
        $text = html_entity_decode(strip_tags((string)$page->content()), ENT_QUOTES, 'UTF-8');
        // Chinese, Japanese and Tibetan are not written with spaces between the words
        $signs = preg_match_all('/[\p{Han}\p{Hiragana}\p{Katakana}\p{Tibetan}]/u', $text);
        $words = preg_match_all('/[^\s\p{Han}\p{Hiragana}\p{Katakana}\p{Tibetan}]+/u', $text);

        return sprintf($this->t('MINUTES'), max(1, (int)round($words / 220 + $signs / 450)));
    }

    /** The first words of a page */
    public function excerpt(PageInterface $page, int $length = 170): string
    {
        $html = preg_replace('~<(h[1-6]|pre|table|figcaption|style|script)\b.*?</\1>~is', ' ', (string)$page->content());
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('</p>', ' ', $html)), ENT_QUOTES, 'UTF-8')));
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        // Stop after a sentence if there is one, otherwise after a word
        $cut = mb_substr($text, 0, $length);
        if (preg_match('/^(.{60,}[.!?。！？।؟])(?:\s|$)/us', $cut, $match)) {
            return $match[1];
        }

        return rtrim(preg_replace('/\s+\S*$/u', '', $cut), ' ,;:–-') . '…';
    }

    // ---- Photos --------------------------------------------------------------------------------------------------

    /**
     * The photo of a page: the chosen one, or else the first one that is not in the text already.
     * With $any, for a list of pages, a photo from the text is fine too.
     */
    public function cover(PageInterface $page, bool $any = false)
    {
        $media = $page->getMedia();
        $chosen = $page->header()->hero_image ?? null;
        if (is_string($chosen) && $chosen !== '' && isset($media[$chosen])) {
            return $media[$chosen];
        }

        $images = $media->images();
        $text = (string)$page->rawMarkdown();
        foreach ($images as $name => $image) {
            if (strpos($text, (string)$name) === false && strpos($text, rawurlencode((string)$name)) === false) {
                return $image;
            }
        }

        return $any && $images ? reset($images) : null;
    }

    /** A photo in two sizes. The same files serve lists, tops and albums. */
    public function picture($image, string $sizes = '100vw', bool $first = false, $alt = null): string
    {
        $files = $this->files($image);
        $set = [];
        foreach ($files as $file) {
            $set[] = $file['url'] . ' ' . $file['width'] . 'w';
        }
        $file = end($files);

        return '<img src="' . $this->e($file['url']) . '"'
            . (count($set) > 1 ? ' srcset="' . $this->e(implode(', ', $set)) . '" sizes="' . $this->e($sizes) . '"' : '')
            . ($file['width'] ? ' width="' . $file['width'] . '" height="' . $file['height'] . '"' : '')
            . ' alt="' . $this->e($alt === null ? $this->caption($image) : $alt) . '"'
            . ($first ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
    }

    private function files($image): array
    {
        $width = (int)$image->get('width');
        $height = (int)$image->get('height');
        $files = [];
        if ($image->get('type') === 'image' && $width && $height) {
            foreach ([800, 1800] as $box) {
                if (max($width, $height) <= $box) {
                    break;
                }
                // Big photos take a moment. Each one gets its own time, so that a full album still opens.
                if (function_exists('set_time_limit')) {
                    @set_time_limit(60);
                }
                try {
                    $scale = $box / max($width, $height);
                    $files[] = [
                        'url' => $image->cropResize($box, $box)->quality(82)->url(),
                        'width' => (int)round($width * $scale), 'height' => (int)round($height * $scale)
                    ];
                } catch (\Throwable $e) {
                    break;
                }
            }
        }
        if (count($files) < 2) {
            $files[] = ['url' => $image->url(), 'width' => $width, 'height' => $height];
        }

        return $files;
    }

    private function caption($image): string
    {
        foreach (['caption', 'alt', 'alt_text', 'title'] as $key) {
            $text = $image->get($key);
            if (is_string($text) && trim($text) !== '') {
                return trim($text);
            }
        }

        return '';
    }

    /**
     * The photos of a page as rows of tiles: one big and four small ones, of which one is a mosaic.
     * The last rows are laid so that nothing stays empty.
     */
    public function album(PageInterface $page): array
    {
        $text = (string)$page->rawMarkdown();
        $photos = [];
        foreach ($page->getMedia()->images() as $name => $image) {
            if (strpos($text, (string)$name) === false) {
                $files = $this->files($image);
                $photos[] = ['image' => $image, 'url' => end($files)['url'], 'caption' => $this->caption($image), 'name' => trim(preg_replace('/[-_\s]+/', ' ', pathinfo((string)$name, PATHINFO_FILENAME)))];
            }
        }

        $tiles = [];
        $row = 0;
        while ($photos) {
            $left = count($photos);
            $group = $left === 1 ? ['wide'] : ($left === 2 ? ['big', 'big'] : ['big', 'small', 'small', 'small']);
            foreach ($group as $i => $size) {
                $photo = array_shift($photos);
                $tiles[] = ($photo ?: ['image' => null, 'words' => 'tile ' . count($tiles)]) + ['size' => $size, 'end' => $i === 0 && $row % 2 === 1 && $left > 2];
            }
            if ($left > 2) {
                array_splice($tiles, -1 - $row % 3, 0, [['image' => null, 'words' => $page->title() . $row, 'size' => 'small', 'end' => false]]);
            }
            $row++;
        }

        return $tiles;
    }

    // ---- Text ----------------------------------------------------------------------------------------------------

    /** The text of a page, with a row of tiles for each line (---) and tables that can be scrolled */
    public function text($html): string
    {
        $count = 0;
        $html = preg_replace_callback('~<hr\b[^>]*>~i', function () use (&$count) {
            return '<div class="strip" role="separator">' . $this->mosaic($this->name() . ($count++ ?: ''), [
                'cols' => 24, 'rows' => 1, 'large' => 0, 'moves' => true, 'fit' => 'xMinYMin slice'
            ]) . '</div>';
        }, (string)$html);

        $html = preg_replace('~<table\b.*?</table>~is', '<div class="scroll" tabindex="0">$0</div>', $html);

        return preg_replace('~<pre(?![^>]*\btabindex)(?=[\s>])~i', '<pre tabindex="0"', $html);
    }

    /**
     * Takes a text apart: its title, if it begins with one, what comes first, and a part for each heading
     */
    public function parts(PageInterface $page): array
    {
        $html = trim((string)$page->content());
        $parts = ['title' => '', 'subtitle' => '', 'text' => '', 'intro' => '', 'items' => []];
        if (preg_match('~^<h1\b[^>]*>(.*?)</h1>\s*~is', $html, $match)) {
            $parts['title'] = $match[1];
            $html = substr($html, strlen($match[0]));
            // Grav's own class for a title in two lines
            $classes = (string)($page->header()->body_classes ?? '');
            if (strpos($classes, 'title-h1h2') !== false && preg_match('~^<h2\b[^>]*>(.*?)</h2>\s*~is', $html, $match)) {
                $parts['subtitle'] = $match[1];
                $html = substr($html, strlen($match[0]));
            }
        }
        $parts['text'] = $parts['intro'] = $html;

        // Headings that are not inside of something else
        $boxes = 'blockquote|div|section|article|aside|details|ul|ol|table|figure|form|fieldset|dl';
        preg_match_all('~<(/?)(' . $boxes . ')\b[^>]*>|<h([1-6])\b([^>]*)>(.*?)</h\3>~is', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $depth = 0;
        $headings = [];
        foreach ($tags as $tag) {
            if (!empty($tag[3][0])) {
                if ($depth === 0) {
                    $headings[] = ['level' => (int)$tag[3][0], 'attributes' => $tag[4][0], 'title' => $tag[5][0], 'start' => $tag[0][1], 'end' => $tag[0][1] + strlen($tag[0][0])];
                }
            } else {
                $depth += $tag[1][0] === '/' ? -1 : 1;
            }
        }
        if ($headings) {
            $level = min(array_column($headings, 'level'));
            $headings = array_values(array_filter($headings, static function ($heading) use ($level) {
                return $heading['level'] === $level;
            }));
            $parts['intro'] = substr($html, 0, $headings[0]['start']);
            foreach ($headings as $i => $heading) {
                $end = $headings[$i + 1]['start'] ?? strlen($html);
                $parts['items'][] = $heading + ['html' => trim(substr($html, $heading['end'], $end - $heading['end']))];
            }
        }

        return $parts;
    }

    private function e($text): string
    {
        return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
