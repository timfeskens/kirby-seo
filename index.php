<?php

declare(strict_types=1);

use Kirby\Cms\Page;
use Kirby\Data\Json;
use Kirby\Data\Yaml;
use Kirby\Http\Response;
use Kirby\Panel\Controller\Dialog\FieldDialogController;
use TimFeskens\Seo\Endpoints;
use TimFeskens\Seo\Fields\AnalyticsField;
use TimFeskens\Seo\Fields\MetaSelectField;
use TimFeskens\Seo\Fields\MetaTextField;
use TimFeskens\Seo\Fields\MetaTextareaField;
use TimFeskens\Seo\Fields\MetaToggleField;
use TimFeskens\Seo\Fields\PreviewField;
use TimFeskens\Seo\GlobalSettings;
use TimFeskens\Seo\Integrations;
use TimFeskens\Seo\SearchConsole;
use TimFeskens\Seo\Seo;

// Manual installation is supported as well as Composer.
spl_autoload_register(static function (string $class): void {
    $prefix = 'TimFeskens\\Seo\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

$kirby6 = version_compare(Kirby::version(), '6.0.0', '>=');

$extensions = [
    'options' => [
        'canonicalBase' => null,
        'canonicalUrl' => null,
        'locale' => 'en_US',
        'description' => '',
        'sitemap' => true,
        'robots' => true,
        'schema' => null,
        'include' => null,
        'cache' => ['active' => true],
        'llms' => ['enabled' => false, 'include' => null, 'markdown' => null],
        'ai' => ['enabled' => false, 'source' => null, 'provider' => null],
        'indexnow' => ['enabled' => false, 'key' => null],
        'searchConsole' => ['credentials' => null, 'tokenPath' => null],
        'ahrefs' => ['enabled' => false, 'apiKey' => null, 'mode' => 'free'],
    ],
    'areas' => [
        'seo' => fn () => [
            'label' => 'SEO', 'icon' => 'search', 'link' => 'seo',
            'menu' => kirby()->user()?->isAdmin() === true,
            'dialogs' => $kirby6 ? [[
                'pattern' => 'seo/global/fields/ogimage/picker',
                'action' => static function (): FieldDialogController {
                    GlobalSettings::authorize();
                    return new FieldDialogController(GlobalSettings::fields()->get('ogimage'), 'picker');
                },
            ]] : [],
            'views' => [[
                'pattern' => 'seo',
                'action' => fn () => ['component' => 'timfeskens-global-seo-view', 'title' => 'Global SEO settings', 'props' => GlobalSettings::data()],
            ]],
        ],
        'search-console' => fn () => [
            'label' => 'Google Search Console', 'icon' => 'search', 'link' => 'search-console',
            'menu' => kirby()->user()?->isAdmin() === true && SearchConsole::configured(),
            'views' => [[
                'pattern' => 'search-console/(:num?)',
                'action' => fn ($days = '30') => ['component' => 'timfeskens-search-console-view', 'title' => 'Google Search Console', 'props' => ['report' => SearchConsole::report((int)$days)]],
            ]],
        ],
    ],
    'api' => ['routes' => [
        ['pattern' => 'seo/search-console/(:alpha)', 'method' => 'POST', 'action' => fn (string $action) => SearchConsole::manage($action)],
        ['pattern' => 'seo/global', 'method' => 'GET', 'action' => fn () => GlobalSettings::data()],
        ['pattern' => 'seo/global', 'method' => 'PATCH', 'action' => fn () => GlobalSettings::save((array)kirby()->request()->get('content', []))],
        ['pattern' => 'seo/global/fields/(:any)/(:all?)', 'method' => 'ALL', 'action' => function (string $field, ?string $path = null) {
            GlobalSettings::authorize();
            return $this->fieldApi(GlobalSettings::model(), $field, $path);
        }],
    ]],
    'snippets' => ['timfeskens-seo/meta' => __DIR__ . '/snippets/meta.php'],
    'blueprints' => [
        'tabs/seo-site' => __DIR__ . '/blueprints/tabs/site.yml',
        'tabs/seo-page' => __DIR__ . '/blueprints/tabs/page.yml',
        'fields/seo-robots' => __DIR__ . '/blueprints/fields/robots.yml',
        'fields/seo-robots-global' => __DIR__ . '/blueprints/fields/robots-global.yml',
        'sections/seo-search' => __DIR__ . '/blueprints/sections/search.yml',
        'sections/seo-social' => static function () use ($kirby6): array {
            $section = Yaml::read(__DIR__ . '/blueprints/sections/social.yml');
            if ($kirby6) {
                $section['fields']['ogImage']['type'] = 'filepicker';
            }
            return $section;
        },
        'sections/seo-robots' => __DIR__ . '/blueprints/sections/robots.yml',
        'sections/seo-robots-site' => __DIR__ . '/blueprints/sections/robots-site.yml',
        'sections/seo-profiles' => __DIR__ . '/blueprints/sections/profiles.yml',
        'sections/seo-previews' => __DIR__ . '/blueprints/sections/previews.yml',
    ],
    'pageMethods' => [
        'seo' => function (): array { return Seo::metadata($this); },
    ],
    'fields' => $kirby6 ? [
        'timfeskens-seo-template' => MetaTextField::class,
        'timfeskens-seo-analytics' => AnalyticsField::class,
        'timfeskens-seo-text' => MetaTextField::class,
        'timfeskens-seo-textarea' => MetaTextareaField::class,
        'timfeskens-seo-select' => MetaSelectField::class,
        'timfeskens-seo-toggle' => MetaToggleField::class,
        'timfeskens-seo-preview' => PreviewField::class,
    ] : require __DIR__ . '/src/Fields/legacy.php',
    'routes' => function (): array {
        $routes = [];
        if (SearchConsole::configured()) {
            $routes[] = ['pattern' => '__seo/gsc/callback', 'method' => 'GET', 'action' => fn () => SearchConsole::callback()];
        }
        if (Seo::option('sitemap', true)) {
            $routes[] = ['pattern' => 'sitemap.xml', 'action' => fn () => Endpoints::sitemap()];
            $routes[] = ['pattern' => 'sitemap.xsl', 'action' => fn () => Endpoints::sitemapStylesheet()];
            $routes[] = ['pattern' => 'sitemap', 'action' => fn () => go('sitemap.xml', 301)];
        }
        if (Seo::option('robots', true)) {
            $routes[] = ['pattern' => 'robots.txt', 'action' => fn () => Endpoints::robots()];
        }
        if (Seo::option('llms.enabled', false)) {
            $routes[] = ['pattern' => 'llms.txt', 'action' => fn () => Endpoints::llms()];
            $routes[] = ['pattern' => 'seo/markdown/(:all).md', 'action' => fn ($id) => Endpoints::markdown($id)];
        }
        if (Integrations::indexNowEnabled()) {
            $routes[] = ['pattern' => Integrations::key() . '.txt', 'action' => fn () => new Response(Integrations::key(), 'text/plain')];
        }
        return $routes;
    },
    'hooks' => [
        'page.update:after' => function (Page $newPage, Page $oldPage): void {
            Integrations::enqueue($oldPage);
            Integrations::enqueue($newPage);
        },
        'page.changeStatus:after' => function (Page $newPage, Page $oldPage): void {
            Integrations::enqueue($oldPage);
            Integrations::enqueue($newPage);
        },
        'page.changeSlug:after' => function (Page $newPage, Page $oldPage): void {
            Integrations::enqueue($oldPage);
            Integrations::enqueue($newPage);
        },
        'page.delete:before' => function (Page $page): void { Integrations::enqueue($page); },
    ],
];

if ($kirby6) {
    // Kirby 6 imports the module and stylesheet from the plugin root.
    Kirby::plugin('timfeskens/seo', $extensions, info: Json::read(__DIR__ . '/composer.json'), root: __DIR__ . '/panel');
} else {
    Kirby::plugin('timfeskens/seo', $extensions);
}
