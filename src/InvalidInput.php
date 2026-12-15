<?php

declare(strict_types=1);

namespace EvolutionCMS\eOpenAuthServer;

final class InvalidInput extends \InvalidArgumentException
{
    public function __construct(public readonly string $field, public readonly string $reason)
    {
        parent::__construct($field . ': ' . $reason);
    }
}
