<?php

namespace App\Support;

use LogicException;

class InvalidStatusTransitionException extends LogicException
{
    public static function for(string $entity, string $from, string $to): self
    {
        return new self(sprintf('Invalid %s status transition from "%s" to "%s".', $entity, $from, $to));
    }
}
