<?php

namespace simialbi\bexio\tests\support;

use yii\httpclient\Request;
use yii\httpclient\Transport;

/**
 * Transport which records requests and answers with queued responses instead of hitting the network.
 */
class MockTransport extends Transport
{
    /** @var Request[] */
    public array $requests = [];
    /** @var array[] queued responses: [status, body] */
    public array $queue = [];

    public function enqueue(int $status, array|string|null $body = null): static
    {
        $this->queue[] = [$status, is_array($body) ? json_encode($body) : (string)$body];

        return $this;
    }

    public function send($request)
    {
        $request->beforeSend();
        $request->prepare();
        $this->requests[] = $request;

        [$status, $body] = array_shift($this->queue) ?? [500, '{"message":"no response queued"}'];
        $response = $request->client->createResponse($body, [
            'http-code' => (string)$status,
            'content-type' => 'application/json',
        ]);
        $request->afterSend($response);

        return $response;
    }

    public function last(): Request
    {
        return end($this->requests);
    }
}
