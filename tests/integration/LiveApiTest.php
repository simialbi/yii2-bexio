<?php

namespace simialbi\bexio\tests\integration;

use simialbi\bexio\models\User;
use simialbi\bexio\Module;
use simialbi\bexio\tests\TestCase;
use Yii;

/**
 * Tests against the real bexio services. Skipped unless the matching environment variables are set:
 *
 * - `BEXIO_CLIENT_ID` / `BEXIO_CLIENT_SECRET`: verify the OIDC discovery and authorization URL.
 * - `BEXIO_ACCESS_TOKEN` (optional): additionally verify a read-only API call. The authorization code flow needs a
 *   browser, so a token must be provided separately (e.g. a personal access token).
 */
class LiveApiTest extends TestCase
{
    public function testAuthorizationUrlIsBuiltFromDiscovery(): void
    {
        $id = getenv('BEXIO_CLIENT_ID');
        $secret = getenv('BEXIO_CLIENT_SECRET');
        if (!$id || !$secret) {
            $this->markTestSkipped('BEXIO_CLIENT_ID / BEXIO_CLIENT_SECRET not set.');
        }

        // Real transport, no mocks.
        $this->mockApplication(['accessToken' => null, 'clientId' => $id, 'clientSecret' => $secret, 'clientConfig' => []]);
        $client = $this->module()->getClient();
        $client->setReturnUrl('https://example.com/bexio/auth/callback');
        $url = $client->buildAuthUrl();

        $this->assertStringStartsWith('https://auth.bexio.com/realms/bexio/', $url);
        $this->assertStringContainsString('client_id=' . $id, $url);
    }

    public function testReadCurrentUser(): void
    {
        $token = getenv('BEXIO_ACCESS_TOKEN');
        if (!$token) {
            $this->markTestSkipped('BEXIO_ACCESS_TOKEN not set.');
        }

        $this->mockApplication(['accessToken' => $token, 'clientConfig' => []]);
        $this->assertNotEmpty(User::me()->id);
    }
}
