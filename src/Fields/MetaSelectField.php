<?php

declare(strict_types=1);

namespace TimFeskens\Seo\Fields;

use Kirby\Form\Field\SelectField;

final class MetaSelectField extends SelectField
{
    public function toFormValue(): string
    {
        return $this->value !== '' ? $this->value : (string)$this->default();
    }
}
