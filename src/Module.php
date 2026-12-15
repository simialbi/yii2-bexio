<?php

namespace simialbi\bexio;

use Yii;
use yii\authclient\ClientErrorResponseException;
use yii\authclient\InvalidResponseException;
use yii\authclient\OAuthToken;
use yii\authclient\OpenIdConnect;
use yii\base\InvalidConfigException;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\httpclient\Client;

/**
 * Bexio API module.
 *
 * There are two ways to authenticate:
 *
 * 1. **OpenID Connect** (recommended): set [[clientId]] and [[clientSecret]]. Users are sent through
 *    `/<module-id>/auth/index` (see [[behaviors\OidcBehavior]]); the resulting token is kept in the session and
 *    refreshed automatically.
 * 2. **Personal access token**: set [[accessToken]] (e.g. for console jobs or server-to-server use).
 *
 * @property-read OpenIdConnect $client
 */
class Module extends \yii\base\Module
{
    /**
     * {@inheritDoc}
     */
    public $controllerNamespace = 'simialbi\bexio\controllers';

    /**
     * @var string|null OAuth client id (get one on https://developer.bexio.com/)
     */
    public ?string $clientId = null;
    /**
     * @var string|null OAuth client secret
     */
    public ?string $clientSecret = null;
    /**
     * @var string|null A static bearer token. If set, no OIDC flow is needed.
     */
    public ?string $accessToken = null;
    /**
     * @var string[] OAuth scopes to request
     */
    public array $scopes = ['openid', 'profile', 'offline_access'];
    /**
     * @var string API base url
     */
    public string $baseUrl = 'https://api.bexio.com';
    /**
     * @var string OIDC issuer url
     */
    public string $issuerUrl = 'https://auth.bexio.com/realms/bexio';
    /**
     * @var string Name of the session key the OAuth token is stored in
     */
    public string $sessionKey = 'bexio_access_token';
    /**
     * @var array Additional configuration for the {@see OpenIdConnect} client, e.g. `['httpClient' => [...]]`.
     */
    public array $clientConfig = [];

    private ?OpenIdConnect $_client = null;

    /**
     * {@inheritDoc}
     * @throws InvalidConfigException
     */
    public function init(): void
    {
        parent::init();

        if ($this->accessToken === null && ($this->clientId === null || $this->clientSecret === null)) {
            throw new InvalidConfigException(
                'Either "accessToken" or both "clientId" and "clientSecret" must be configured.'
            );
        }
    }

    /**
     * Get the auth client. Created lazily.
     *
     * @return OpenIdConnect
     * @throws InvalidConfigException
     */
    public function getClient(): OpenIdConnect
    {
        if ($this->_client === null) {
            /** @var OpenIdConnect $client */
            $client = Yii::createObject(ArrayHelper::merge([
                'class' => OpenIdConnect::class,
                'name' => 'bexio',
                'title' => 'bexio',
                'apiBaseUrl' => $this->baseUrl,
                'issuerUrl' => $this->issuerUrl,
                'clientId' => $this->clientId,
                'clientSecret' => $this->clientSecret,
                'scope' => implode(' ', $this->scopes),
                // The ID token is received directly from the token endpoint over TLS, in which case the OIDC spec
                // permits skipping signature validation. This avoids requiring the web-token/jwt-* packages.
                'validateJws' => false,
                // The discovery document is cached in the app's "cache" component. Without one, don't cache.
                'cache' => Yii::$app->has('cache') ? 'cache' : null,
            ], $this->clientConfig));

            if ($this->accessToken !== null) {
                $client->setAccessToken(new OAuthToken(['token' => $this->accessToken]));
            } elseif (($token = $this->getSessionToken()) !== null) {
                $client->setAccessToken($token);
            }
            $this->_client = $client;
        }

        return $this->_client;
    }

    /**
     * Whether a usable access token is available.
     */
    public function isAuthenticated(): bool
    {
        if ($this->accessToken !== null) {
            return true;
        }

        return $this->getSessionToken() !== null;
    }

    /**
     * Store the current OAuth token in the session (no-op without session or when using a static token).
     */
    public function storeToken(?OAuthToken $token): void
    {
        if ($this->accessToken !== null || !Yii::$app->has('session')) {
            return;
        }
        if ($token === null) {
            Yii::$app->session->remove($this->sessionKey);
        } else {
            Yii::$app->session->set($this->sessionKey, $token);
        }
    }

    /**
     * Perform a request against the bexio API.
     *
     * @param string $method HTTP method
     * @param string $endpoint Endpoint relative to [[baseUrl]], e.g. `/2.0/contact`
     * @param array|null $data Body, sent as JSON
     * @param array $query Query parameters
     *
     * @return array Decoded response (empty for empty bodies)
     * @throws BexioException|\yii\httpclient\Exception
     */
    public function request(string $method, string $endpoint, ?array $data = null, array $query = []): array
    {
        try {
            $client = $this->getClient();
            $request = $client->createApiRequest()
                ->setMethod(strtoupper($method))
                ->setUrl($query ? $endpoint . '?' . http_build_query($query) : $endpoint)
                ->addHeaders(['Accept' => 'application/json']);
            if ($data !== null) {
                $request->setFormat(Client::FORMAT_JSON)->setData($data);
            }

            $response = $request->send();
            $this->storeToken($client->getAccessToken());
        } catch (ClientErrorResponseException|InvalidResponseException $e) {
            throw $this->buildException($e->response->getStatusCode(), $e->response->getContent(), $e);
        } catch (\yii\httpclient\Exception|\yii\base\Exception $e) {
            throw new BexioException($e->getMessage(), 0, $e);
        }

        if (!$response->getIsOk()) {
            throw $this->buildException((int)$response->getStatusCode(), $response->getContent());
        }

        $content = trim((string)$response->getContent());
        if ($content === '') {
            return [];
        }
        try {
            $decoded = Json::decode($content);
        } catch (\yii\base\InvalidArgumentException $e) {
            throw new BexioException('Invalid JSON in API response: ' . $e->getMessage(), 0, $e);
        }

        // e.g. a bare `true` from DELETE endpoints
        return is_array($decoded) ? $decoded : ['success' => $decoded];
    }

    /**
     * Build a BexioException from an API error response.
     *
     * @param int|string $status HTTP status code returned by the API
     * @param string $content Raw response body from the API
     * @param \Throwable|null $previous Previous exception that caused the failure
     *
     * @return BexioException Exception containing the status code and decoded response data
     */
    private function buildException(int|string $status, string $content, ?\Throwable $previous = null): BexioException
    {
        try {
            $body = Json::decode($content);
        } catch (\Throwable) {
            $body = $content;
        }
        $message = is_array($body) ? ($body['message'] ?? $body['error_description'] ?? $body['error'] ?? $content) : $content;
        if (is_array($message)) {
            $message = Json::encode($message);
        }

        $e = new BexioException("bexio API request failed ($status): $message", 0, $previous);
        $e->statusCode = (int)$status;
        $e->responseData = $body;

        return $e;
    }

    /**
     * Retrieve the OAuth token stored in the application session.
     *
     * @return OAuthToken|null Stored session token, or null when no session is available or the stored value is not an OAuth token
     */
    private function getSessionToken(): ?OAuthToken
    {
        if (!Yii::$app->has('session')) {
            return null;
        }
        $token = Yii::$app->session->get($this->sessionKey);

        return $token instanceof OAuthToken ? $token : null;
    }
}
