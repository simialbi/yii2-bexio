<?php

namespace simialbi\bexio\controllers;

use Yii;
use yii\base\InvalidConfigException;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\HttpException;

/**
 * @property-read \simialbi\bexio\Module $module
 */
class AuthController extends Controller
{
    /**
     * Handles the index action for initiating the authentication process.
     *
     * @return \yii\web\Response Redirects the user to the authentication URL.
     * @throws InvalidConfigException Thrown if the 'authClientCollection' component is not configured.
     */
    public function actionIndex(): \yii\web\Response
    {
        if (!$this->module->has('authClientCollection')) {
            throw new InvalidConfigException('authClientCollection is required');
        }

        /** @var \yii\authclient\OpenIdConnect $client */
        $client = $this->module->authClientCollection->getClient('bexio');
        $client->setReturnUrl(Url::to(['auth/callback'], 'https'));

        return $this->redirect($client->buildAuthUrl());
    }

    /**
     * Handles the callback action for authentication.
     *
     * @param string $code The authorization code received from the authentication server.
     *
     * @return \yii\web\Response
     * @throws InvalidConfigException If the 'authClientCollection' is not configured in the module.
     * @throws HttpException
     */
    public function actionCallback(string $code): \yii\web\Response
    {
        if (!$this->module->has('authClientCollection')) {
            throw new InvalidConfigException('authClientCollection is required');
        }

        /** @var \yii\authclient\OpenIdConnect $client */
        $client = $this->module->authClientCollection->getClient('bexio');

        Yii::$app->session->set('bexio_access_token', $client->fetchAccessToken($code));

        $url = Url::previous('bexio');

        if (!str_starts_with($url, 'https://') && !str_starts_with($url, '/')) {
            $url = '/' . $url;
        }

        return $this->redirect($url ?? Yii::$app->homeUrl);
    }
}
