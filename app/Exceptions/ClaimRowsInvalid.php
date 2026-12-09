<?php

namespace App\Exceptions;

use InvalidArgumentException;

/** Thrown when one or more rows of a single entry have problems. $messages holds one line per problem. */
class ClaimRowsInvalid extends InvalidArgumentException
{
    public function __construct(public array $messages)
    {
        parent::__construct(implode(' | ', $messages));
    }
}
