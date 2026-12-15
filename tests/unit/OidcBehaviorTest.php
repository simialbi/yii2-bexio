<?php

namespace simialbi\bexio\tests\unit;

use simialbi\bexio\behaviors\OidcBehavior;
use simialbi\bexio\tests\TestCase;
use Yii;
use yii\authclient\OAuthToken;
use yii\base\Action;
use yii\base\ActionEvent;
use yii\web\Controller;

class OidcBehaviorTest extends TestCase
{
    private function runBeforeAction(): ActionEvent
    {
        $controller = new Controller('site', Yii::$app);
        $controller->attachBehavior('oidc', OidcBehavior::class);
        $event = new ActionEvent(new Action('index', $controller));
        $controller->trigger(Controller::EVENT_BEFORE_ACTION, $event);

        return $event;
    }

    public function testRedirectsWhenNotAuthenticated(): void
    {
        $this->mockApplication(['accessToken' => null, 'clientId' => 'id', 'clientSecret' => 's']);
        $event = $this->runBeforeAction();

        $this->assertFalse($event->isValid);
        $this->assertStringContainsString('bexio%2Fauth%2Findex', Yii::$app->response->headers->get('location'));
    }

    public function testPassesWhenAuthenticated(): void
    {
        $this->mockApplication(['accessToken' => null, 'clientId' => 'id', 'clientSecret' => 's']);
        $this->module()->storeToken(new OAuthToken(['token' => 't']));

        $this->assertTrue($this->runBeforeAction()->isValid);
    }
}
