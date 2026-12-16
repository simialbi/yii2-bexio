<?php

namespace simialbi\bexio;

use yii\base\Exception;

/**
 * Thrown when a request to the bexio API fails.
 *
 * {@see $statusCode} holds the HTTP status code (0 if the request never got a response) and {@see $responseData} the
 * decoded error body, if any.
 */
class BexioException extends Exception
{
    /**
     * @var int HTTP status code of the failed response (0 if there was none)
     */
    public int $statusCode = 0;
    /**
     * @var mixed Decoded response body
     */
    public mixed $responseData = null;

    /**
     * {@inheritDoc}
     */
    public function getName(): string
    {
        return 'Bexio API Error';
    }
}
