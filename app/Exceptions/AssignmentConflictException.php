<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * V7: thrown inside an assignment save transaction when the save must not go
 * ahead (page out of date, or it would drop rows it was never shown). The
 * transaction rolls back and the controller turns it into a JSON reply.
 */
class AssignmentConflictException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 409)
    {
        parent::__construct($message);
    }
}
