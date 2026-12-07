<?php

declare(strict_types=1);

namespace TimFeskens\Seo\Fields;

use Kirby\Form\Field\DisplayField;
use TimFeskens\Seo\Analytics;
use TimFeskens\Seo\SearchConsole;

final class AnalyticsField extends DisplayField
{
    public function props(): array
    {
        return [...parent::props(), 'providers' => Analytics::providers()];
    }

    public function api(): array
    {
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
    }
}
