<?php

namespace Kanboard\Plugin\Automatio\Model;

use Exception;

/**
 * Automatio refused a request or could not be reached
 *
 * The code is the HTTP status, 0 when there was no answer.
 *
 * @package Kanboard\Plugin\Automatio\Model
 */
class AutomatioException extends Exception
{
    /**
     * True when asking again later cannot help
     */
    public function isFinal(): bool
    {
        return in_array($this->getCode(), [400, 404], true);
    }
}
