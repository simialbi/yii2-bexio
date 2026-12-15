<?php

namespace simialbi\bexio\controllers;

use Yii;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Handles the OpenID Connect authorization code flow.
 *
 * @property-read \simialbi\bexio\Module $module
 */
class AuthController extends Controller
{
    /**
     * Redirects to the bexio login page.
     */
    public function actionIndex(): Response
    {
        $client = $this->module->getClient();
        $client->setReturnUrl(Url::to(["/{$this->module->id}/auth/callback"], true));

        return $this->redirect($client->buildAuthUrl());
    }

    /**
     * Redirect target of the authorization server.
     *
     * @param string|null $code Authorization code
     * @param string|null $error Error reported by the authorization server
     *
     * @throws ForbiddenHttpException
     */
    public function actionCallback(?string $code = null, ?string $error = null): Response
    {
        if ($error !== null || $code === null) {
            throw new ForbiddenHttpException('bexio authorization failed' . ($error ? ": $error" : '.'));
        }

        $client = $this->module->getClient();
        $client->setReturnUrl(Url::to(["/{$this->module->id}/auth/callback"], true));
        $this->module->storeToken($client->fetchAccessToken($code));

        $url = Url::previous('bexio');

        return $this->redirect($url ?: Yii::$app->getHomeUrl());
    }
}
