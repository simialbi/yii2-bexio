<?php

namespace simialbi\bexio\tests\support;

use yii\web\Session;

/**
 * In-memory session usable from the CLI.
 */
class ArraySession extends Session
{
    public function init(): void
    {
        $_SESSION = [];
    }

    public function open(): void
    {
    }

    public function close(): void
    {
    }

    public function getIsActive(): bool
    {
        return true;
    }
}
