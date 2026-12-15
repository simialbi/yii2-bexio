<?php

namespace simialbi\bexio\tests\unit;

use simialbi\bexio\BexioException;
use simialbi\bexio\tests\TestCase;
use Yii;
use yii\authclient\OAuthToken;
use yii\base\InvalidConfigException;

class ModuleTest extends TestCase
{
    public function testSendsBearerTokenAndParsesJson(): void
    {
        $this->transport->enqueue(200, [['id' => 1]]);
        $data = $this->module()->request('GET', '/2.0/contact', null, ['limit' => 5, 'offset' => 10]);

        $this->assertSame([['id' => 1]], $data);
        $request = $this->transport->last();
        $this->assertSame('Bearer test-token', $request->getHeaders()->get('authorization'));
        $this->assertSame('GET', $request->getMethod());
        $this->assertStringContainsString('https://api.bexio.com/2.0/contact?limit=5&offset=10', $request->getFullUrl());
    }

    public function testBodyIsSentAsJson(): void
    {
        $this->transport->enqueue(201, ['id' => 3]);
        $this->module()->request('POST', '/2.0/contact', ['name_1' => 'ACME']);

        $request = $this->transport->last();
        $this->assertSame('{"name_1":"ACME"}', $request->getContent());
        $this->assertStringContainsString('application/json', $request->getHeaders()->get('content-type'));
    }

    public function testErrorBecomesBexioException(): void
    {
        $this->transport->enqueue(422, ['message' => 'Name is required']);
        try {
            $this->module()->request('POST', '/2.0/contact', []);
            $this->fail('Exception expected');
        } catch (BexioException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Name is required', $e->getMessage());
            $this->assertSame(['message' => 'Name is required'], $e->responseData);
        }
    }

    public function testEmptyAndScalarBodies(): void
    {
        $this->transport->enqueue(200, '')->enqueue(200, 'true');
        $this->assertSame([], $this->module()->request('DELETE', '/2.0/contact/1'));
        $this->assertSame(['success' => true], $this->module()->request('DELETE', '/2.0/contact/2'));
    }

    public function testRequiresCredentials(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->mockApplication(['accessToken' => null]);
        $this->module();
    }

    public function testOidcModeUsesSessionToken(): void
    {
        $this->mockApplication(['accessToken' => null, 'clientId' => 'id', 'clientSecret' => 'secret']);
        $this->assertFalse($this->module()->isAuthenticated());

        $this->module()->storeToken(new OAuthToken(['token' => 'session-token']));
        $this->assertTrue($this->module()->isAuthenticated());

        $this->transport->enqueue(200, []);
        $this->module()->request('GET', '/2.0/contact');
        $this->assertSame('Bearer session-token', $this->transport->last()->getHeaders()->get('authorization'));
    }

    public function testOidcClientConfiguration(): void
    {
        $this->mockApplication([
            'accessToken' => null, 'clientId' => 'id', 'clientSecret' => 'secret', 'scopes' => ['openid', 'contact_show']
        ]);
        $client = $this->module()->getClient();
        $this->assertSame('id', $client->clientId);
        $this->assertSame('openid contact_show', $client->scope);
        $this->assertSame('https://auth.bexio.com/realms/bexio', $client->issuerUrl);
    }

    public function testClientWorksWithoutCacheComponent(): void
    {
        $this->assertFalse(Yii::$app->has('cache'));
        $this->assertNull($this->module()->getClient()->getCache());
    }

    public function testClientUsesCacheComponentIfPresent(): void
    {
        Yii::$app->set('cache', ['class' => \yii\caching\ArrayCache::class]);
        $this->module()->clientConfig = [];
        $this->assertInstanceOf(\yii\caching\ArrayCache::class, $this->module()->getClient()->getCache());
    }
}
