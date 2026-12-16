<?php

namespace simialbi\bexio\tests;

use PHPUnit\Framework\TestCase as BaseTestCase;
use simialbi\bexio\Module;
use simialbi\bexio\tests\support\ArraySession;
use simialbi\bexio\tests\support\MockTransport;
use Yii;
use yii\web\Application;

abstract class TestCase extends BaseTestCase
{
    protected MockTransport $transport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockApplication();
    }

    protected function tearDown(): void
    {
        Yii::$app = null;
        parent::tearDown();
    }

    /**
     * @param array $moduleConfig overrides for the bexio module config
     */
    protected function mockApplication(array $moduleConfig = []): void
    {
        $this->transport = new MockTransport();
        new Application([
            'id' => 'bexio-test',
            'basePath' => __DIR__,
            'vendorPath' => dirname(__DIR__) . '/vendor',
            'components' => [
                'request' => [
                    'cookieValidationKey' => 'test',
                    'scriptFile' => __DIR__ . '/index.php',
                    'scriptUrl' => '/index.php',
                    'hostInfo' => 'https://example.com',
                    'url' => '/site/index',
                ],
                'session' => ['class' => ArraySession::class],
            ],
            'modules' => [
                'bexio' => $moduleConfig + [
                    'class' => Module::class,
                    'accessToken' => 'test-token',
                    'clientConfig' => [
                        'httpClient' => ['transport' => $this->transport],
                    ],
                ],
            ],
        ]);
    }

    protected function module(): Module
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return Yii::$app->getModule('bexio');
    }
}
