<?php

namespace App\Exceptions;

use App\Exceptions\utils\ApiException;

class FollowingBehaviorException extends ApiException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 400;
    }

    public function errorCode(): string
    {
        return 'FOLLOWING_BEHAVIOR_ERROR';
    }
}
