<?php

declare(strict_types=1);

namespace TimFeskens\Seo\Fields;

use Kirby\Cms\Page;
use Kirby\Form\Field\DisplayField;
use RuntimeException;
use TimFeskens\Seo\Integrations;
use TimFeskens\Seo\Preview;
use TimFeskens\Seo\Seo;

final class PreviewField extends DisplayField
{
    public function props(): array
    {
        return [
            ...parent::props(),
            'ai' => Seo::option('ai.enabled', false) === true,
        ];
    }

    public function api(): array
    {
        $model = $this->model();

        return [
            ['pattern' => 'preview', 'method' => 'POST', 'action' => function () use ($model): array {
                $data = kirby()->request()->get('content', []);
                return Preview::metadata($model, is_array($data) ? $data : []);
            }],
            ['pattern' => 'suggest', 'method' => 'POST', 'action' => function () use ($model): array {
                if (!$model instanceof Page) {
                    throw new RuntimeException('Suggestions are available for pages only.');
                }
                return Integrations::suggest($model);
            }],
        ];
    }
}
