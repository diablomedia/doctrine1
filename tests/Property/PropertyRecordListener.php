<?php

declare(strict_types=1);

final class PropertyRecordListener implements Doctrine_Overloadable
{
    public function __construct(private readonly Closure $record, private readonly bool|array $disabled = false) {}

    public function getOption(string $name): bool|array|null
    {
        return $name === 'disabled' ? $this->disabled : null;
    }

    public function __call($m, $a): void
    {
        ($this->record)($m, $a[0]);
    }
}
