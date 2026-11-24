<?php

namespace simialbi\bexio\behaviors;

use simialbi\bexio\Module;
use Yii;
use yii\base\Behavior;
use yii\base\ExitException;
use yii\base\InvalidRouteException;
use yii\helpers\Url;
use yii\web\Controller;

/**
 * Class OidcBehavior
 *
 * This behavior ensures that a user possesses a valid Bexio access token
 * in the session prior to executing a controller action. If the access token
 * is missing, the behavior intercepts the request and redirects the user to an
 * authentication page.
 *
 * @property Controller $owner
 */
class OidcBehavior extends Behavior
{
    /**
     * {@inheritDoc}
     */
    public function events(): array
    {
        return [
            Controller::EVENT_BEFORE_ACTION => 'beforeAction'
        ];
    }

    /**
     * Handles pre-action logic for ensuring the user has a valid Bexio access token in session.
     * Redirects to the authentication page if the token is missing.
     *
     * @return void
     * @throws ExitException|InvalidRouteException
     */
    public function beforeAction(): void
    {
        if (!Yii::$app->session->has('bexio_access_token')) {
            $module = Module::getInstance();
            if (!$module) {
                $module = Yii::$app->getModule('bexio');
            }
            Url::remember($this->owner->route, 'bexio');
            Yii::$app->response->redirect(["/{$module->id}/auth/index"]);
            Yii::$app->response->send();
            Yii::$app->end();
        }
    }
}
