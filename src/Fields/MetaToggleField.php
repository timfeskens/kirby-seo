<?php

declare(strict_types=1);

namespace TimFeskens\Seo\Fields;

use Kirby\Form\Field\ToggleField;

final class MetaToggleField extends ToggleField
{
    public function fill(mixed $value): static
    {
        return parent::fill($value === '' || $value === null ? $this->default() : $value);
    }
}
