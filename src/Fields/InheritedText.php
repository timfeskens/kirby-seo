<?php

declare(strict_types=1);

namespace TimFeskens\Seo\Fields;

use TimFeskens\Seo\Preview;

trait InheritedText
{
    public function default(): string
    {
        return Preview::default($this->model(), $this->name());
    }

    public function placeholder(): string
    {
        return $this->default();
    }

    public function toFormValue(): string
    {
        return $this->value !== '' ? $this->value : $this->default();
    }

    public function toStoredValue(): string
    {
        return Preview::stored($this->model(), $this->name(), $this->value);
    }
}
