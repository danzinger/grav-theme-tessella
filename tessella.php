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

    /** @var array Names for the opening of a post that this page already has */
    private $opening = [];

    /** @var PageInterface|false|null The page with the photo credits */
    private $credits;

    /** @var array Looks that are ready, by path of the page */
    private $drawn = [];

    public static function getSubscribedEvents()
    {
        return [
            'onTwigInitialized' => ['onTwigInitialized', 0],
            'onAdminTwigTemplatePaths' => ['onAdminTwigTemplatePaths', 0],
            'onAdminCreatePageFrontmatter' => ['onAdminCreatePageFrontmatter', 0],
            'onAdminSave' => ['onAdminSave', 0],
            'onSimpleSearchCollection' => ['onSimpleSearchCollection', 0]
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
            'lang' => [], 'site' => [], 'posts' => [], 'below' => [], 'parts' => [], 'album' => [], 'wall' => [], 'styles' => [],
            'cover' => [], 'tone' => [], 'date' => [], 'minutes' => [], 'excerpt' => [], 'topic_url' => [], 'sign' => $html,
            'colors' => $html, 'media' => [], 'link' => [], 'line' => $html, 'scene' => $html, 'letters' => [], 'credits' => [], 'first' => [], 'opens' => $html, 'search_url' => [], 'topics_of' => []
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

    /** A field of this page. The pages of a mini site also have what stands above them in it. */
    private function own(string $field)
    {
        $page = $this->grav['page'] ?? null;
        if (!$page instanceof PageInterface) {
            return null;
        }
        $mini = $this->miniSite();
        $all = [];
        for ($p = $page; $p instanceof PageInterface && !$p->root(); $p = $p->parent()) {
            $value = $p->header()->{$field} ?? null;
            if (is_array($value)) {
                $all += $value;
            } elseif ($value !== null && $value !== '') {
                return $value;
            }
            if (!$mini || $p->path() === $mini->path()) {
                break;
            }
        }

        return $all ?: null;
    }

    /** The look of the site. A page can have one of its own. */
    private function look(): array
    {
        $page = $this->grav['page'] ?? null;
        $key = $page instanceof PageInterface ? (string)$page->path() : '';
        if (isset($this->drawn[$key])) {
            return $this->drawn[$key];
        }
        $looks = self::looks();
        $own = (string)$this->own('look');
        $name = isset($looks[$own]) ? $own : (string)$this->config->get('theme.look', 'lisbon');
        $name = isset($looks[$name]) ? $name : 'lisbon';
        $look = $looks[$name] + ['name' => $name];
        $headings = (string)$this->own('headings');
        if (isset($looks[$headings])) {
            $look['heading'] = $looks[$headings]['heading'];
        }

        // Colours of one's own go on top of the look of the site
        if ($name !== $own) {
            $look['colors'] = $this->paint($look['colors'], (array)$this->config->get('theme.colors', []));
        }
        $look['colors'] = $this->paint($look['colors'], (array)$this->own('colors'));
        $look['other'] = $this->paint(Palette::other($look['colors']), (array)$this->own('colors_other'));

        return $this->drawn[$key] = $look;
    }

    /** Puts colours of one's own on top of others */
    private function paint(array $colors, array $own): array
    {
        $mixed = false;
        foreach ($own as $key => $color) {
            $color = Palette::hex($color);
            if ($color && isset($colors[$key])) {
                $colors[$key] = $color;
                $mixed = $mixed || $key === 'base' || $key === 'contrast';
            }
        }
        if ($mixed) {
            foreach (['surface' => 0.1, 'muted' => 0.7] as $key => $share) {
                $colors[$key] = Palette::hex($own[$key] ?? '') ?: Palette::mix($colors['base'], $colors['contrast'], $share);
            }
        }

        return $colors;
    }

    /** The colours of a part of a page, for its style attribute */
    public function colors(PageInterface $page): string
    {
        $own = (array)($page->header()->colors ?? []);
        if (!$own) {
            return '';
        }
        $colors = $this->paint($this->look()['colors'], $own);
        $css = '';
        foreach (['1', '2', '3', '4'] as $i) {
            $css .= '--color-' . $i . ':' . $colors[$i] . ';--ink-' . $i . ':' . Palette::ink($colors[$i], [$colors['contrast'], $colors['base']]) . ';';
        }

        return $css;
    }

    /** Effective appearance mode for this page: look, other, or auto. */
    private function scheme(): string
    {
        $own = (string)$this->own('scheme');
        $mode = in_array($own, ['look', 'other', 'auto'], true) ? $own : (string)$this->config->get('theme.scheme', 'look');

        return in_array($mode, ['look', 'other', 'auto'], true) ? $mode : 'look';
    }

    /** Nearest ancestor (or current page) configured as an independent mini-site. */
    private function miniSite(?PageInterface $page = null): ?PageInterface
    {
        $page = $page ?: $this->grav['page'] ?? null;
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
        $other = $look['other'];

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
        $other = Palette::css($look['other']);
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
            $pages = [];
            foreach ($mini->children()->visible() as $child) {
                $header = $child->header();
                if ($child->published() && !$child->isModule() && ($child->template() !== 'item' || !empty($header->menu))) {
                    $pages[] = $child;
                }
            }
            if (!$pages && $mini->template() === 'modular') {
                foreach ($mini->collection() as $module) {
                    if ($module->template() === 'modular/hero') {
                        continue;
                    }
                    $label = ($module->header()->menu ?? null) === '' ? '' : trim((string)$module->menu());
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
                foreach ($pages as $child) {
                    $entry = $this->entry($child);
                    if ($entry) {
                        $menu[] = $entry;
                    }
                }
            }
            $header = $mini->header();

            return [
                'name' => $this->name(), 'home' => $mini, 'menu' => $menu, 'topics' => $this->topics($mini), 'mini' => true,
                'footer' => (string)($header->footer ?? ''), 'search' => $this->searchPage() !== null
            ];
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

        return [
            'name' => $this->name(), 'home' => $home, 'menu' => $menu, 'topics' => $this->topics(), 'mini' => false,
            'footer' => (string)$this->config->get('theme.footer', ''), 'search' => true
        ];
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
        $list = $list ?: ($post ? $this->miniSite($post) : null) ?: $this->home();

        return rtrim($list ? $list->url() : '', '/') . '/' . $kind . $this->config->get('system.param_sep', ':') . rawurlencode($topic);
    }

    private function topics(?PageInterface $mini = null): array
    {
        $topics = [];
        foreach ($mini ? $this->inside($mini) : $this->all('item', false) as $post) {
            if (!$mini && $this->miniSite($post)) {
                continue;
            }
            foreach ((array)($post->taxonomy()['category'] ?? []) as $topic) {
                if (!isset($topics[$topic])) {
                    $topics[$topic] = $this->topicUrl((string)$topic, $post);
                }
            }
        }
        uksort($topics, 'strnatcasecmp');

        return $topics;
    }

    /** The page with the search results of a mini site */
    private function searchPage(): ?PageInterface
    {
        $mini = $this->miniSite();
        foreach ($mini ? $mini->children() : [] as $page) {
            if ($page->template() === 'simplesearch_results' && $page->published()) {
                return $page;
            }
        }

        return null;
    }

    public function searchUrl(): string
    {
        $page = $this->searchPage();

        return $page ? $page->url() : rtrim((string)$this->grav['base_url'], '/') . '/' . trim((string)$this->config->get('plugins.simplesearch.route', '/search'), '/');
    }

    /** A search stays in the site it was started in */
    public function onSimpleSearchCollection($event)
    {
        $mini = $this->miniSite();
        $found = $event['collection'];
        foreach (iterator_to_array($found) as $page) {
            $site = $this->miniSite($page);
            if (($site ? $site->path() : '') !== ($mini ? $mini->path() : '') || $page->template() === 'simplesearch_results') {
                $found->remove($page);
            }
        }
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

    /** All posts below a page, the newest first */
    private function inside(PageInterface $page): array
    {
        $posts = [];
        foreach ($page->children()->published() as $child) {
            if ($child->template() === 'item') {
                if ($child->routable()) {
                    $posts[] = $child;
                }
            } elseif (!$child->isModule()) {
                $posts = array_merge($posts, $this->inside($child));
            }
        }
        usort($posts, static function ($a, $b) {
            return $b->date() <=> $a->date();
        });

        return $posts;
    }

    /** The pages of the module "posts": from a blog, a topic, or the site it stands in */
    public function wall(PageInterface $module): array
    {
        $header = $module->header();
        $from = (string)($header->from ?? '');
        $page = $from !== '' ? $this->grav['pages']->find($from) : ($this->miniSite($module) ?: $this->grav['pages']->root());
        if (!$page) {
            return [];
        }
        $posts = $page->template() === 'blog' ? $this->posts($page, true)['posts'] : $this->inside($page);
        $topic = (string)($header->topic ?? '');
        if ($topic !== '') {
            $posts = array_filter($posts, static function ($post) use ($topic) {
                return in_array($topic, (array)($post->taxonomy()['category'] ?? []), true);
            });
        }
        $posts = array_values($posts);

        return array_slice(empty($header->reverse) ? $posts : array_reverse($posts), max(0, (int)($header->skip ?? 0)), (int)($header->limit ?? 0) ?: self::POSTS);
    }

    /** The posts of a blog, or all posts on the first page */
    public function posts(PageInterface $page, bool $all = false): array
    {
        $limit = self::POSTS;
        if ($page->template() === 'blog') {
            $params = (array)($page->header()->content ?? []);
            $limit = $all ? 1000 : ((int)($params['limit'] ?? $limit) ?: 1000);
            $params = ['items' => $params['items'] ?? '@self.children', 'limit' => 0, 'pagination' => false] + $params
                + ['order' => ['by' => 'date', 'dir' => 'desc']];
            $params['url_taxonomy_filters'] = !$all;
            $found = $this->grav['pages']->getCollection($params, ['self' => $page, 'pagination' => false, 'event' => false]);
        } else {
            $found = $this->all('item');
        }

        // The posts of a mini site stay in it
        $site = $this->miniSite($page);
        $posts = [];
        foreach ($found as $post) {
            if ($post->routable() && $post->path() !== $page->path()) {
                $mini = $this->miniSite($post);
                if (($mini ? $mini->path() : '') === ($site ? $site->path() : '')) {
                    $posts[] = $post;
                }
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
            // Where the posts have an order of their own, the next ones follow
            $blog = $page->parent();
            $order = $blog ? ($blog->header()->content['order']['by'] ?? 'date') : 'date';
            if ($order !== 'date') {
                $posts = $this->posts($blog, true)['posts'];
                $paths = array_map(static function ($post) {
                    return $post->path();
                }, $posts);
                $place = (int)array_search($page->path(), $paths, true);
                $next = array_merge(array_slice($posts, $place + 1), array_slice($posts, 0, $place));

                return array_slice($next, 0, 4);
            }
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
        $own = $page->header()->tone ?? null;
        if (is_numeric($own)) {
            return min(4, max(0, (int)$own));
        }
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

    /** What stands below the title of a post instead of topic and date */
    public function line(PageInterface $page): string
    {
        return $this->e($page->header()->line ?? '');
    }

    /** The first words of a page, or its own field "excerpt" */
    public function excerpt(PageInterface $page, int $length = 170): string
    {
        $own = trim((string)($page->header()->excerpt ?? ''));
        if ($own !== '') {
            return $own;
        }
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
    public function picture($image, string $sizes = '100vw', bool $first = false, $alt = null, array $boxes = [800, 1800]): string
    {
        $files = $this->files($image, $boxes);
        $file = end($files);

        return '<img src="' . $this->e($file['url']) . '"'
            . (count($files) > 1 ? ' srcset="' . $this->e($this->set($files)) . '" sizes="' . $this->e($sizes) . '"' : '')
            . ($file['width'] ? ' width="' . $file['width'] . '" height="' . $file['height'] . '"' : '')
            . ' alt="' . $this->e($alt === null ? $this->caption($image, ['alt', 'alt_text', 'caption', 'title']) : $alt) . '"'
            . ($first ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
    }

    private function set(array $files): string
    {
        return implode(', ', array_map(static function ($file) {
            return $file['url'] . ' ' . $file['width'] . 'w';
        }, $files));
    }

    /** A photo as large as the screen, with another one for phones */
    public function scene($wide, $phone = null, string $class = '', bool $first = false): string
    {
        $source = $phone ? '<source media="(max-width: 599px)" srcset="' . $this->e($this->set($this->files($phone))) . '" sizes="100vw">' : '';

        return '<picture class="scene-photo' . ($class ? ' ' . $class : '') . '">' . $source
            . $this->picture($wide, '100vw', $first, null, [800, 1800, 2880]) . '</picture>';
    }

    /** A photo of a page by its name */
    public function media($page, $name)
    {
        $page = is_string($page) ? $this->grav['pages']->find($page) : $page;
        if (!$page instanceof PageInterface || !is_string($name) || $name === '') {
            return null;
        }

        return $page->getMedia()->images()[$name] ?? null;
    }

    /** The page that says who took the photos: the one of type "credits" in the same site */
    private function creditsPage(): ?PageInterface
    {
        if ($this->credits === null) {
            $mini = $this->miniSite();
            $this->credits = false;
            foreach ($this->grav['pages']->all()->ofType('credits') as $page) {
                $site = $this->miniSite($page);
                if ($page->published() && ($site ? $site->path() : '') === ($mini ? $mini->path() : '')) {
                    $this->credits = $page;
                    break;
                }
            }
        }

        return $this->credits ?: null;
    }

    /** Who took a photo, and where that is said */
    private function credit($image): array
    {
        $name = $image ? trim((string)$image->get('credit')) : '';
        if ($name === '') {
            return ['name' => '', 'url' => '', 'free' => true];
        }
        $page = $this->creditsPage();
        $licence = trim((string)$image->get('licence'));

        return [
            'name' => $name . ($licence !== '' ? ', ' . $licence : ''),
            'free' => (bool)preg_match('/public domain|cc0/i', $licence),
            'url' => $page ? $page->url() . '#' . $this->anchor($image) : (string)$image->get('source')
        ];
    }

    private function anchor($image): string
    {
        // Two crops of one photo have one entry
        $name = trim((string)$image->get('original')) ?: pathinfo((string)$image->get('filename'), PATHINFO_FILENAME);

        return trim((string)preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower($name)), '-');
    }

    /** A small sign on a photo that leads to the one who took it */
    public function sign($image): string
    {
        $credit = $this->credit($image);

        return $credit['free'] || !$credit['url'] ? '' : '<a class="sign" href="' . $this->e($credit['url']) . '" aria-label="© ' . $this->e($credit['name']) . '">©</a>';
    }

    /** All photos of a site that somebody is named for */
    public function credits(PageInterface $page): array
    {
        $mini = $this->miniSite($page);
        $list = [];
        foreach ($this->grav['pages']->all() as $other) {
            $site = $this->miniSite($other);
            if (!$other->published() || ($site ? $site->path() : '') !== ($mini ? $mini->path() : '')) {
                continue;
            }
            foreach ($other->getMedia()->images() as $image) {
                $anchor = $this->anchor($image);
                if (!isset($list[$anchor]) && trim((string)$image->get('credit')) !== '') {
                    $list[$anchor] = ['image' => $image, 'anchor' => $anchor];
                }
            }
        }

        return array_values($list);
    }

    private function files($image, array $boxes = [800, 1800]): array
    {
        $width = (int)$image->get('width');
        $height = (int)$image->get('height');
        $files = [];
        if ($image->get('type') === 'image' && $width && $height) {
            foreach ($boxes as $box) {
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
        if (count($files) < count($boxes)) {
            $files[] = ['url' => $image->url(), 'width' => $width, 'height' => $height];
        }

        return $files;
    }

    private function caption($image, array $keys = ['caption', 'alt', 'alt_text', 'title']): string
    {
        foreach ($keys as $key) {
            $text = $image->get($key);
            if (is_string($text) && trim($text) !== '') {
                return trim($text);
            }
        }

        return '';
    }

    /** The photos of an album: the ones on the page, the ones it names, or the ones of all posts below another page */
    private function photos(PageInterface $page): array
    {
        $header = $page->header();
        $photos = [];
        $add = function ($image, $name, array $more = []) use (&$photos) {
            $files = $this->files($image);
            $credit = $this->credit($image);
            $photos[] = $more + [
                'image' => $image, 'url' => end($files)['url'], 'caption' => $this->caption($image), 'topic' => '', 'leads' => false,
                'credit' => ($credit['free'] ? '' : '© ') . $credit['name'], 'credit_url' => $credit['url'],
                'name' => trim(preg_replace('/[-_\s]+/', ' ', pathinfo((string)$name, PATHINFO_FILENAME)))
            ];
        };
        foreach ((array)($header->photos ?? []) as $photo) {
            $other = empty($photo['page']) ? $page : $this->grav['pages']->find((string)$photo['page']);
            $image = $other ? ($this->media($other, $photo['image'] ?? '') ?: $this->cover($other, true)) : null;
            if ($image) {
                $add($image, $photo['image'] ?? '', $other === $page ? [] : ['url' => $other->url(), 'name' => $other->title(), 'leads' => true]);
            }
        }
        $from = (string)($header->from ?? '');
        $from = $from !== '' ? $this->grav['pages']->find($from) : null;
        foreach ($from ? $this->inside($from) : [] as $post) {
            foreach ($post->getMedia()->images() as $name => $image) {
                $add($image, $name, ['topic' => $post->parent() ? $post->parent()->menu() : '']);
            }
        }
        if (!$photos) {
            $text = (string)$page->rawMarkdown();
            foreach ($page->getMedia()->images() as $name => $image) {
                if (strpos($text, (string)$name) === false) {
                    $add($image, $name, ['topic' => (string)$image->get('topic')]);
                }
            }
        }

        return $photos;
    }

    /** What an album can be filtered by, in the order of the menu */
    public function topicsOf(PageInterface $page, array $album): array
    {
        $topics = array_values(array_unique(array_filter(array_column($album, 'topic'))));
        $from = $this->grav['pages']->find((string)($page->header()->from ?? ''));
        $order = [];
        foreach ($from && isset($page->header()->from) ? $from->children()->visible() : [] as $child) {
            $order[] = $child->menu();
        }

        return array_values(array_unique(array_merge(array_intersect($order, $topics), $topics)));
    }

    /**
     * The photos of a page as rows of tiles: one big and four small ones, of which one is a mosaic.
     * The last rows are laid so that nothing stays empty.
     */
    public function album(PageInterface $page): array
    {
        $photos = $this->photos($page);
        $header = $page->header();
        if (($header->layout ?? '') === 'row' || !empty($header->filter)) {
            return array_map(static function ($photo, $i) use ($header) {
                return $photo + ['size' => !empty($header->filter) && $i % 9 === 0 ? 'big' : 'small', 'end' => false];
            }, $photos, array_keys($photos));
        }

        $mosaic = ($header->mosaic ?? true) !== false;
        $end = !empty($header->big_at_end);
        $tiles = [];
        $row = 0;
        while ($photos) {
            $left = count($photos);
            $group = $left === 1 ? ['wide'] : ($left === 2 ? ['big', 'big'] : array_merge(['big', 'small', 'small', 'small'], $mosaic || $left === 4 ? [] : ['small']));
            foreach ($group as $i => $size) {
                $photo = array_shift($photos);
                $tiles[] = ($photo ?: ['image' => null, 'words' => 'tile ' . count($tiles)]) + ['size' => $size, 'end' => $i === 0 && $row % 2 === ($end ? 0 : 1) && $left > 2];
            }
            if ($left > 2 && count($group) < 5) {
                array_splice($tiles, -1 - $row % 3, 0, [['image' => null, 'words' => $page->title() . $row, 'size' => 'small', 'end' => false]]);
            }
            $row++;
        }

        return $tiles;
    }

    // ---- Text ----------------------------------------------------------------------------------------------------

    /** The text of a page: photos in the right size, a row of tiles for each line (---) and tables that can be scrolled */
    public function text($html, $page = null): string
    {
        $html = $this->figures((string)$html, $page instanceof PageInterface ? $page : $this->grav['page'] ?? null);
        $count = 0;
        $html = preg_replace_callback('~<hr\b[^>]*>~i', function () use (&$count) {
            return '<div class="strip" role="separator">' . $this->mosaic($this->name() . ($count++ ?: ''), [
                'cols' => 24, 'rows' => 1, 'large' => 0, 'moves' => true, 'fit' => 'xMinYMin slice'
            ]) . '</div>';
        }, (string)$html);

        $html = preg_replace('~<table\b.*?</table>~is', '<div class="scroll" tabindex="0">$0</div>', $html);

        return preg_replace('~<pre(?![^>]*\btabindex)(?=[\s>])~i', '<pre tabindex="0"', $html);
    }

    /** A photo on a line of its own opens large and has its title below it. Two on one line stand side by side. */
    private function figures(string $html, $page): string
    {
        $media = $page instanceof PageInterface ? $page->getMedia()->images() : [];
        if (!$media || stripos($html, '<img') === false) {
            return $html;
        }

        return preg_replace_callback('~<p>((?:\s|<br\s*/?>|<img\b[^>]*>)+)</p>~i', function ($match) use ($media) {
            preg_match_all('~<img\b[^>]*>~i', $match[1], $tags);
            $pair = count($tags[0]) > 1;
            $figures = '';
            $class = '';
            foreach ($tags[0] as $tag) {
                $get = static function (string $name) use ($tag): string {
                    return preg_match('~\s' . $name . '="([^"]*)"~i', $tag, $found) ? html_entity_decode($found[1], ENT_QUOTES, 'UTF-8') : '';
                };
                $image = $media[basename(rawurldecode((string)strtok($get('src'), '?#')))] ?? null;
                if (!$image) {
                    return $match[0];
                }
                $class = $class ?: $get('class');
                $wide = preg_match('~\b(wide|full)\b~', $class) || $pair;
                $files = $this->files($image);
                $credit = $this->credit($image);
                $caption = $get('title');
                $figures .= '<figure' . ($class && !$pair ? ' class="' . $this->e($class) . '"' : '') . '>'
                    . '<a class="photo" href="' . $this->e(end($files)['url']) . '" data-caption="' . $this->e($caption ?: $get('alt')) . '"'
                    . ' data-credit="' . $this->e(($credit['free'] ? '' : '© ') . $credit['name']) . '" data-credit-url="' . $this->e($credit['url']) . '">'
                    . $this->picture($image, $wide && !$pair ? '100vw' : '(min-width: 760px) 42rem, 100vw', false, $get('alt') ?: null) . '</a>' . $this->sign($image)
                    . ($caption !== '' ? '<figcaption>' . $this->e($caption) . '</figcaption>' : '') . '</figure>';
            }

            return $pair ? '<div class="pair ' . $this->e($class ?: 'wide') . '">' . $figures . '</div>' : $figures;
        }, $html);
    }

    /** The longest line of a title, for words as wide as the screen */
    public function letters($title): int
    {
        $lines = preg_split('~<br\s*/?>|\n~i', (string)$title);

        return max(3, ...array_map(static function ($line) {
            return mb_strlen(trim(html_entity_decode(strip_tags($line), ENT_QUOTES, 'UTF-8')));
        }, $lines));
    }

    /** An address in a module: a page of this site, a place on this page, or anything else */
    public function link($url): string
    {
        $url = trim((string)$url);
        if ($url !== '' && $url[0] === '/') {
            $parts = explode('#', $url, 2);
            $page = $this->grav['pages']->find($parts[0]);

            return ($page ? $page->url() : (string)Utils::url($parts[0])) . (isset($parts[1]) ? '#' . $parts[1] : '');
        }

        return $url;
    }

    /** A post opens out of its tile. The name for that may stand on a page only once. */
    public function opens(PageInterface $page): string
    {
        $name = 'cover-' . substr(md5((string)$page->id()), 0, 10);
        if (isset($this->opening[$name])) {
            return '';
        }
        $this->opening[$name] = true;

        return ' style="view-transition-name: ' . $name . '"';
    }

    /** The first module of a page carries its title */
    public function first(PageInterface $module): bool
    {
        $page = $module->parent();
        foreach ($page ? $page->collection() : [] as $first) {
            return $first->path() === $module->path();
        }

        return true;
    }

    /** The style sheets in the folder of a mini site */
    public function styles(): array
    {
        $mini = $this->miniSite();
        $locator = $this->grav['locator'];
        $pages = (string)$locator->findResource('page://', true);
        if (!$mini || strpos($mini->path(), $pages) !== 0) {
            return [];
        }
        $folder = $locator->findResource('page://', false) . substr($mini->path(), strlen($pages));

        return array_map(static function ($file) use ($folder) {
            return $folder . '/' . basename($file);
        }, glob($mini->path() . '/*.css') ?: []);
    }

    /**
     * Takes a text apart: its title, if it begins with one, what comes first, and a part for each heading
     */
    public function parts(PageInterface $page): array
    {
        $html = trim((string)$page->content());
        $parts = ['title' => '', 'subtitle' => '', 'text' => '', 'intro' => '', 'items' => []];
        // A module further down begins with a smaller heading
        $level = $page->isModule() ? '[1-3]' : '1';
        if (preg_match('~^<h(' . $level . ')\b[^>]*>(.*?)</h\1>\s*~is', $html, $match)) {
            $parts['title'] = $match[2];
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
