<?php

namespace simialbi\bexio\behaviors;

use simialbi\bexio\Module;
use Yii;
use yii\base\Behavior;
use yii\base\InvalidConfigException;
use yii\helpers\Url;
use yii\web\Controller;

/**
 * Ensures the user has a bexio access token before any action of the owning controller runs. If not, the user is
 * redirected to the module's auth controller and sent back afterwards.
 *
 * @property Controller $owner
 */
class OidcBehavior extends Behavior
{
    /**
     * @var string Module id
     */
    public string $moduleId = 'bexio';

    /**
     * {@inheritDoc}
     */
    public function events(): array
    {
        return [Controller::EVENT_BEFORE_ACTION => 'beforeAction'];
    }

    /**
     * @param \yii\base\ActionEvent $event
     *
     * @throws InvalidConfigException
     */
    public function beforeAction($event): void
    {
        /** @var Module|null $module */
        $module = Yii::$app->getModule($this->moduleId);
        if (!$module instanceof Module) {
            throw new InvalidConfigException("Module '$this->moduleId' is not configured.");
        }
        if ($module->isAuthenticated()) {
            return;
        }

        Url::remember(Yii::$app->request->getAbsoluteUrl(), 'bexio');
        $event->isValid = false;
        $event->result = Yii::$app->response->redirect(["/$module->id/auth/index"]);
    }
}
