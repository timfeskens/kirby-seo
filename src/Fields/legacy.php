<?php

declare(strict_types=1);

use Kirby\Cms\Page;
use TimFeskens\Seo\Analytics;
use TimFeskens\Seo\Integrations;
use TimFeskens\Seo\Preview;
use TimFeskens\Seo\SearchConsole;
use TimFeskens\Seo\Seo;

return [
    'timfeskens-seo-template' => [
        'extends' => 'text',
        'save' => function ($value) { return Preview::stored($this->model(), $this->name(), $value); },
        'computed' => [
            'default' => function () { return Preview::default($this->model(), $this->name()); },
            'placeholder' => function () { return Preview::default($this->model(), $this->name()); },
            'value' => function () { return $this->value !== '' && $this->value !== null ? $this->value : Preview::default($this->model(), $this->name()); },
        ],
    ],
    'timfeskens-seo-analytics' => [
        'save' => false,
        'computed' => [
            'providers' => fn (): array => Analytics::providers(),
        ],
        'api' => function (): array {
            $model = $this->model();
            return [
                ['pattern' => 'data/(:alpha)', 'method' => 'POST', 'action' => fn (string $provider): array => Analytics::data($model, $provider)],
                ['pattern' => 'connect', 'method' => 'POST', 'action' => fn (): array => ['url' => SearchConsole::connect()]],
                ['pattern' => 'properties', 'method' => 'POST', 'action' => fn (): array => SearchConsole::availableProperties()],
                ['pattern' => 'property', 'method' => 'POST', 'action' => function (): array {
                    SearchConsole::selectProperty((string)kirby()->request()->get('property', ''));
                    return ['ok' => true];
                }],
                ['pattern' => 'disconnect', 'method' => 'POST', 'action' => function (): array {
                    SearchConsole::disconnect();
                    return ['ok' => true];
                }],
            ];
        },
    ],
    'timfeskens-seo-text' => [
        'extends' => 'text',
        'save' => function ($value) { return Preview::stored($this->model(), $this->name(), $value); },
        'computed' => [
            'default' => function () { return Preview::default($this->model(), $this->name()); },
            'placeholder' => function () { return Preview::default($this->model(), $this->name()); },
            'value' => function () { return $this->value !== '' && $this->value !== null ? $this->value : Preview::default($this->model(), $this->name()); },
            'help' => function () { return $this->help ? $this->kirby()->kirbytext($this->help) : null; },
        ],
    ],
    'timfeskens-seo-textarea' => [
        'extends' => 'textarea',
        'save' => function ($value) { return Preview::stored($this->model(), $this->name(), $value); },
        'computed' => [
            'default' => function () { return Preview::default($this->model(), $this->name()); },
            'placeholder' => function () { return Preview::default($this->model(), $this->name()); },
            'value' => function () { return $this->value !== '' && $this->value !== null ? $this->value : Preview::default($this->model(), $this->name()); },
        ],
    ],
    'timfeskens-seo-select' => [
        'extends' => 'select',
        // Kirby's component inheritance resolves one level only; select itself extends radio.
        'mixins' => ['options'],
        'computed' => [
            'default' => function () { return $this->sanitizeOption($this->default); },
            'value' => function () { return $this->sanitizeOption($this->value) ?? $this->default(); },
        ],
    ],
    'timfeskens-seo-toggle' => [
        'extends' => 'toggle',
        'methods' => ['emptyValue' => function () { return null; }],
        'computed' => [
            'value' => function () { return $this->value !== '' && $this->value !== null ? $this->toBool($this->value) : $this->default(); },
        ],
    ],
    'timfeskens-seo-preview' => [
        'save' => false,
        'computed' => [
            'ai' => fn (): bool => Seo::option('ai.enabled', false) === true,
        ],
        'api' => function (): array {
            $model = $this->model();
            return [
                [
                    'pattern' => 'preview',
                    'method' => 'POST',
                    'action' => function () use ($model): array {
                        $data = kirby()->request()->get('content', []);
                        if (!is_array($data)) {
                            $data = [];
                        }
                        return Preview::metadata($model, $data);
                    },
                ],
                [
                    'pattern' => 'suggest',
                    'method' => 'POST',
                    'action' => function () use ($model): array {
                        if (!$model instanceof Page) {
                            throw new RuntimeException('Suggestions are available for pages only.');
                        }
                        return Integrations::suggest($model);
                    },
                ],
            ];
        },
    ],
];
